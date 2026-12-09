<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\Setting;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Performs tolerance-aware, normalized, and fuzzy search across folders, filenames, and file contents.
 */
class SearchEngine
{
    public function __construct(private readonly TextNormalizer $normalizer) {}

    public function searchAll(User $user, string $query, array $filters = [], int $perPage = 25): array
    {
        $sensitivity = $filters['sensitivity'] ?? Setting::searchSensitivity();
        $iconId = $filters['icon_id'] ?? null;
        $ext = $filters['ext'] ?? null;
        $q = trim($query);

        $foldersQuery = Folder::visibleTo($user)->with('icon');
        if ($iconId) {
            $foldersQuery->where('icon_id', $iconId);
        }

        $allFolders = $foldersQuery->get();
        $matchedFolders = $q === ''
            ? $allFolders->take(20)->map(fn ($f) => ['model' => $f, 'match_type' => 'all', 'score' => 100])
            : $this->scoreCollection($allFolders, $q, $sensitivity, fn ($f) => trim($f->name . ' ' . ($f->name_en ?? '')), false)->take(20);

        $filesQuery = StoredFile::visibleTo($user)->with(['icon', 'folder']);
        if ($iconId) {
            $filesQuery->where('icon_id', $iconId);
        }
        if ($ext) {
            $filesQuery->where('extension', strtolower($ext));
        }

        if ($q === '') {
            $paginated = $filesQuery->latest()->paginate($perPage)->withQueryString();
            $items = $paginated->getCollection()->map(fn ($f) => [
                'file'       => $f,
                'match_type' => 'all',
                'score'      => 100,
                'snippets'   => [],
                'pages'      => [],
            ]);
            $paginated->setCollection($items);

            return [
                'folders'     => $matchedFolders,
                'files'       => $paginated,
                'sensitivity' => $sensitivity,
            ];
        }

        $candidates = $filesQuery->latest()->limit(1500)->get();
        $scored = $this->scoreFiles($candidates, $q, $sensitivity, false);

        return [
            'folders'     => $matchedFolders,
            'files'       => $this->paginateCollection($scored, $perPage),
            'sensitivity' => $sensitivity,
        ];
    }

    public function searchContent(User $user, string $query, array $filters = [], int $perPage = 20): array
    {
        $sensitivity = $filters['sensitivity'] ?? Setting::searchSensitivity();
        $ext = $filters['ext'] ?? null;
        $folderId = $filters['folder_id'] ?? null;
        $q = trim($query);

        if ($q === '') {
            return [
                'results'     => $this->paginateCollection(collect(), $perPage),
                'sensitivity' => $sensitivity,
                'stats'       => ['exact' => 0, 'similar' => 0, 'total' => 0],
            ];
        }

        $filesQuery = StoredFile::visibleTo($user)
            ->with(['icon', 'folder'])
            ->whereNotNull('content_text')
            ->where('content_text', '!=', '');

        if ($ext) {
            $filesQuery->where('extension', strtolower($ext));
        }
        if ($folderId) {
            $filesQuery->where('folder_id', $folderId);
        }

        $candidates = $filesQuery->latest()->limit(1500)->get();
        $scored = $this->scoreFiles($candidates, $q, $sensitivity, true);

        $exactCount = $scored->where('match_type', 'exact')->count();
        $similarCount = $scored->where('match_type', 'similar')->count();

        return [
            'results'     => $this->paginateCollection($scored, $perPage),
            'sensitivity' => $sensitivity,
            'stats'       => [
                'exact'   => $exactCount,
                'similar' => $similarCount,
                'total'   => $scored->count(),
            ],
        ];
    }

