<?php

namespace App\Http\Controllers;

use App\Models\BusCancelLog;
use App\Models\BusCancelTicket;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        return view('crm.review');
    }

    public function list(): JsonResponse
    {
        $cases = CrmCase::with(['serviceType', 'category', 'creator'])
            ->where('status', CrmCase::STATUS_REVIEW)
            ->orderByDesc('review_at')
            ->get()
            ->map(fn (CrmCase $c) => [
                'item_type' => 'case',
                'id' => $c->id,
                'number' => $c->case_number,
                'ticket_id' => $c->ticket_id,
                'msisdn' => $c->msisdn,
                'service_type' => $c->serviceType?->name ?? '-',
                'category' => $c->category?->name ?? '-',
                'origin' => $c->review_from ?: 'Agent Solved',
                'submitted_by' => User::find($c->review_by)?->name ?? '-',
                'remark' => $c->review_note ?? '',
                'time_dhaka' => $c->review_at?->timezone('Asia/Dhaka')->format('d M Y, H:i') ?? '-',
            ]);

        $bcTickets = BusCancelTicket::with(['serviceType', 'category', 'resolver'])
            ->where('status', BusCancelTicket::STATUS_RESOLVED)
            ->orderByDesc('resolved_at')
            ->get()
            ->map(function (BusCancelTicket $b) {
                $lastLog = $b->logs()->latest('id')->first();

                return [
                    'item_type' => 'bc',
                    'id' => $b->id,
                    'number' => $b->crm_ticket_id ?: $b->ticket_id,
                    'ticket_id' => $b->ticket_id,
                    'msisdn' => $b->msisdn ?: '-',
                    'service_type' => $b->serviceType?->name ?? 'Bus Cancel',
                    'category' => $b->category?->name ?? '-',
                    'origin' => 'Bus Cancel',
                    'submitted_by' => $b->resolver?->name ?? '-',
                    'remark' => $lastLog?->remark ?? '',
                    'time_dhaka' => $b->resolved_at?->timezone('Asia/Dhaka')->format('d M Y, H:i') ?? '-',
                ];
            });

        $onlineAgents = User::onlineAgents()->orderBy('name')->get(['id', 'name', 'username']);

        return response()->json([
            'online_agents' => $onlineAgents,
            'data' => $cases->concat($bcTickets)->values(),
        ]);
    }

    public function decideCase(Request $request, CrmCase $crmCase): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        $data = $request->validate([
            'action' => ['required', Rule::in(['close', 'send_to_feedback', 'transfer_to_backend', 'assign_agent'])],
            'remark' => ['nullable', 'string'],
            'agent_id' => ['nullable', Rule::requiredIf(fn () => $request->input('action') === 'assign_agent'), 'integer', 'exists:users,id'],
            'version' => ['required', 'integer'],
        ]);

        if ((int) $data['version'] !== (int) $crmCase->version) {
            return response()->json(['message' => 'Case was updated by another user. Please refresh.'], 409);
        }

        if ($crmCase->status !== CrmCase::STATUS_REVIEW) {
            return response()->json(['message' => 'Case is not in Review state.'], 422);
        }

        $remark = trim((string) ($data['remark'] ?? ''));

        DB::transaction(function () use ($crmCase, $data, $remark, $user, $role) {
            $action = $data['action'];
            $logAction = '';

            if ($action === 'close') {
                $crmCase->status = CrmCase::STATUS_CLOSED;
                $crmCase->closed_by = $user->id;
                $crmCase->closed_at = now();
                $logAction = 'Closed after review';

                if ($crmCase->bc_id) {
                    $bc = BusCancelTicket::find($crmCase->bc_id);
                    if ($bc && $bc->status !== BusCancelTicket::STATUS_CLOSED) {
                        $bc->update([
                            'status' => BusCancelTicket::STATUS_CLOSED,
                            'closed_by' => $user->id,
                            'closed_at' => now(),
                            'version' => $bc->version + 1,
                        ]);
                        BusCancelLog::create([
                            'bus_cancel_ticket_id' => $bc->id,
                            'user_id' => $user->id,
                            'user_name' => $user->name,
                            'user_role' => $role,
                            'action' => 'Closed - linked case closed',
                            'remark' => $remark,
                        ]);
                    }
                }
            } elseif ($action === 'send_to_feedback') {
                $crmCase->status = CrmCase::STATUS_SOLVED;
                $crmCase->assigned_to = null;
                $logAction = 'Sent to Feedback after review';
            } elseif ($action === 'transfer_to_backend') {
                $crmCase->status = CrmCase::STATUS_NOT_SOLVED;
                $crmCase->is_not_solved = true;
                $crmCase->assigned_to = null;
                $crmCase->hop_started_at = now();
                $logAction = 'Transferred to Backend after review';
            } elseif ($action === 'assign_agent') {
                $agent = User::onlineAgents()->where('id', $data['agent_id'])->firstOrFail();
                $crmCase->status = CrmCase::STATUS_ASSIGNED;
                $crmCase->assigned_to = $agent->id;
                $crmCase->hop_started_at = now();
                $logAction = 'Assigned to '.$agent->name.' after review';
            }

            $crmCase->version = $crmCase->version + 1;
            $crmCase->save();

            CaseLog::create([
                'case_id' => $crmCase->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => $logAction,
                'old_value' => ['status' => CrmCase::STATUS_REVIEW],
                'new_value' => ['status' => $crmCase->status],
                'remark' => $remark,
            ]);
        });

        return response()->json(['message' => 'Review decision saved.']);
    }

    public function decideBusCancel(Request $request, BusCancelTicket $busCancelTicket): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        $data = $request->validate([
            'action' => ['required', Rule::in(['close', 'send_back'])],
            'remark' => [Rule::requiredIf(fn () => $request->input('action') === 'send_back'), 'nullable', 'string'],
        ]);

        if ($busCancelTicket->status !== BusCancelTicket::STATUS_RESOLVED) {
            return response()->json(['message' => 'Bus Cancel ticket is not awaiting review.'], 422);
        }

        $remark = trim((string) ($data['remark'] ?? ''));

        DB::transaction(function () use ($busCancelTicket, $data, $remark, $user, $role) {
            if ($data['action'] === 'close') {
                $busCancelTicket->update([
                    'status' => BusCancelTicket::STATUS_CLOSED,
                    'closed_by' => $user->id,
                    'closed_at' => now(),
                    'version' => $busCancelTicket->version + 1,
                ]);
                $logAction = 'Closed after review';
            } else {
                $busCancelTicket->update([
                    'status' => BusCancelTicket::STATUS_ONGOING,
                    'version' => $busCancelTicket->version + 1,
                ]);
                $logAction = 'Sent back to Ongoing';
            }

            BusCancelLog::create([
                'bus_cancel_ticket_id' => $busCancelTicket->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => $logAction,
                'remark' => $remark,
            ]);
        });

        return response()->json(['message' => 'Bus Cancel review decision saved.']);
    }
}
