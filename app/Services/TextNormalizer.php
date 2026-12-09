<?php

namespace App\Services;

/**
 * Normalizes Arabic and Latin text for tolerant matching, stemming, and fuzzy comparison.
 */
class TextNormalizer
{
    private const DIACRITICS_PATTERN = '/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u';

    private const PREFIXES = ['وال', 'بال', 'كال', 'فال', 'لل', 'ال', 'و', 'ب', 'ل', 'ف', 'ك'];
    private const SUFFIXES = ['ات', 'ون', 'ين', 'ان', 'تان', 'تين', 'ها', 'هم', 'هن', 'كم', 'كن', 'نا', 'ه', 'ي'];

    public function normalize(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $s = mb_strtolower($text, 'UTF-8');
        $s = preg_replace(self::DIACRITICS_PATTERN, '', $s) ?? $s;

        $map = [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ة' => 'ه',
            'ى' => 'ي',
            'ؤ' => 'و',
            'ئ' => 'ي',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ];
        $s = strtr($s, $map);

        $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s) ?? $s;
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;

        return trim($s);
    }

    /**
     * Split normalized text into unique meaningful search tokens.
     */
    public function tokens(string $text): array
    {
        $norm = $this->normalize($text);
        if ($norm === '') {
            return [];
        }

        $parts = preg_split('/\s+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_unique($parts));
    }

    /**
     * Generate light stem and morphological variants for an Arabic or English token.
     */
    public function variants(string $token): array
    {
        $token = $this->normalize($token);
        if ($token === '') {
            return [];
        }

        $variants = [$token];

        foreach (self::PREFIXES as $p) {
            if (mb_strlen($token, 'UTF-8') > mb_strlen($p, 'UTF-8') + 2 && str_starts_with($token, $p)) {
                $variants[] = mb_substr($token, mb_strlen($p, 'UTF-8'), null, 'UTF-8');
            }
        }

        $current = $variants;
        foreach ($current as $v) {
            foreach (self::SUFFIXES as $suf) {
                $len = mb_strlen($v, 'UTF-8');
                $slen = mb_strlen($suf, 'UTF-8');
                if ($len > $slen + 2 && str_ends_with($v, $suf)) {
                    $variants[] = mb_substr($v, 0, $len - $slen, 'UTF-8');
                }
            }
        }

        if (preg_match('/^[a-z0-9]+$/', $token) && strlen($token) > 3) {
            if (str_ends_with($token, 'ies')) {
                $variants[] = substr($token, 0, -3) . 'y';
            } elseif (str_ends_with($token, 'es')) {
                $variants[] = substr($token, 0, -2);
            } elseif (str_ends_with($token, 's')) {
                $variants[] = substr($token, 0, -1);
            }
            if (str_ends_with($token, 'ing') && strlen($token) > 5) {
                $variants[] = substr($token, 0, -3);
            }
            if (str_ends_with($token, 'ed') && strlen($token) > 4) {
                $variants[] = substr($token, 0, -2);
            }
        }

        return array_values(array_unique(array_filter($variants, fn ($v) => mb_strlen($v, 'UTF-8') >= 2)));
    }

    /**
     * Compare two normalized tokens with UTF-8 safe Levenshtein / character similarity.
     */
    public function isFuzzyMatch(string $queryToken, string $candidateToken): bool
    {
        $qLen = mb_strlen($queryToken, 'UTF-8');
        $cLen = mb_strlen($candidateToken, 'UTF-8');

        if ($qLen < 3 || $cLen < 3) {
            return false;
        }
        if (abs($qLen - $cLen) > 2) {
            return false;
        }

        if (str_contains($candidateToken, $queryToken) || str_contains($queryToken, $candidateToken)) {
            return true;
        }

        $dist = $this->utf8Levenshtein($queryToken, $candidateToken);
        $maxDist = $qLen >= 6 ? 2 : 1;

        if ($dist <= $maxDist) {
            return true;
        }

        similar_text($queryToken, $candidateToken, $pct);
        return $pct >= 74.0;
    }

    public function utf8Levenshtein(string $a, string $b): int
    {
        if ($a === $b) {
            return 0;
        }
        $charsA = preg_split('//u', $a, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $charsB = preg_split('//u', $b, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lenA = count($charsA);
        $lenB = count($charsB);

        if ($lenA === 0) return $lenB;
        if ($lenB === 0) return $lenA;

        $prev = range(0, $lenB);
        for ($i = 1; $i <= $lenA; $i++) {
            $curr = [$i];
            for ($j = 1; $j <= $lenB; $j++) {
                $cost = ($charsA[$i - 1] === $charsB[$j - 1]) ? 0 : 1;
                $curr[$j] = min(
                    $prev[$j] + 1,
                    $curr[$j - 1] + 1,
                    $prev[$j - 1] + $cost
                );
            }
            $prev = $curr;
        }

        return $prev[$lenB];
    }
}
