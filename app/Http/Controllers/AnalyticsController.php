<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\StoredFile;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Models\User;
use App\Services\AccessService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Separated analytics controller providing dedicated per-module dashboards
 * for Treasury financials and Files & Archive storage.
 */
class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->hasPermission('treasury.analytics')) {
            return redirect()->route('treasury.analytics');
        }
        if ($user->hasPermission('files.analytics')) {
            return redirect()->route('files.analytics');
        }

        abort(403, __('مش مسموحلك تدخل الصفحة دي.'));
    }

    public function treasury(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canAccessTreasury(), 403);

        $period = (string) $request->query('period', 'all');
        if (!in_array($period, ['all', 'this_month', 'last_3_months', 'this_year', 'custom'], true)) {
            $period = 'all';
        }

        $dateFrom = null;
        $dateTo = null;
        if ($period === 'this_month') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->endOfMonth()->toDateString();
        } elseif ($period === 'last_3_months') {
            $dateFrom = now()->subMonths(2)->startOfMonth()->toDateString();
            $dateTo = now()->endOfMonth()->toDateString();
        } elseif ($period === 'this_year') {
            $dateFrom = now()->startOfYear()->toDateString();
            $dateTo = now()->endOfYear()->toDateString();
        } elseif ($period === 'custom') {
            $dateFrom = $request->filled('date_from') ? (string) $request->query('date_from') : null;
            $dateTo = $request->filled('date_to') ? (string) $request->query('date_to') : null;
        }

        $sheets = TreasurySheet::orderBy('id')->get();
        $sheetId = $request->filled('sheet_id') ? (int) $request->query('sheet_id') : null;
        if ($sheetId && !$sheets->contains('id', $sheetId)) {
            $sheetId = null;
        }

        $activeCurrency = $sheetId
            ? ($sheets->firstWhere('id', $sheetId)?->currency ?? 'EGP')
            : ($sheets->first()?->currency ?? 'EGP');

        $treasuryStats = [
            'opening_balance'   => 0.0,
            'total_in'          => 0.0,
            'total_out'         => 0.0,
            'net_flow'          => 0.0,
            'current_balance'   => 0.0,
            'entries_count'     => 0,
            'attachments_count' => 0,
            'avg_transaction'   => 0.0,
            'outflow_ratio'     => 0.0,
        ];

        $monthlySeries = ['labels' => [], 'in' => [], 'out' => [], 'net' => []];
        $accountBreakdown = collect();
        $sectorBreakdown = collect();
        $paymentBreakdown = collect();
        $nubarPartyBreakdown = collect();
        $clientPartyBreakdown = collect();
        $sheetSummaries = collect();
        $recentLines = collect();

        if ($sheets->isNotEmpty()) {
            $targetSheets = $sheetId ? $sheets->where('id', $sheetId) : $sheets;
            $openingBalance = (float) $targetSheets->sum('opening_balance');

            $baseQuery = TreasuryLine::query()
                ->when($sheetId, fn ($q) => $q->where('sheet_id', $sheetId))
                ->when($dateFrom, fn ($q) => $q->whereDate('entry_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('entry_date', '<=', $dateTo));

            $lineStats = (clone $baseQuery)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(incoming_amount), 0) as total_in, COALESCE(SUM(outgoing_amount), 0) as total_out')
                ->first();

            $totalIn = (float) ($lineStats->total_in ?? 0);
            $totalOut = (float) ($lineStats->total_out ?? 0);
            $netFlow = $totalIn - $totalOut;
            $entriesCount = (int) ($lineStats->cnt ?? 0);

            $attachmentsCount = $entriesCount > 0
                ? TreasuryAttachment::whereIn('treasury_line_id', (clone $baseQuery)->select('id'))->count()
                : 0;

            $treasuryStats = [
                'opening_balance'   => $openingBalance,
                'total_in'          => $totalIn,
                'total_out'         => $totalOut,
                'net_flow'          => $netFlow,
                'current_balance'   => $openingBalance + $netFlow,
                'entries_count'     => $entriesCount,
                'attachments_count' => $attachmentsCount,
                'avg_transaction'   => $entriesCount > 0 ? (($totalIn + $totalOut) / $entriesCount) : 0.0,
                'outflow_ratio'     => $totalIn > 0 ? min(999, round(($totalOut / $totalIn) * 100, 1)) : 0.0,
            ];

            $accountOptions = \App\Models\TreasuryAccountOption::all()->keyBy('id');
            $paymentMethods = \App\Models\TreasuryPaymentMethod::all()->keyBy('id');
            $parties = \App\Models\TreasuryParty::all()->keyBy('id');

            $monthlyBuckets = [];
            $accountBuckets = [];
            $sectorBuckets = [];
            $paymentBuckets = [];
            $nubarPartyBuckets = [];
            $clientPartyBuckets = [];
            $fallbackLabel = __('غير محدد');

            $pushBucket = static function (array &$buckets, ?string $rawLabel, float $in, float $out) use ($fallbackLabel): void {
                $label = trim((string) $rawLabel);
                if ($label === '') {
                    $label = $fallbackLabel;
                }
                if (!isset($buckets[$label])) {
                    $buckets[$label] = ['label' => $label, 'in' => 0.0, 'out' => 0.0, 'count' => 0, 'volume' => 0.0];
                }
                $buckets[$label]['in'] += $in;
                $buckets[$label]['out'] += $out;
                $buckets[$label]['volume'] += ($in + $out);
                $buckets[$label]['count']++;
            };

            (clone $baseQuery)
                ->select([
                    'id', 'entry_date', 'sector', 'management',
                    'incoming_amount', 'outgoing_amount',
                    'nubar_party_id', 'nubar_party_label',
                    'client_party_id', 'client_party_label',
                    'account_name_id', 'account_name_label',
                    'payment_method_id', 'payment_method_label',
                ])
                ->orderBy('id')
                ->chunkById(1000, function ($chunk) use (
                    &$monthlyBuckets, &$accountBuckets, &$sectorBuckets, &$paymentBuckets, &$nubarPartyBuckets, &$clientPartyBuckets,
                    $accountOptions, $paymentMethods, $parties, $pushBucket
                ) {
                    foreach ($chunk as $line) {
                        $in = (float) $line->incoming_amount;
                        $out = (float) $line->outgoing_amount;
                        $ym = $line->entry_date ? Carbon::parse($line->entry_date)->format('Y-m') : now()->format('Y-m');
                        if (!isset($monthlyBuckets[$ym])) {
                            $monthlyBuckets[$ym] = ['in' => 0.0, 'out' => 0.0];
                        }
                        $monthlyBuckets[$ym]['in'] += $in;
                        $monthlyBuckets[$ym]['out'] += $out;

                        $pushBucket($accountBuckets, $accountOptions->get($line->account_name_id)?->display_label ?: $line->account_name_label, $in, $out);
                        $pushBucket($sectorBuckets, $line->sector ?: $line->management, $in, $out);
                        $pushBucket($paymentBuckets, $paymentMethods->get($line->payment_method_id)?->display_label ?: $line->payment_method_label, $in, $out);
                        $pushBucket($nubarPartyBuckets, $parties->get($line->nubar_party_id)?->display_label ?: $line->nubar_party_label, $in, $out);
                        $pushBucket($clientPartyBuckets, $parties->get($line->client_party_id)?->display_label ?: $line->client_party_label, $in, $out);
                    }
                });

            ksort($monthlyBuckets);
            foreach ($monthlyBuckets as $ym => $vals) {
                $monthlySeries['labels'][] = $ym;
                $monthlySeries['in'][] = round($vals['in'], 2);
                $monthlySeries['out'][] = round($vals['out'], 2);
                $monthlySeries['net'][] = round($vals['in'] - $vals['out'], 2);
            }

            $finalizeBuckets = static function (array $buckets, int $limit) {
                return collect($buckets)
                    ->map(function ($row) {
                        $row['net'] = $row['in'] - $row['out'];
                        return $row;
                    })
                    ->sortByDesc('volume')
                    ->take($limit)
                    ->values();
            };

            $accountBreakdown = $finalizeBuckets($accountBuckets, 8);
            $sectorBreakdown = $finalizeBuckets($sectorBuckets, 8);
            $paymentBreakdown = $finalizeBuckets($paymentBuckets, 8);
            $nubarPartyBreakdown = $finalizeBuckets($nubarPartyBuckets, 6);
            $clientPartyBreakdown = $finalizeBuckets($clientPartyBuckets, 6);

            $sheetAggs = TreasuryLine::query()
                ->when($dateFrom, fn ($q2) => $q2->whereDate('entry_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q2) => $q2->whereDate('entry_date', '<=', $dateTo))
                ->selectRaw('sheet_id, COUNT(*) as cnt, COALESCE(SUM(incoming_amount), 0) as total_in, COALESCE(SUM(outgoing_amount), 0) as total_out')
                ->groupBy('sheet_id')
                ->get()
                ->keyBy('sheet_id');

            $sheetSummaries = $sheets->map(function ($sh) use ($sheetAggs) {
                $agg = $sheetAggs->get($sh->id);
                $in = (float) ($agg->total_in ?? 0);
                $out = (float) ($agg->total_out ?? 0);
                $cnt = (int) ($agg->cnt ?? 0);

                return [
                    'sheet'   => $sh,
                    'opening' => (float) $sh->opening_balance,
                    'in'      => $in,
                    'out'     => $out,
                    'net'     => (float) $sh->opening_balance + $in - $out,
                    'count'   => $cnt,
                ];
            });

            $recentLines = (clone $baseQuery)
                ->with(['sheet', 'accountOption', 'paymentMethod', 'creator'])
                ->latest('entry_date')
                ->latest('id')
                ->limit(10)
                ->get();
        }

        return view('treasury.analytics', compact(
            'period',
            'dateFrom',
            'dateTo',
            'sheets',
            'sheetId',
            'activeCurrency',
            'treasuryStats',
            'monthlySeries',
            'accountBreakdown',
            'sectorBreakdown',
            'paymentBreakdown',
            'nubarPartyBreakdown',
            'clientPartyBreakdown',
            'sheetSummaries',
            'recentLines'
        ));
    }

    public function files(Request $request, AccessService $access)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $canTreasury = $user->canAccessTreasury();

        $folderQuery = $isAdmin ? Folder::query() : Folder::visibleTo($user);
        $fileQuery = $isAdmin ? StoredFile::query() : StoredFile::visibleTo($user);

        $archiveFoldersCount = (clone $folderQuery)->inModule(Folder::MODULE_ARCHIVE)->count();
        $treasuryFoldersCount = $canTreasury ? (clone $folderQuery)->inModule(Folder::MODULE_TREASURY)->count() : 0;
        $archiveFilesCount = (clone $fileQuery)->inModule(StoredFile::MODULE_ARCHIVE)->count();
        $treasuryFilesCount = $canTreasury ? (clone $fileQuery)->inModule(StoredFile::MODULE_TREASURY)->count() : 0;

        $archiveStorageBytes = (int) (clone $fileQuery)->inModule(StoredFile::MODULE_ARCHIVE)->sum('size');
        $treasuryStorageBytes = $canTreasury ? (int) (clone $fileQuery)->inModule(StoredFile::MODULE_TREASURY)->sum('size') : 0;
        $totalStorageBytes = $archiveStorageBytes + $treasuryStorageBytes;

        $archiveStats = [
            'archive_folders'  => $archiveFoldersCount,
            'treasury_folders' => $treasuryFoldersCount,
            'total_folders'    => $archiveFoldersCount + $treasuryFoldersCount,
            'archive_files'    => $archiveFilesCount,
            'treasury_files'   => $treasuryFilesCount,
            'total_files'      => $archiveFilesCount + $treasuryFilesCount,
            'archive_storage'  => StoredFile::humanSize($archiveStorageBytes),
            'treasury_storage' => StoredFile::humanSize($treasuryStorageBytes),
            'total_storage'    => StoredFile::humanSize($totalStorageBytes),
            'trashed'          => $isAdmin ? (StoredFile::onlyTrashed()->count() + Folder::onlyTrashed()->count()) : 0,
        ];

        $fileTypes = (clone $fileQuery)
            ->select('extension', DB::raw('count(*) as total'), DB::raw('sum(size) as total_size'))
            ->groupBy('extension')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $topFolders = ($isAdmin ? Folder::query() : Folder::visibleTo($user))
            ->withCount('files')
            ->withSum('files', 'size')
            ->orderByDesc('files_count')
            ->limit(6)
            ->get()
            ->filter(fn ($f) => $f->files_count > 0);

        $topUploaders = $isAdmin
            ? User::withCount('uploads')
                ->withSum('uploads', 'size')
                ->orderByDesc('uploads_sum_size')
                ->limit(6)
                ->get()
                ->filter(fn ($u) => $u->uploads_count > 0)
            : collect();

        $recentFiles = (clone $fileQuery)
            ->with(['icon', 'folder', 'uploader'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('analytics.files', compact(
            'isAdmin',
            'canTreasury',
            'archiveStats',
            'fileTypes',
            'topFolders',
            'topUploaders',
            'recentFiles'
        ));
    }
}
