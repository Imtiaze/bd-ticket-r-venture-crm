<?php

namespace App\Http\Controllers;

use App\Models\BusCancelLog;
use App\Models\BusCancelTicket;
use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CaseAttachment;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\FcrDownReason;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusCancelController extends Controller
{
    private function masterData(): array
    {
        return [
            'serviceTypes' => ServiceType::active()->get(),
            'callReasons' => CallReason::active()->get(),
            'categories' => CallCategory::active()->get(),
            'fcrDownReasons' => FcrDownReason::active()->get(),
            'callTypes' => CrmCase::CALL_TYPES,
            'channels' => CrmCase::CHANNELS,
            'genders' => CrmCase::GENDERS,
            'moods' => CrmCase::MOODS,
        ];
    }

    public function index(): View
    {
        return view('crm.buscancel', $this->masterData());
    }

    public function list(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();
        $q = trim((string) $request->input('q', ''));

        $query = BusCancelTicket::with(['poster', 'assignee'])
            ->orderByDesc('is_urgent')
            ->orderByDesc('id');

        if ($q !== '') {
            $query->where('ticket_id', 'like', "%{$q}%");
        } else {
            $query->where('status', BusCancelTicket::STATUS_NEW);
        }

        $rows = $query->paginate(25);
        $onlineAgents = in_array($role, ['Agent', 'TL', 'Admin'], true)
            ? User::onlineAgents()->orderBy('name')->get(['id', 'name'])
            : [];

        return response()->json([
            'role' => $role,
            'online_agents' => $onlineAgents,
            'data' => collect($rows->items())->map(fn (BusCancelTicket $b) => [
                'id' => $b->id,
                'crm_ticket_id' => $b->crm_ticket_id,
                'ticket_id' => $b->ticket_id,
                'instruction' => $b->instruction,
                'status' => $b->status,
                'is_urgent' => $b->is_urgent,
                'posted_by' => $b->poster?->name ?? '-',
                'posted_at' => $b->created_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
                'assigned_to' => $b->assignee?->name ?? '-',
            ]),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        if (! in_array($role, ['Backend', 'TL', 'Admin'], true)) {
            return response()->json(['message' => 'Only Backend, TL, or Admin can post Bus Cancel updates.'], 403);
        }

        $data = $request->validate([
            'ticket_ids' => ['required', 'string'],
            'instruction' => ['required', 'string'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
        ]);

        $ids = array_values(array_unique(array_filter(
            preg_split('/[\s,;]+/', trim($data['ticket_ids'])) ?: []
        )));

        if (count($ids) === 0) {
            return response()->json(['message' => 'Enter at least one Ticket ID.'], 422);
        }

        $createdCount = DB::transaction(function () use ($ids, $data, $user, $role, $request) {
            $storedFiles = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $storedFiles[] = [
                        'path' => $file->store('bus-cancel/'.now()->format('Y/m'), 'public'),
                        'name' => $file->getClientOriginalName(),
                        'mime' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ];
                }
            }

            foreach ($ids as $tid) {
                $ticket = BusCancelTicket::create([
                    'ticket_id' => $tid,
                    'instruction' => trim($data['instruction']),
                    'status' => BusCancelTicket::STATUS_NEW,
                    'posted_by' => $user->id,
                ]);

                BusCancelLog::create([
                    'bus_cancel_ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_role' => $role,
                    'action' => 'Posted',
                    'remark' => trim($data['instruction']),
                ]);

                foreach ($storedFiles as $f) {
                    CaseAttachment::create([
                        'attachable_type' => BusCancelTicket::class,
                        'attachable_id' => $ticket->id,
                        'uploaded_by' => $user->id,
                        'disk' => 'public',
                        'path' => $f['path'],
                        'original_name' => $f['name'],
                        'mime_type' => $f['mime'],
                        'size' => $f['size'],
                    ]);
                }
            }

            return count($ids);
        });

        return response()->json(['message' => "{$createdCount} Bus Cancel task(s) posted."], 201);
    }

    public function start(Request $request, BusCancelTicket $busCancelTicket): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        if (! in_array($role, ['Agent', 'TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $targetId = $request->input('agent_id') ?: $user->id;
        if ($request->filled('agent_id')) {
            $agent = User::onlineAgents()->where('id', $targetId)->first();
            if (! $agent) {
                return response()->json(['message' => 'Selected agent must be Online.'], 422);
            }
        } else {
            $agent = $user;
        }

        if ($busCancelTicket->status !== BusCancelTicket::STATUS_NEW) {
            return response()->json(['message' => 'Task is no longer Open.'], 422);
        }

        DB::transaction(function () use ($busCancelTicket, $agent, $user, $role) {
            BusCancelTicket::ensureCrmTicketId($busCancelTicket);
            $busCancelTicket->update([
                'status' => BusCancelTicket::STATUS_ONGOING,
                'assigned_to' => $agent->id,
                'started_at' => now(),
                'version' => $busCancelTicket->version + 1,
            ]);

            BusCancelLog::create([
                'bus_cancel_ticket_id' => $busCancelTicket->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => $agent->id === $user->id ? 'Started - Ongoing' : 'Assigned to '.$agent->name,
                'remark' => '',
            ]);
        });

        return response()->json(['message' => "Task assigned to {$agent->name}."]);
    }

    public function assignedIndex(): View
    {
        return view('crm.bcassigned', $this->masterData());
    }

    public function assignedList(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        $query = BusCancelTicket::with(['poster', 'assignee', 'logs' => fn ($q) => $q->latest('id')->limit(1)])
            ->where('status', BusCancelTicket::STATUS_ONGOING)
            ->orderByDesc('is_urgent')
            ->orderBy('started_at');

        if ($role === 'Agent') {
            $query->where('assigned_to', $user->id);
        }

        $onlineAgents = in_array($role, ['Agent', 'TL', 'Admin'], true)
            ? User::onlineAgents()->orderBy('name')->get(['id', 'name'])
            : [];

        return response()->json([
            'role' => $role,
            'online_agents' => $onlineAgents,
            'data' => $query->get()->map(fn (BusCancelTicket $b) => [
                'id' => $b->id,
                'crm_ticket_id' => $b->crm_ticket_id,
                'ticket_id' => $b->ticket_id,
                'instruction' => $b->instruction,
                'is_urgent' => $b->is_urgent,
                'assigned_to_id' => $b->assigned_to,
                'assigned_to_name' => $b->assignee?->name ?? '-',
                'started_at' => $b->started_at?->timezone('Asia/Dhaka')->format('d M, H:i') ?? '-',
                'last_remark' => $b->logs->first()?->remark ?? '',
            ]),
        ]);
    }

    public function reassign(Request $request, BusCancelTicket $busCancelTicket): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        if (! in_array($role, ['Agent', 'TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate(['agent_id' => ['required', 'integer', 'exists:users,id']]);
        $agent = User::onlineAgents()->where('id', $data['agent_id'])->first();
        if (! $agent) {
            return response()->json(['message' => 'Selected agent must be Online.'], 422);
        }

        $prev = $busCancelTicket->assignee?->name ?? '-';
        DB::transaction(function () use ($busCancelTicket, $agent, $prev, $user, $role) {
            $busCancelTicket->update([
                'assigned_to' => $agent->id,
                'version' => $busCancelTicket->version + 1,
            ]);
            BusCancelLog::create([
                'bus_cancel_ticket_id' => $busCancelTicket->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => 'Reassigned',
                'remark' => "From {$prev} to {$agent->name}",
            ]);
        });

        return response()->json(['message' => "Reassigned to {$agent->name}."]);
    }

    public function show(Request $request, BusCancelTicket $busCancelTicket): JsonResponse
    {
        $role = $request->user()->primaryRoleName();
        $busCancelTicket->load(['poster', 'assignee', 'resolver', 'serviceType', 'callReason', 'category', 'logs', 'attachments']);

        return response()->json([
            'ticket' => [
                'id' => $busCancelTicket->id,
                'crm_ticket_id' => $busCancelTicket->crm_ticket_id,
                'ticket_id' => $busCancelTicket->ticket_id,
                'instruction' => $busCancelTicket->instruction,
                'status' => $busCancelTicket->status,
                'is_urgent' => $busCancelTicket->is_urgent,
                'posted_by' => $busCancelTicket->poster?->name ?? '-',
                'assigned_to' => $busCancelTicket->assignee?->name ?? '-',
                'msisdn' => $busCancelTicket->msisdn ?? '',
                'customer_name' => $busCancelTicket->customer_name ?? '',
                'service_type_id' => $busCancelTicket->service_type_id,
                'service_type' => $busCancelTicket->serviceType?->name ?? '-',
                'call_type' => $busCancelTicket->call_type ?? '',
                'channel' => $busCancelTicket->channel ?? '',
                'call_reason_id' => $busCancelTicket->call_reason_id,
                'call_reason' => $busCancelTicket->callReason?->name ?? '-',
                'category_id' => $busCancelTicket->category_id,
                'category' => $busCancelTicket->category?->name ?? '-',
                'fcr' => $busCancelTicket->fcr ?? '',
                'fcr_down_reason_id' => $busCancelTicket->fcr_down_reason_id,
                'gender' => $busCancelTicket->gender ?? '',
                'mood' => $busCancelTicket->mood ?? '',
                'operator_name' => $busCancelTicket->operator_name ?? '',
                'version' => $busCancelTicket->version,
                'is_read_only' => $role === 'Client',
                'needs_entry_details' => $role === 'Agent' && $busCancelTicket->status === BusCancelTicket::STATUS_ONGOING,
                'can_close' => in_array($role, ['Backend', 'TL', 'Admin'], true) && in_array($busCancelTicket->status, [BusCancelTicket::STATUS_NEW, BusCancelTicket::STATUS_RESOLVED], true),
                'can_resolve' => $role !== 'Client' && in_array($busCancelTicket->status, [BusCancelTicket::STATUS_NEW, BusCancelTicket::STATUS_ONGOING], true),
                'can_send_to_backend' => $role === 'Agent' && $busCancelTicket->status === BusCancelTicket::STATUS_ONGOING,
            ],
            'logs' => $busCancelTicket->logs->sortByDesc('id')->values()->map(fn (BusCancelLog $l) => [
                'id' => $l->id,
                'action' => $l->action,
                'remark' => $l->remark,
                'user_name' => $l->user_name,
                'user_role' => $l->user_role,
                'created_at_dhaka' => $l->created_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
            ]),
            'attachments' => $busCancelTicket->attachments->map(fn (CaseAttachment $a) => [
                'id' => $a->id,
                'name' => $a->original_name,
                'url' => $a->url(),
            ]),
        ]);
    }

    public function act(Request $request, BusCancelTicket $busCancelTicket): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        if ($role === 'Client') {
            return response()->json(['message' => 'Client users are read-only.'], 403);
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['save_remark', 'resolve', 'send_to_backend', 'close', 'escalate_urgent'])],
            'remark' => ['required', 'string'],
            'version' => ['required', 'integer'],
        ]);

        if ((int) $validated['version'] !== (int) $busCancelTicket->version) {
            return response()->json(['message' => 'Ticket was updated by another user. Please refresh.'], 409);
        }

        $action = $validated['action'];
        $remark = trim($validated['remark']);

        $entryDetails = null;
        if ($role === 'Agent' && in_array($action, ['save_remark', 'resolve', 'send_to_backend'], true)) {
            $entryDetails = $request->validate([
                'msisdn' => ['required', 'regex:/^01\d{9}$/'],
                'customer_name' => ['nullable', 'string', 'max:120'],
                'service_type_id' => ['required', 'exists:service_types,id'],
                'call_type' => ['required', Rule::in(CrmCase::CALL_TYPES)],
                'channel' => ['nullable', Rule::requiredIf(fn () => $request->input('call_type') === 'Query Management'), Rule::in(CrmCase::CHANNELS)],
                'call_reason_id' => ['required', 'exists:call_reasons,id'],
                'category_id' => ['required', 'exists:call_categories,id'],
                'fcr' => ['required', Rule::in(['Yes', 'No'])],
                'fcr_down_reason_id' => ['nullable', Rule::requiredIf(fn () => $request->input('fcr') === 'No'), 'exists:fcr_down_reasons,id'],
                'gender' => ['required', Rule::in(CrmCase::GENDERS)],
                'mood' => ['required', Rule::in(CrmCase::MOODS)],
                'operator_name' => ['nullable', 'string', 'max:120'],
            ]);
        }

        DB::transaction(function () use ($busCancelTicket, $user, $role, $action, $remark, $entryDetails, $request) {
            BusCancelTicket::ensureCrmTicketId($busCancelTicket);

            if ($entryDetails) {
                $busCancelTicket->fill([
                    'msisdn' => $entryDetails['msisdn'],
                    'account_msisdn' => $entryDetails['msisdn'],
                    'customer_name' => $entryDetails['customer_name'] ?? $busCancelTicket->customer_name,
                    'service_type_id' => $entryDetails['service_type_id'],
                    'call_type' => $entryDetails['call_type'],
                    'channel' => $entryDetails['call_type'] === 'Query Management' ? $entryDetails['channel'] : null,
                    'call_reason_id' => $entryDetails['call_reason_id'],
                    'category_id' => $entryDetails['category_id'],
                    'fcr' => $entryDetails['fcr'],
                    'fcr_down_reason_id' => $entryDetails['fcr'] === 'No' ? $entryDetails['fcr_down_reason_id'] : null,
                    'gender' => $entryDetails['gender'],
                    'mood' => $entryDetails['mood'],
                    'operator_name' => $entryDetails['operator_name'] ?? null,
                ]);
            }

            $logAction = 'Remark';
            $entryType = $role === 'Agent' ? 'Bus Cancel Remark' : null;

            if ($action === 'escalate_urgent') {
                $busCancelTicket->is_urgent = true;
                $busCancelTicket->urgent_by = $user->id;
                $busCancelTicket->urgent_at = now();
                $busCancelTicket->urgent_reason = $remark;
                $logAction = 'ESCALATED - URGENT';
                $entryType = null;
            } elseif ($action === 'resolve') {
                $busCancelTicket->status = BusCancelTicket::STATUS_RESOLVED;
                $busCancelTicket->resolved_by = $user->id;
                $busCancelTicket->resolved_at = now();
                $logAction = 'Resolved';
                $entryType = $role === 'Agent' ? 'Bus Cancel Resolved' : null;
            } elseif ($action === 'close') {
                $busCancelTicket->status = BusCancelTicket::STATUS_CLOSED;
                $busCancelTicket->closed_by = $user->id;
                $busCancelTicket->closed_at = now();
                $logAction = 'Closed';
                $entryType = null;
            } elseif ($action === 'send_to_backend') {
                $cat = CallCategory::findOrFail($entryDetails['category_id']);
                $linkedCase = CrmCase::create([
                    'case_number' => CrmCase::generateCaseNumber($cat),
                    'ticket_id' => $busCancelTicket->ticket_id,
                    'bc_id' => $busCancelTicket->id,
                    'msisdn' => $entryDetails['msisdn'],
                    'account_msisdn' => $entryDetails['msisdn'],
                    'customer_name' => $entryDetails['customer_name'] ?? null,
                    'service_type_id' => $entryDetails['service_type_id'],
                    'call_type' => $entryDetails['call_type'],
                    'channel' => $entryDetails['call_type'] === 'Query Management' ? $entryDetails['channel'] : null,
                    'call_reason_id' => $entryDetails['call_reason_id'],
                    'category_id' => $entryDetails['category_id'],
                    'fcr' => $entryDetails['fcr'],
                    'fcr_down_reason_id' => $entryDetails['fcr'] === 'No' ? $entryDetails['fcr_down_reason_id'] : null,
                    'gender' => $entryDetails['gender'],
                    'mood' => $entryDetails['mood'],
                    'operator_name' => $entryDetails['operator_name'] ?? null,
                    'status' => CrmCase::STATUS_NOT_SOLVED,
                    'is_not_solved' => true,
                    'created_by' => $user->id,
                    'hop_started_at' => now(),
                ]);

                CaseLog::create([
                    'case_id' => $linkedCase->id,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_role' => $role,
                    'action' => 'Sent to Backend from Bus Cancel',
                    'entry_type' => 'Sent to Backend',
                    'new_value' => ['status' => CrmCase::STATUS_NOT_SOLVED],
                    'snapshot' => array_merge($entryDetails, ['status' => CrmCase::STATUS_NOT_SOLVED]),
                    'remark' => $remark,
                ]);

                $busCancelTicket->status = BusCancelTicket::STATUS_WITH_BACKEND;
                $busCancelTicket->linked_case_id = $linkedCase->id;
                $logAction = 'Sent to Backend (Case '.$linkedCase->case_number.')';
                $entryType = null;
            }

            $busCancelTicket->version = $busCancelTicket->version + 1;
            $busCancelTicket->save();

            BusCancelLog::create([
                'bus_cancel_ticket_id' => $busCancelTicket->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => $logAction,
                'entry_type' => $entryType,
                'remark' => $remark,
                'snapshot' => $entryDetails ? array_merge($entryDetails, ['status' => $busCancelTicket->status]) : null,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('bus-cancel/'.now()->format('Y/m'), 'public');
                    CaseAttachment::create([
                        'attachable_type' => BusCancelTicket::class,
                        'attachable_id' => $busCancelTicket->id,
                        'uploaded_by' => $user->id,
                        'disk' => 'public',
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            }
        });

        return response()->json(['message' => 'Bus Cancel ticket updated.']);
    }

    public function reportIndex(): View
    {
        return view('crm.bcreport');
    }

    public function reportData(Request $request): JsonResponse
    {
        $query = BusCancelTicket::with(['poster', 'assignee', 'resolver', 'closer', 'logs' => fn ($q) => $q->latest('id')->limit(1)])
            ->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(fn ($sub) => $sub->where('ticket_id', 'like', "%{$q}%")->orWhere('crm_ticket_id', 'like', "%{$q}%")->orWhere('msisdn', 'like', "%{$q}%"));
        }

        $paginated = $query->paginate(25);

        return response()->json([
            'data' => collect($paginated->items())->map(fn (BusCancelTicket $b) => [
                'id' => $b->id,
                'crm_ticket_id' => $b->crm_ticket_id ?? '-',
                'ticket_id' => $b->ticket_id,
                'instruction' => $b->instruction,
                'posted_by' => $b->poster?->name ?? '-',
                'posted_at' => $b->created_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'),
                'status' => $b->status,
                'agent' => $b->assignee?->name ?? '-',
                'started_at' => $b->started_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '-',
                'resolved_by' => $b->resolver?->name ?? '-',
                'resolved_at' => $b->resolved_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '-',
                'closed_by' => $b->closer?->name ?? '-',
                'closed_at' => $b->closed_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '-',
                'is_urgent' => $b->is_urgent ? 'Yes' : 'No',
                'last_remark' => $b->logs->first()?->remark ?? '',
            ]),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function reportExport(Request $request): StreamedResponse
    {
        $rows = BusCancelTicket::with(['poster', 'assignee', 'resolver', 'closer', 'logs' => fn ($q) => $q->latest('id')->limit(1)])
            ->orderByDesc('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Bus Cancel Report');

        $headers = [
            'CRM Ticket ID', 'Ticket ID', 'Instruction', 'Posted By', 'Posted At',
            'Status', 'Agent', 'Started At', 'Resolved At', 'Resolved By',
            'Closed By', 'Closed At', 'Urgent', 'Urgent Reason', 'Last Remark',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:O1')->getFont()->setBold(true);

        $r = 2;
        foreach ($rows as $b) {
            $sheet->setCellValueExplicit([1, $r], (string) ($b->crm_ticket_id ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([2, $r], (string) $b->ticket_id, DataType::TYPE_STRING);
            $sheet->setCellValue([3, $r], $b->instruction);
            $sheet->setCellValue([4, $r], $b->poster?->name ?? '');
            $sheet->setCellValue([5, $r], $b->created_at->timezone('Asia/Dhaka')->format('Y-m-d H:i'));
            $sheet->setCellValue([6, $r], $b->status);
            $sheet->setCellValue([7, $r], $b->assignee?->name ?? '');
            $sheet->setCellValue([8, $r], $b->started_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '');
            $sheet->setCellValue([9, $r], $b->resolved_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '');
            $sheet->setCellValue([10, $r], $b->resolver?->name ?? '');
            $sheet->setCellValue([11, $r], $b->closer?->name ?? '');
            $sheet->setCellValue([12, $r], $b->closed_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i') ?? '');
            $sheet->setCellValue([13, $r], $b->is_urgent ? 'Yes' : 'No');
            $sheet->setCellValue([14, $r], $b->urgent_reason ?? '');
            $sheet->setCellValue([15, $r], $b->logs->first()?->remark ?? '');
            $r++;
        }

        $filename = 'bus_cancel_report_'.now('Asia/Dhaka')->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
