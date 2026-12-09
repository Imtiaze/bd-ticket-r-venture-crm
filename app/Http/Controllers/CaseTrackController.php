<?php

namespace App\Http\Controllers;

use App\Models\BusCancelTicket;
use App\Models\CrmCase;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaseTrackController extends Controller
{
    public function index(): View
    {
        return view('crm.ctrack');
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $from = $request->input('from');
        $to = $request->input('to');

        if ($q === '' && ! $from && ! $to) {
            return response()->json(['message' => 'Enter search text (min 3 chars) or a date range.'], 422);
        }
        if ($q !== '' && mb_strlen($q) < 3) {
            return response()->json(['message' => 'Search text must be at least 3 characters.'], 422);
        }

        $startUtc = $from ? Carbon::parse($from, 'Asia/Dhaka')->startOfDay()->utc() : null;
        $endUtc = $to ? Carbon::parse($to, 'Asia/Dhaka')->endOfDay()->utc() : null;

        $cases = CrmCase::with(['logs'])
            ->when($q !== '', fn ($qry) => $qry->where(fn ($sub) => $sub
                ->where('ticket_id', 'like', "%{$q}%")
                ->orWhere('msisdn', 'like', "%{$q}%")
                ->orWhere('account_msisdn', 'like', "%{$q}%")
                ->orWhere('case_number', 'like', "%{$q}%")))
            ->when($startUtc && $endUtc, fn ($qry) => $qry->whereHas('logs', fn ($l) => $l->whereBetween('created_at', [$startUtc, $endUtc])))
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (CrmCase $c) => [
                'type' => 'case',
                'type_label' => 'Call Case',
                'id' => $c->id,
                'crm_id' => $c->case_number,
                'ticket_id' => $c->ticket_id ?: '-',
                'msisdn' => $c->msisdn,
                'summary' => $c->customer_name ?: '-',
                'status' => $c->displayStatus(),
                'steps' => $c->logs->count(),
            ]);

        $bcs = BusCancelTicket::with(['logs'])
            ->when($q !== '', fn ($qry) => $qry->where(fn ($sub) => $sub
                ->where('ticket_id', 'like', "%{$q}%")
                ->orWhere('crm_ticket_id', 'like', "%{$q}%")
                ->orWhere('msisdn', 'like', "%{$q}%")))
            ->when($startUtc && $endUtc, fn ($qry) => $qry->whereHas('logs', fn ($l) => $l->whereBetween('created_at', [$startUtc, $endUtc])))
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (BusCancelTicket $b) => [
                'type' => 'bc',
                'type_label' => 'Bus Cancel',
                'id' => $b->id,
                'crm_id' => $b->crm_ticket_id ?: $b->ticket_id,
                'ticket_id' => $b->ticket_id,
                'msisdn' => $b->msisdn ?: '-',
                'summary' => $b->instruction,
                'status' => $b->status,
                'steps' => $b->logs->count(),
            ]);

        return response()->json(['data' => $cases->concat($bcs)->values()]);
    }

    public function exportExcel(Request $request, string $type, int $id): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($type === 'case') {
            $item = CrmCase::with(['serviceType', 'callReason', 'category', 'logs.attachments'])->findOrFail($id);
            $sheet->fromArray([
                ['Case Number', $item->case_number, 'Ticket ID', $item->ticket_id],
                ['MSISDN', $item->msisdn, 'Customer', $item->customer_name],
                ['Service', $item->serviceType?->name, 'Status', $item->displayStatus()],
            ], null, 'A1');
            $sheet->setCellValueExplicit('B1', (string) $item->case_number, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B2', (string) $item->msisdn, DataType::TYPE_STRING);

            $sheet->fromArray(['Step', 'Date & Time', 'User', 'Role', 'Action', 'Remarks / Notes', 'Attachments'], null, 'A5');
            $sheet->getStyle('A5:G5')->getFont()->setBold(true);

            $r = 6;
            foreach ($item->logs as $idx => $l) {
                $atts = $l->attachments->pluck('original_name')->implode(', ');
                $sheet->fromArray([
                    $idx + 1,
                    $l->created_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'),
                    $l->user_name,
                    $l->user_role,
                    $l->action,
                    $l->remark,
                    $atts,
                ], null, 'A'.$r);
                $r++;
            }
            $filename = "case_track_{$item->case_number}.xlsx";
        } else {
            $item = BusCancelTicket::with(['logs'])->findOrFail($id);
            $sheet->fromArray([
                ['CRM Ticket ID', $item->crm_ticket_id ?: '-', 'Ticket ID', $item->ticket_id],
                ['MSISDN', $item->msisdn ?: '-', 'Status', $item->status],
            ], null, 'A1');
            $sheet->fromArray(['Step', 'Date & Time', 'User', 'Role', 'Action', 'Remarks / Notes'], null, 'A4');
            $sheet->getStyle('A4:F4')->getFont()->setBold(true);

            $r = 5;
            foreach ($item->logs as $idx => $l) {
                $sheet->fromArray([
                    $idx + 1,
                    $l->created_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'),
                    $l->user_name,
                    $l->user_role,
                    $l->action,
                    $l->remark,
                ], null, 'A'.$r);
                $r++;
            }
            $filename = "bc_track_{$item->ticket_id}.xlsx";
        }

        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