    private function scoreCollection(Collection $items, string $query, string $sensitivity, callable $getText, bool $contentOnly): Collection
    {
        $normQuery = $this->normalizer->normalize($query);
        $tokens = $this->normalizer->tokens($query);

        return $items->map(function ($item) use ($query, $normQuery, $tokens, $sensitivity, $getText) {
            $raw = (string) $getText($item);
            $norm = $this->normalizer->normalize($raw);
            $eval = $this->evaluateMatch($query, $normQuery, $tokens, $raw, $norm, $sensitivity);
            if ($eval === null) {
                return null;
            }

            return [
                'model'      => $item,
                'match_type' => $eval['match_type'],
                'score'      => $eval['score'],
            ];
        })->filter()->sortByDesc('score')->values();
    }

    private function scoreFiles(Collection $files, string $query, string $sensitivity, bool $contentOnly): Collection
    {
        $normQuery = $this->normalizer->normalize($query);
        $tokens = $this->normalizer->tokens($query);

        return $files->map(function (StoredFile $file) use ($query, $normQuery, $tokens, $sensitivity, $contentOnly) {
            $rawContent = (string) ($file->content_text ?? '');
            $normContent = (string) ($file->normalized_content ?: $this->normalizer->normalize($rawContent));

            $contentEval = $rawContent !== ''
                ? $this->evaluateMatch($query, $normQuery, $tokens, $rawContent, $normContent, $sensitivity)
                : null;

            $nameEval = null;
            if (!$contentOnly) {
                $rawName = (string) $file->name;
                $normName = (string) ($file->normalized_name ?: $this->normalizer->normalize($rawName));
                $nameEval = $this->evaluateMatch($query, $normQuery, $tokens, $rawName, $normName, $sensitivity);
            }

            if ($contentOnly && $contentEval === null) {
                return null;
            }
            if (!$contentOnly && $nameEval === null && $contentEval === null) {
                return null;
            }

            $bestType = 'similar';
            $score = 0;

            if ($nameEval) {
                $score += $nameEval['score'] * 2;
                if ($nameEval['match_type'] === 'exact') {
                    $bestType = 'exact';
                }
            }
            if ($contentEval) {
                $score += $contentEval['score'];
                if ($contentEval['match_type'] === 'exact') {
                    $bestType = 'exact';
                }
            }

            $matchedTerms = array_values(array_unique(array_merge(
                $contentEval['matched_terms'] ?? [],
                $nameEval['matched_terms'] ?? []
            )));

            $snippets = $rawContent !== ''
                ? $this->buildSnippets($rawContent, $query, $matchedTerms)
                : [];

            $pages = $this->findMatchedPages($file, $query, $normQuery, $matchedTerms);

            return [
                'file'          => $file,
                'match_type'    => $bestType,
                'score'         => $score,
                'snippets'      => $snippets,
                'pages'         => $pages,
                'matched_terms' => $matchedTerms,
            ];
        })->filter()->sortByDesc('score')->values();
    }

