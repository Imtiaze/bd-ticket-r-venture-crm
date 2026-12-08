<?php

namespace App\Http\Controllers;

use App\Models\CrmCase;
use App\Models\CrmSetting;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PendingCallsController extends Controller
{
    public function index(): View
    {
        return view('crm.pending', [
            'serviceTypes' => ServiceType::active()->get(),
            'sla' => CrmSetting::slaConfig(),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $sla = CrmSetting::slaConfig();
        $cutoff = now()->subHours($sla['sla_hours']);
        $user = $request->user();
        $role = $user->primaryRoleName();

        // Global open-case counters
        $openQuery = CrmCase::whereIn('status', CrmCase::OPEN_STATUSES);
        $totalPending = (clone $openQuery)->count();
        $withinHours = (clone $openQuery)->where('created_at', '>=', $cutoff)->count();
        $overHours = (clone $openQuery)->where('created_at', '<', $cutoff)->count();

        $yellowCutoff = now()->subMinutes($sla['yellow_minutes']);
        $redCutoff = now()->subMinutes($sla['red_minutes']);
        $yellowCount = (clone $openQuery)
            ->where('hop_started_at', '<=', $yellowCutoff)
            ->where('hop_started_at', '>', $redCutoff)
            ->count();
        $redCount = (clone $openQuery)
            ->where('hop_started_at', '<=', $redCutoff)
            ->count();

        // Unacknowledged urgent cases for staff
        $urgentBanners = [];
        if (in_array($role, ['Backend', 'TL', 'Admin'], true)) {
            $urgentBanners = CrmCase::whereIn('status', CrmCase::OPEN_STATUSES)
                ->where('is_urgent', true)
                ->orderByDesc('urgent_at')
                ->get()
                ->filter(fn (CrmCase $c) => ! in_array($user->id, $c->urgent_acks ?? [], true))
                ->values()
                ->map(fn (CrmCase $c) => [
                    'id' => $c->id,
                    'case_number' => $c->case_number,
                    'ticket_id' => $c->ticket_id,
                    'msisdn' => $c->msisdn,
                    'urgent_reason' => $c->urgent_reason,
                    'urgent_at_dhaka' => $c->urgent_at?->timezone('Asia/Dhaka')->format('d M Y, H:i'),
                ]);
        }

        // Apply filters
        $query = CrmCase::with(['serviceType', 'category', 'creator', 'logs' => fn ($q) => $q->latest('id')->limit(1)])
            ->whereIn('status', CrmCase::OPEN_STATUSES);

        $serviceIds = array_filter((array) $request->input('service_type_ids', []));
        if (count($serviceIds) > 0) {
            $query->whereIn('service_type_id', $serviceIds);
        }

        if ($status = $request->input('status')) {
            if (in_array($status, CrmCase::OPEN_STATUSES, true)) {
                $query->where('status', $status);
            }
        }

        if ($ageFilter = $request->input('age_filter')) {
            if ($ageFilter === 'within') {
                $query->where('created_at', '>=', $cutoff);
            } elseif ($ageFilter === 'over') {
                $query->where('created_at', '<', $cutoff);
            }
        }

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('ticket_id', 'like', "%{$q}%")
                    ->orWhere('msisdn', 'like', "%{$q}%")
                    ->orWhere('account_msisdn', 'like', "%{$q}%")
                    ->orWhere('case_number', 'like', "%{$q}%");
            });
        }

        $paginated = $query
            ->orderByDesc('is_urgent')
            ->orderBy('hop_started_at')
            ->paginate(25);

        $rows = collect($paginated->items())->map(function (CrmCase $c) use ($sla) {
            $lastLog = $c->logs->first();

            return [
                'id' => $c->id,
                'case_number' => $c->case_number,
                'ticket_id' => $c->ticket_id,
                'msisdn' => $c->msisdn,
                'account_msisdn' => $c->account_msisdn,
                'service_type' => $c->serviceType?->name,
                'category' => $c->category?->name,
                'status' => $c->status,
                'is_urgent' => $c->is_urgent,
                'sla_minutes' => $c->slaAgeMinutes(),
                'sla_color' => $c->slaColor($sla),
                'hop_started_at_ms' => ($c->hop_started_at ?? $c->created_at)->getTimestampMs(),
                'agent_name' => $c->creator?->name ?? '-',
                'last_updated_by' => $lastLog?->user_name ?? '-',
                'last_updated_at' => $lastLog?->created_at?->timezone('Asia/Dhaka')->format('d M, H:i') ?? '-',
            ];
        });

        return response()->json([
            'counters' => [
                'total_pending' => $totalPending,
                'within_hours' => $withinHours,
                'over_hours' => $overHours,
                'yellow_count' => $yellowCount,
                'red_count' => $redCount,
                'sla_hours' => $sla['sla_hours'],
            ],
            'urgent_banners' => $urgentBanners,
            'sla' => $sla,
            'data' => $rows,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }
}
