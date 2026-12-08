<?php

namespace App\Http\Controllers;

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\ServiceType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CallEntryReportController extends Controller
{
    public function index(): View
    {
        return view('crm.report', [
            'callTypes' => CrmCase::CALL_TYPES,
            'callReasons' => CallReason::orderBy('name')->get(),
            'categories' => CallCategory::orderBy('name')->get(['id', 'name'])->unique('name')->values(),
            'statuses' => CrmCase::ALL_STATUSES,
            'agents' => User::role('Agent')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $paginated = $this->filteredQuery($request)->paginate(25);
        $rows = collect($paginated->items())->map(fn (CaseLog $log) => $this->formatRow($log));

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->filteredQuery($request)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Call Entry Report');

        $headers = [
            'Date Time', 'Ticket Number', 'Entry Type', 'MSISDN', 'Account MSISDN',
            'Ticket ID', 'Service Type', 'Customer Name', 'Call Type', 'Channel',
            'Call Reason', 'Category', 'Remarks', 'Operator Name', 'Agent',
            'FCR', 'Gender', 'Customer Mood', 'Status', 'Solved By',
            'Department Remarks', 'Feedback Date Time', 'Feedback Note',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:W1')->getFont()->setBold(true);

        $stringCols = [2, 4, 5, 6]; // Ticket Number, MSISDN, Account MSISDN, Ticket ID
        $rowNum = 2;

        foreach ($logs as $log) {
            $row = $this->formatRow($log);
            $values = [
                $row['date_time'],
                $row['case_number'],
                $row['entry_type'],
                $row['msisdn'],
                $row['account_msisdn'],
                $row['ticket_id'],
                $row['service_type'],
                $row['customer_name'],
                $row['call_type'],
                $row['channel'],
                $row['call_reason'],
                $row['category'],
                $row['remark'],
                $row['operator_name'],
                $row['agent'],
                $row['fcr'],
                $row['gender'],
                $row['mood'],
                $row['status'],
                $row['solved_by'],
                $row['dept_remark'],
                $row['feedback_at'],
                $row['feedback_note'],
            ];

            foreach ($values as $colIdx => $val) {
                $col = $colIdx + 1;
                if (in_array($col, $stringCols, true)) {
                    $sheet->setCellValueExplicit([$col, $rowNum], (string) $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue([$col, $rowNum], $val);
                }
            }
            $rowNum++;
        }

        $filename = 'call_entry_report_'.now('Asia/Dhaka')->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = CaseLog::with([
            'crmCase.serviceType',
            'crmCase.callReason',
            'crmCase.category',
            'crmCase.solver',
        ])
            ->whereNotNull('entry_type')
            ->orderByDesc('id');

        if ($from = $request->input('from')) {
            $startUtc = Carbon::parse($from, 'Asia/Dhaka')->startOfDay()->utc();
            $query->where('created_at', '>=', $startUtc);
        }
        if ($to = $request->input('to')) {
            $endUtc = Carbon::parse($to, 'Asia/Dhaka')->endOfDay()->utc();
            $query->where('created_at', '<=', $endUtc);
        }
        if ($agentId = $request->input('agent_id')) {
            $query->where('user_id', $agentId);
        }
        if ($ct = $request->input('call_type')) {
            $query->where(fn ($sub) => $sub->where('snapshot->call_type', $ct)->orWhereHas('crmCase', fn ($c) => $c->where('call_type', $ct)));
        }
        if ($reasonId = $request->input('call_reason_id')) {
            $query->where(fn ($sub) => $sub->where('snapshot->call_reason_id', (int) $reasonId)->orWhereHas('crmCase', fn ($c) => $c->where('call_reason_id', $reasonId)));
        }
        if ($catName = $request->input('category_name')) {
            $catIds = CallCategory::where('name', $catName)->pluck('id')->all();
            $query->whereHas('crmCase', fn ($c) => $c->whereIn('category_id', $catIds));
        }
        if ($status = $request->input('status')) {
            $query->where(fn ($sub) => $sub->where('snapshot->status', $status)->orWhereHas('crmCase', fn ($c) => $c->where('status', $status)));
        }
        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('remark', 'like', "%{$q}%")
                    ->orWhereHas('crmCase', function ($c) use ($q) {
                        $c->where('msisdn', 'like', "%{$q}%")
                            ->orWhere('account_msisdn', 'like', "%{$q}%")
                            ->orWhere('ticket_id', 'like', "%{$q}%")
                            ->orWhere('case_number', 'like', "%{$q}%");
                    });
            });
        }

        return $query;
    }

    private function formatRow(CaseLog $log): array
    {
        $c = $log->crmCase;
        $snap = $log->snapshot ?? [];

        static $serviceNames = null;
        static $reasonNames = null;
        static $categoryNames = null;

        $serviceNames ??= ServiceType::pluck('name', 'id')->all();
        $reasonNames ??= CallReason::pluck('name', 'id')->all();
        $categoryNames ??= CallCategory::pluck('name', 'id')->all();

        $svcId = $snap['service_type_id'] ?? $c?->service_type_id;
        $rsId = $snap['call_reason_id'] ?? $c?->call_reason_id;
        $catId = $snap['category_id'] ?? $c?->category_id;

        return [
            'id' => $log->id,
            'date_time' => $log->created_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'),
            'case_number' => $c?->case_number ?? '',
            'entry_type' => $log->entry_type,
            'msisdn' => $c?->msisdn ?? '',
            'account_msisdn' => $c?->account_msisdn ?? '',
            'ticket_id' => $c?->ticket_id ?? '',
            'service_type' => $serviceNames[$svcId] ?? ($c?->serviceType?->name ?? ''),
            'customer_name' => $c?->customer_name ?? '',
            'call_type' => $snap['call_type'] ?? $c?->call_type ?? '',
            'channel' => $snap['channel'] ?? $c?->channel ?? '',
            'call_reason' => $reasonNames[$rsId] ?? ($c?->callReason?->name ?? ''),
            'category' => $categoryNames[$catId] ?? ($c?->category?->name ?? ''),
            'remark' => $log->remark ?? '',
            'operator_name' => $snap['operator_name'] ?? $c?->operator_name ?? '',
            'agent' => $log->user_name,
            'fcr' => $snap['fcr'] ?? $c?->fcr ?? '',
            'gender' => $snap['gender'] ?? $c?->gender ?? '',
            'mood' => $snap['mood'] ?? $c?->mood ?? '',
            'status' => $snap['status'] ?? $c?->status ?? '',
            'solved_by' => $c?->solver?->name ?? '',
            'dept_remark' => $c?->dept_remark ?? '',
            'feedback_at' => $c?->feedback_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '',
            'feedback_note' => $c?->feedback_note ?? '',
        ];
    }
}