    private function evaluateMatch(
        string $rawQuery,
        string $normQuery,
        array $queryTokens,
        string $rawText,
        string $normText,
        string $sensitivity
    ): ?array {
        if ($rawText === '' || $normQuery === '') {
            return null;
        }

        if (mb_stripos($rawText, $rawQuery, 0, 'UTF-8') !== false) {
            return [
                'match_type'    => 'exact',
                'score'         => 120,
                'matched_terms' => [$rawQuery],
            ];
        }

        if ($sensitivity === 'exact') {
            return null;
        }

        if (mb_stripos($normText, $normQuery, 0, 'UTF-8') !== false) {
            return [
                'match_type'    => 'exact',
                'score'         => 100,
                'matched_terms' => [$normQuery],
            ];
        }

        $docTokens = array_values(array_unique(preg_split('/\s+/u', $normText, -1, PREG_SPLIT_NO_EMPTY) ?: []));
        $matchedTokens = 0;
        $exactTokens = 0;
        $matchedTerms = [];

        foreach ($queryTokens as $qt) {
            $foundExact = false;
            $foundSimilar = false;

            if (mb_stripos($normText, $qt, 0, 'UTF-8') !== false) {
                $foundExact = true;
                $matchedTerms[] = $qt;
            } else {
                $variants = $this->normalizer->variants($qt);
                foreach ($variants as $variant) {
                    if (mb_stripos($normText, $variant, 0, 'UTF-8') !== false) {
                        $foundSimilar = true;
                        $matchedTerms[] = $variant;
                        break;
                    }
                }
            }

            if (!$foundExact && !$foundSimilar && $sensitivity === 'fuzzy') {
                $limit = min(count($docTokens), 800);
                for ($i = 0; $i < $limit; $i++) {
                    if ($this->normalizer->isFuzzyMatch($qt, $docTokens[$i])) {
                        $foundSimilar = true;
                        $matchedTerms[] = $docTokens[$i];
                        break;
                    }
                }
            }

            if ($foundExact) {
                $matchedTokens++;
                $exactTokens++;
            } elseif ($foundSimilar) {
                $matchedTokens++;
            }
        }

        if ($matchedTokens === 0) {
            return null;
        }

        if ($sensitivity === 'balanced' && count($queryTokens) > 1 && $matchedTokens < ceil(count($queryTokens) / 2)) {
            return null;
        }

        $ratio = $matchedTokens / max(1, count($queryTokens));
        $type = ($exactTokens === count($queryTokens)) ? 'exact' : 'similar';
        $score = (int) round($ratio * ($type === 'exact' ? 85 : 60));

        return [
            'match_type'    => $type,
            'score'         => $score,
            'matched_terms' => array_values(array_unique($matchedTerms)),
        ];
    }

    private function buildSnippets(string $content, string $rawQuery, array $matchedTerms, int $maxSnippets = 3): array
    {
        $snippets = [];
        $terms = array_values(array_unique(array_filter(array_merge([$rawQuery], $matchedTerms))));

        foreach ($terms as $term) {
            if (count($snippets) >= $maxSnippets) {
                break;
            }
            $pos = mb_stripos($content, $term, 0, 'UTF-8');
            if ($pos === false) {
                continue;
            }
            $start = max(0, $pos - 80);
            $slice = mb_substr($content, $start, 200, 'UTF-8');
            $prefix = $start > 0 ? '…' : '';
            $suffix = ($start + 200) < mb_strlen($content, 'UTF-8') ? '…' : '';
            $snippets[] = [
                'text' => $prefix . trim($slice) . $suffix,
                'term' => $term,
                'exact' => mb_strtolower($term, 'UTF-8') === mb_strtolower($rawQuery, 'UTF-8'),
            ];
        }

        if (!$snippets && $content !== '') {
            $snippets[] = [
                'text'  => mb_substr(trim($content), 0, 200, 'UTF-8') . '…',
                'term'  => $rawQuery,
                'exact' => false,
            ];
        }

        return $snippets;
    }

    private function findMatchedPages(StoredFile $file, string $rawQuery, string $normQuery, array $matchedTerms): array
    {
        $pages = $file->page_texts;
        if (!is_array($pages) || !$pages) {
            return [];
        }

        $hits = [];
        foreach ($pages as $entry) {
            $pageNum = (int) ($entry['page'] ?? 0);
            $pageText = (string) ($entry['text'] ?? '');
            if ($pageNum <= 0 || $pageText === '') {
                continue;
            }

            $normPage = $this->normalizer->normalize($pageText);
            if (mb_stripos($pageText, $rawQuery, 0, 'UTF-8') !== false || mb_stripos($normPage, $normQuery, 0, 'UTF-8') !== false) {
                $hits[] = $pageNum;
                continue;
            }

            foreach ($matchedTerms as $term) {
                if ($term !== '' && mb_stripos($normPage, $this->normalizer->normalize($term), 0, 'UTF-8') !== false) {
                    $hits[] = $pageNum;
                    break;
                }
            }
        }

        return array_values(array_unique($hits));
    }

    private function paginateCollection(Collection $items, int $perPage): LengthAwarePaginator
    {
        $page = max(1, (int) request()->query('page', 1));
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return (new LengthAwarePaginator($slice, $items->count(), $perPage, $page, [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]));
    }
}
