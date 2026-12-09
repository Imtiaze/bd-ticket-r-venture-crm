<?php

namespace App\Http\Controllers;

use App\Models\DailyCallReport;
use App\Models\DailyCallReportUpload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyCallReportController extends Controller
{
    public const HEADERS = [
        'Date', 'IVR Hit', 'Call Offered', 'Call Answered', 'ABN', 'ABN%', 'ACR%',
        'Service Level %', 'Sales Query', 'Sales Query %', 'IB_AHT', 'IB Waiting Time',
        'FCR % (1)', 'FCR % (2)', 'QA Score', 'No. of Customer', 'Attempted Call',
        'Connect Call', 'Connect%', 'OB_AHT',
    ];

    public function index(): View
    {
        return view('crm.dcr', [
            'canUpload' => in_array(auth()->user()->primaryRoleName(), ['TL', 'Admin'], true),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolvePeriod($request);

        $rows = DailyCallReport::whereBetween('report_date', [$from, $to])
            ->orderBy('report_date')
            ->get();

        $uploads = DailyCallReportUpload::with('uploader')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($u) => [
                'filename' => $u->filename,
                'user' => $u->uploader?->name ?? '-',
                'new_days' => $u->new_days,
                'updated_days' => $u->updated_days,
                'at' => $u->created_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
            ]);

        $offered = $rows->sum('call_offered');
        $answered = $rows->sum('call_answered');
        $abn = $rows->sum('abn');
        $salesQuery = $rows->sum('sales_query');
        $attempted = $rows->sum('attempted_call');
        $connected = $rows->sum('connect_call');

        $ibAht = $answered > 0 ? (int) round($rows->sum(fn ($r) => $r->ib_aht_sec * $r->call_answered) / $answered) : 0;
        $ibWait = $answered > 0 ? (int) round($rows->sum(fn ($r) => $r->ib_waiting_sec * $r->call_answered) / $answered) : 0;
        $obAht = $connected > 0 ? (int) round($rows->sum(fn ($r) => $r->ob_aht_sec * $r->connect_call) / $connected) : 0;

        $mtd = [
            'ivr_hit' => $rows->sum('ivr_hit'),
            'call_offered' => $offered,
            'call_answered' => $answered,
            'abn' => $abn,
            'abn_pct' => $offered > 0 ? round(($abn / $offered) * 100, 2) : 0,
            'acr_pct' => $offered > 0 ? round(($answered / $offered) * 100, 2) : 0,
            'service_level_pct' => $rows->count() ? round($rows->avg('service_level_pct') * 100, 2) : 0,
            'sales_query' => $salesQuery,
            'sales_query_pct' => $answered > 0 ? round(($salesQuery / $answered) * 100, 2) : 0,
            'ib_aht' => $this->formatSec($ibAht),
            'ib_wait' => $this->formatSec($ibWait),
            'fcr_pct_1' => $rows->count() ? round($rows->avg('fcr_pct_1') * 100, 2) : 0,
            'fcr_pct_2' => $rows->count() ? round($rows->avg('fcr_pct_2') * 100, 2) : 0,
            'qa_score' => $rows->whereNotNull('qa_score')->count() ? round($rows->whereNotNull('qa_score')->avg('qa_score') * 100, 2) : null,
            'customer_count' => $rows->sum('customer_count'),
            'attempted_call' => $attempted,
            'connect_call' => $connected,
            'connect_pct' => $attempted > 0 ? round(($connected / $attempted) * 100, 2) : 0,
            'ob_aht' => $this->formatSec($obAht),
        ];

        $daily = $rows->map(fn (DailyCallReport $r) => [
            'date' => $r->report_date->format('Y-m-d'),
            'ivr_hit' => $r->ivr_hit,
            'call_offered' => $r->call_offered,
            'call_answered' => $r->call_answered,
            'abn' => $r->abn,
            'abn_pct' => round($r->abn_pct * 100, 2),
            'acr_pct' => round($r->acr_pct * 100, 2),
            'service_level_pct' => round($r->service_level_pct * 100, 2),
            'sales_query' => $r->sales_query,
            'sales_query_pct' => round($r->sales_query_pct * 100, 2),
            'ib_aht' => $this->formatSec($r->ib_aht_sec),
            'ib_wait' => $this->formatSec($r->ib_waiting_sec),
            'fcr_pct_1' => round($r->fcr_pct_1 * 100, 2),
            'fcr_pct_2' => round($r->fcr_pct_2 * 100, 2),
            'qa_score' => $r->qa_score !== null ? round($r->qa_score * 100, 2) : '-',
            'customer_count' => $r->customer_count,
            'attempted_call' => $r->attempted_call,
            'connect_call' => $r->connect_call,
            'connect_pct' => round($r->connect_pct * 100, 2),
            'ob_aht' => $this->formatSec($r->ob_aht_sec),
        ]);

        return response()->json([
            'from' => $from,
            'to' => $to,
            'mtd' => $mtd,
            'rows' => $daily,
            'uploads' => $uploads,
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        if (! in_array($request->user()->primaryRoleName(), ['TL', 'Admin'], true)) {
            return response()->json(['message' => 'Only TL or Admin can upload.'], 403);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheetRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($sheetRows) < 2) {
            return response()->json(['message' => 'Upload failed: file has no data rows.'], 422);
        }

        $newDays = 0;
        $updatedDays = 0;

        DB::transaction(function () use ($sheetRows, $request, $file, &$newDays, &$updatedDays) {
            foreach (array_slice($sheetRows, 1) as $row) {
                $rawDate = trim((string) ($row[0] ?? ''));
                if ($rawDate === '' || strtoupper($rawDate) === 'MTD') {
                    continue;
                }

                $date = Carbon::parse($rawDate)->toDateString();
                $offered = (int) ($row[2] ?? 0);
                $answered = (int) ($row[3] ?? 0);
                $abn = (int) ($row[4] ?? 0);
                $salesQuery = (int) ($row[8] ?? 0);
                $attempted = (int) ($row[16] ?? 0);
                $connected = (int) ($row[17] ?? 0);

                $abnPct = $this->parsePct($row[5] ?? null) ?? ($offered > 0 ? $abn / $offered : 0);
                $acrPct = $this->parsePct($row[6] ?? null) ?? ($offered > 0 ? $answered / $offered : 0);
                $sqPct = $this->parsePct($row[9] ?? null) ?? ($answered > 0 ? $salesQuery / $answered : 0);
                $connPct = $this->parsePct($row[18] ?? null) ?? ($attempted > 0 ? $connected / $attempted : 0);

                $existing = DailyCallReport::where('report_date', $date)->first();
                $payload = [
                    'ivr_hit' => (int) ($row[1] ?? 0),
                    'call_offered' => $offered,
                    'call_answered' => $answered,
                    'abn' => $abn,
                    'abn_pct' => $abnPct,
                    'acr_pct' => $acrPct,
                    'service_level_pct' => $this->parsePct($row[7] ?? null) ?? 0,
                    'sales_query' => $salesQuery,
                    'sales_query_pct' => $sqPct,
                    'ib_aht_sec' => $this->parseSeconds($row[10] ?? 0),
                    'ib_waiting_sec' => $this->parseSeconds($row[11] ?? 0),
                    'fcr_pct_1' => $this->parsePct($row[12] ?? null) ?? 0,
                    'fcr_pct_2' => $this->parsePct($row[13] ?? null) ?? 0,
                    'qa_score' => ($row[14] ?? '') !== '' ? $this->parsePct($row[14]) : null,
                    'customer_count' => (int) ($row[15] ?? 0),
                    'attempted_call' => $attempted,
                    'connect_call' => $connected,
                    'connect_pct' => $connPct,
                    'ob_aht_sec' => $this->parseSeconds($row[19] ?? 0),
                    'uploaded_by' => $request->user()->id,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updatedDays++;
                } else {
                    DailyCallReport::create(array_merge(['report_date' => $date], $payload));
                    $newDays++;
                }
            }

            DailyCallReportUpload::create([
                'filename' => $file->getClientOriginalName(),
                'uploaded_by' => $request->user()->id,
                'new_days' => $newDays,
                'updated_days' => $updatedDays,
            ]);
        });

        return response()->json([
            'message' => "File uploaded successfully ({$file->getClientOriginalName()}): {$newDays} added, {$updatedDays} updated.",
        ]);
    }

    public function sample(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:T1')->getFont()->setBold(true);

        $examples = [
            ['2026-12-01', 420, 380, 350, 30, 7.89, 92.11, 88.5, 45, 12.86, '00:03:15', '00:00:18', 84.5, 86.0, 92.0, 310, 140, 118, 84.29, '00:02:40'],
            ['2026-12-02', 450, 400, 372, 28, 7.00, 93.00, 89.2, 50, 13.44, '00:03:08', '00:00:15', 85.1, 87.2, 93.5, 330, 155, 132, 85.16, '00:02:35'],
            ['2026-12-03', 410, 365, 340, 25, 6.85, 93.15, 90.0, 42, 12.35, '00:03:02', '00:00:14', 86.0, 88.0, 94.0, 295, 130, 112, 86.15, '00:02:28'],
        ];
        $sheet->fromArray($examples, null, 'A2');

        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), 'daily_call_center_sample.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->resolvePeriod($request);
        $rows = DailyCallReport::whereBetween('report_date', [$from, $to])->orderBy('report_date')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->getStyle('A1:T1')->getFont()->setBold(true);

        $rNum = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r->report_date->format('Y-m-d'),
                $r->ivr_hit, $r->call_offered, $r->call_answered, $r->abn,
                round($r->abn_pct * 100, 2), round($r->acr_pct * 100, 2), round($r->service_level_pct * 100, 2),
                $r->sales_query, round($r->sales_query_pct * 100, 2),
                $this->formatSec($r->ib_aht_sec), $this->formatSec($r->ib_waiting_sec),
                round($r->fcr_pct_1 * 100, 2), round($r->fcr_pct_2 * 100, 2),
                $r->qa_score !== null ? round($r->qa_score * 100, 2) : '',
                $r->customer_count, $r->attempted_call, $r->connect_call,
                round($r->connect_pct * 100, 2), $this->formatSec($r->ob_aht_sec),
            ], null, 'A'.$rNum);
            $rNum++;
        }

        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), "daily_call_report_{$from}_{$to}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolvePeriod(Request $request): array
    {
        $now = Carbon::now('Asia/Dhaka');
        $period = $request->input('period', 'this_month');

        return match ($period) {
            'last_day' => [$now->copy()->subDay()->toDateString(), $now->copy()->subDay()->toDateString()],
            'last_7' => [$now->copy()->subDays(6)->toDateString(), $now->toDateString()],
            'last_15' => [$now->copy()->subDays(14)->toDateString(), $now->toDateString()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'custom' => [$request->input('from') ?: $now->copy()->startOfMonth()->toDateString(), $request->input('to') ?: $now->toDateString()],
            default => [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()],
        };
    }

    private function parsePct(mixed $val): ?float
    {
        if ($val === null || $val === '') {
            return null;
        }
        $num = (float) str_replace('%', '', trim((string) $val));

        return $num > 1 ? $num / 100 : $num;
    }

    private function parseSeconds(mixed $val): int
    {
        $str = trim((string) $val);
        if ($str === '' || is_numeric($str)) {
            return (int) $str;
        }
        $parts = array_map('intval', explode(':', $str));
        if (count($parts) === 3) {
            return ($parts[0] * 3600) + ($parts[1] * 60) + $parts[2];
        }
        if (count($parts) === 2) {
            return ($parts[0] * 60) + $parts[1];
        }

        return 0;
    }

    private function formatSec(int $sec): string
    {
        return sprintf('%02d:%02d', intdiv($sec, 60), $sec % 60);
    }
}
