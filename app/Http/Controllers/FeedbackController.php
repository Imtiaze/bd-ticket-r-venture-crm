<?php

namespace App\Http\Controllers;

use App\Models\BusCancelTicket;
use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\FcrDownReason;
use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FeedbackController extends Controller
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
        return view('crm.feedback', $this->masterData());
    }

    public function list(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();
        $masked = in_array($role, ['Backend', 'Client'], true);

        $query = CrmCase::with(['serviceType', 'category', 'creator', 'solver', 'assignee'])
            ->where(function ($q) use ($masked) {
                $q->where('status', CrmCase::STATUS_SOLVED);
                if ($masked) {
                    $q->orWhere('status', CrmCase::STATUS_ASSIGNED);
                }
            })
            ->orderByDesc('updated_at');

        $cases = $query->get();

        if ($role === 'Agent') {
            $cases = $cases->sortByDesc(fn (CrmCase $c) => $c->created_by === $user->id ? 1 : 0)->values();
        }

        $rows = $cases->map(function (CrmCase $c) use ($user, $masked) {
            return [
                'id' => $c->id,
                'case_number' => $c->case_number,
                'ticket_id' => $c->ticket_id,
                'msisdn' => $c->msisdn,
                'customer_name' => $c->customer_name,
                'service_type' => $c->serviceType?->name,
                'category' => $c->category?->name,
                'status' => $c->status === CrmCase::STATUS_ASSIGNED ? 'Ongoing' : 'Open',
                'is_ongoing' => $c->status === CrmCase::STATUS_ASSIGNED,
                'is_mine' => ! $masked && $c->created_by === $user->id,
                'complaint_by' => $masked ? null : ($c->creator?->name ?? '-'),
                'solved_by' => $masked ? null : ($c->solver?->name ?? '-'),
                'dept_remark' => $c->dept_remark ?? '',
                'updated_at_dhaka' => $c->updated_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
            ];
        });

        $onlineAgents = $masked
            ? []
            : User::onlineAgents()->orderBy('name')->get(['id', 'name', 'username']);

        return response()->json([
            'masked' => $masked,
            'role' => $role,
            'online_agents' => $onlineAgents,
            'data' => $rows,
        ]);
    }

    public function assign(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        if (in_array($role, ['Backend', 'Client'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'case_ids' => ['required', 'array', 'min:1'],
            'case_ids.*' => ['integer', 'exists:cases,id'],
            'agent_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $agent = User::onlineAgents()->where('id', $data['agent_id'])->first();
        if (! $agent) {
            return response()->json(['message' => 'Selected agent must be Online.'], 422);
        }

        $count = DB::transaction(function () use ($data, $agent, $user, $role) {
            $cases = CrmCase::whereIn('id', $data['case_ids'])
                ->where('status', CrmCase::STATUS_SOLVED)
                ->get();

            foreach ($cases as $c) {
                $c->update([
                    'status' => CrmCase::STATUS_ASSIGNED,
                    'assigned_to' => $agent->id,
                    'hop_started_at' => now(),
                    'version' => $c->version + 1,
                ]);

                CaseLog::create([
                    'case_id' => $c->id,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_role' => $role,
                    'action' => 'Assigned for feedback',
                    'old_value' => ['status' => CrmCase::STATUS_SOLVED],
                    'new_value' => ['status' => CrmCase::STATUS_ASSIGNED, 'assigned_to' => $agent->name],
                    'remark' => 'To '.$agent->name,
                ]);
            }

            return $cases->count();
        });

        return response()->json(['message' => "{$count} case(s) assigned to {$agent->name}."]);
    }

    public function assignIndex(): View
    {
        return view('crm.assign', $this->masterData());
    }

    public function assignList(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        $query = CrmCase::with(['serviceType', 'assignee', 'logs' => fn ($q) => $q->latest('id')->limit(5)])
            ->where('status', CrmCase::STATUS_ASSIGNED)
            ->orderBy('hop_started_at');

        if ($role === 'Agent') {
            $query->where('assigned_to', $user->id);
        }

        $rows = $query->get()->map(function (CrmCase $c) {
            $assignLog = $c->logs->first(fn (CaseLog $l) => in_array($l->action, ['Assigned for feedback', 'Reassigned'], true));
            $lastLog = $c->logs->first();

            return [
                'id' => $c->id,
                'case_number' => $c->case_number,
                'ticket_id' => $c->ticket_id,
                'msisdn' => $c->msisdn,
                'customer_name' => $c->customer_name,
                'service_type' => $c->serviceType?->name,
                'is_urgent' => $c->is_urgent,
                'assigned_to_id' => $c->assigned_to,
                'assigned_to_name' => $c->assignee?->name ?? '-',
                'assigned_by' => $assignLog?->user_name ?? '-',
                'assigned_at_dhaka' => ($c->hop_started_at ?? $c->updated_at)->timezone('Asia/Dhaka')->format('d M, H:i'),
                'last_remark' => $lastLog?->remark ?? '',
            ];
        });

        $onlineAgents = User::onlineAgents()->orderBy('name')->get(['id', 'name', 'username']);

        return response()->json([
            'role' => $role,
            'online_agents' => $onlineAgents,
            'data' => $rows,
        ]);
    }

    public function reassign(Request $request, CrmCase $crmCase): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        $data = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        if ($crmCase->status !== CrmCase::STATUS_ASSIGNED) {
            return response()->json(['message' => 'Only assigned cases can be reassigned.'], 422);
        }

        $agent = User::onlineAgents()->where('id', $data['agent_id'])->first();
        if (! $agent) {
            return response()->json(['message' => 'Selected agent must be Online.'], 422);
        }

        $prevName = $crmCase->assignee?->name ?? '-';

        DB::transaction(function () use ($crmCase, $agent, $prevName, $user, $role) {
            $crmCase->update([
                'assigned_to' => $agent->id,
                'hop_started_at' => now(),
                'version' => $crmCase->version + 1,
            ]);

            CaseLog::create([
                'case_id' => $crmCase->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => 'Reassigned',
                'old_value' => ['assigned_to' => $prevName],
                'new_value' => ['assigned_to' => $agent->name],
                'remark' => "From {$prevName} to {$agent->name}",
            ]);
        });

        return response()->json(['message' => "Reassigned to {$agent->name}."]);
    }
}
