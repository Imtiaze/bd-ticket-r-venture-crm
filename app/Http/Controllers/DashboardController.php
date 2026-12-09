<?php

namespace App\Http\Controllers;

use App\Models\BusCancelTicket;
use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CrmCase;
use App\Models\CrmSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function agent(): View
    {
        return view('crm.agent-dashboard', [
            'today' => Carbon::now('Asia/Dhaka')->toDateString(),
        ]);
    }

    public function agentData(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::now('Asia/Dhaka')->toDateString();
        $from = $request->input('from') ?: $today;
        $to = $request->input('to') ?: $today;

        $startUtc = Carbon::parse($from, 'Asia/Dhaka')->startOfDay()->utc();
        $endUtc = Carbon::parse($to, 'Asia/Dhaka')->endOfDay()->utc();

        $cases = CrmCase::where('created_by', $user->id)
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->get(['call_type', 'channel', 'status']);

        $assignedPending = CrmCase::where('assigned_to', $user->id)
            ->where('status', CrmCase::STATUS_ASSIGNED)
            ->count();

        return response()->json([
            'kpis' => [
                'total_call' => $cases->count(),
                'inbound' => $cases->where('call_type', 'Inbound')->count(),
                'outbound' => $cases->where('call_type', 'Outbound')->count(),
                'inbox' => $cases->where('call_type', 'Query Management')->where('channel', 'Inbox')->count(),
                'comment' => $cases->where('call_type', 'Query Management')->where('channel', 'Comment')->count(),
                'solved' => $cases->whereIn('status', [CrmCase::STATUS_SOLVED, CrmCase::STATUS_CLOSED])->count(),
                'not_solved' => $cases->whereIn('status', CrmCase::OPEN_STATUSES)->count(),
                'pending_assigned' => $assignedPending,
            ],
        ]);
    }

    public function live(): View
    {
        return view('crm.live-dashboard', [
            'today' => Carbon::now('Asia/Dhaka')->toDateString(),
            'agents' => User::role('Agent')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'callTypes' => CrmCase::CALL_TYPES,
            'callReasons' => CallReason::active()->get(['id', 'name']),
        ]);
    }

    public function liveData(Request $request): JsonResponse
    {
        $user = $request->user();
        $isClient = $user->primaryRoleName() === 'Client';
        $today = Carbon::now('Asia/Dhaka')->toDateString();
        $from = $request->input('from') ?: $today;
        $to = $request->input('to') ?: $today;
        $agentId = (! $isClient && $request->filled('agent_id')) ? (int) $request->input('agent_id') : null;

        $startUtc = Carbon::parse($from, 'Asia/Dhaka')->startOfDay()->utc();
        $endUtc = Carbon::parse($to, 'Asia/Dhaka')->endOfDay()->utc();
        $sla = CrmSetting::slaConfig();
        $slaCutoff = now()->subHours($sla['sla_hours']);

        $rangeCases = CrmCase::with(['category', 'callReason'])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->when($agentId, fn ($q) => $q->where('created_by', $agentId))
            ->get();

        $openCases = CrmCase::whereIn('status', CrmCase::OPEN_STATUSES)
            ->when($agentId, fn ($q) => $q->where('created_by', $agentId))
            ->get(['status', 'created_at']);

        $resolvedCount = CrmCase::where('status', CrmCase::STATUS_CLOSED)
            ->where('is_not_solved', true)
            ->whereBetween('closed_at', [$startUtc, $endUtc])
            ->when($agentId, fn ($q) => $q->where('created_by', $agentId))
            ->count();

        $feedbackCount = CrmCase::where('status', CrmCase::STATUS_SOLVED)
            ->whereNull('assigned_to')
            ->when($agentId, fn ($q) => $q->where('created_by', $agentId))
            ->count();

        $reviewCount = $isClient ? 0 : CrmCase::where('status', CrmCase::STATUS_REVIEW)
            ->when($agentId, fn ($q) => $q->where('created_by', $agentId))
            ->count();

        $bcOpenCount = BusCancelTicket::where('status', '!=', BusCancelTicket::STATUS_CLOSED)->count();

        $onlineAgents = [];
        if (! $isClient) {
            $onlineAgents = User::onlineAgents()
                ->when($agentId, fn ($q) => $q->where('id', $agentId))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(function (User $ag) {
                    $tasks = CrmCase::where('status', CrmCase::STATUS_ASSIGNED)->where('assigned_to', $ag->id)->count()
                        + BusCancelTicket::where('status', BusCancelTicket::STATUS_ONGOING)->where('assigned_to', $ag->id)->count();

                    return [
                        'id' => $ag->id,
                        'name' => $ag->name,
                        'tasks' => $tasks,
                    ];
                })->values();
        }

        $topN = fn ($collection) => $collection
            ->groupBy(fn (CrmCase $c) => $c->category?->name ?? 'Uncategorized')
            ->map->count()
            ->sortDesc()
            ->take(10)
            ->map(fn ($count, $name) => ['name' => $name, 'count' => $count])
            ->values();

        return response()->json([
            'is_client' => $isClient,
            'sla_hours' => $sla['sla_hours'],
            'kpis' => [
                'total_pending' => $openCases->count(),
                'total_resolved' => $resolvedCount,
                'total_not_solved' => $rangeCases->where('is_not_solved', true)->count(),
                'ongoing' => $openCases->where('status', CrmCase::STATUS_ONGOING)->count(),
                'within_hours' => $openCases->filter(fn ($c) => $c->created_at >= $slaCutoff)->count(),
                'over_hours' => $openCases->filter(fn ($c) => $c->created_at < $slaCutoff)->count(),
                'feedback_required' => $feedbackCount,
                'awaiting_review' => $reviewCount,
                'inbound' => $rangeCases->where('call_type', 'Inbound')->count(),
                'outbound' => $rangeCases->where('call_type', 'Outbound')->count(),
                'inbox' => $rangeCases->where('call_type', 'Query Management')->where('channel', 'Inbox')->count(),
                'comment' => $rangeCases->where('call_type', 'Query Management')->where('channel', 'Comment')->count(),
                'bc_open' => $bcOpenCount,
            ],
            'online_agents' => $onlineAgents,
            'lists' => [
                'top_categories' => $topN($rangeCases),
                'fcr_down' => $topN($rangeCases->where('fcr', 'No')),
                'top_complains' => $topN($rangeCases->filter(fn ($c) => $c->callReason?->name === 'Complain')),
                'top_qm_complains' => $topN($rangeCases->filter(fn ($c) => $c->call_type === 'Query Management' && $c->callReason?->name === 'Complain')),
            ],
            'three_months' => $this->threeMonthComparison($request),
        ]);
    }

    public function exportThreeMonths(Request $request): StreamedResponse
    {
        $cmp = $this->threeMonthComparison($request, true);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('3-Month Comparison');

        $headers = ['Category', $cmp['labels'][0], $cmp['labels'][1], $cmp['labels'][2], 'Change % (vs Same Days)'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);

        $r = 2;
        foreach ($cmp['rows'] as $row) {
            $sheet->fromArray([$row['category'], $row['m2'], $row['m1'], $row['m0'], $row['change_pct'].'%'], null, 'A'.$r);
            $r++;
        }

        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), 'three_month_comparison.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function threeMonthComparison(Request $request, bool $all = false): array
    {
        $nowDhaka = Carbon::now('Asia/Dhaka');
        $dayOfMonth = $nowDhaka->day;

        $m0Start = $nowDhaka->copy()->startOfMonth()->utc();
        $m0End = $nowDhaka->copy()->endOfDay()->utc();
        $m1Start = $nowDhaka->copy()->subMonthNoOverflow()->startOfMonth()->utc();
        $m1End = $nowDhaka->copy()->subMonthNoOverflow()->endOfMonth()->utc();
        $m1SameDayEnd = $nowDhaka->copy()->subMonthNoOverflow()->startOfMonth()->addDays($dayOfMonth - 1)->endOfDay()->utc();
        $m2Start = $nowDhaka->copy()->subMonthsNoOverflow(2)->startOfMonth()->utc();
        $m2End = $nowDhaka->copy()->subMonthsNoOverflow(2)->endOfMonth()->utc();

        $ct = $request->input('cmp_call_type');
        $reasonId = $request->input('cmp_reason_id');
        $q = trim((string) $request->input('cmp_q', ''));

        $categories = CallCategory::query()
            ->when($ct, fn ($qry) => $qry->where('call_type', $ct))
            ->when($reasonId, fn ($qry) => $qry->where('call_reason_id', $reasonId))
            ->when($q !== '', fn ($qry) => $qry->where('name', 'like', "%{$q}%"))
            ->get(['id', 'name']);

        $cases = CrmCase::whereBetween('created_at', [$m2Start, $m0End])
            ->whereIn('category_id', $categories->pluck('id'))
            ->get(['category_id', 'created_at']);

        $catNames = $categories->pluck('name', 'id');
        $grouped = [];

        foreach ($cases as $c) {
            $name = $catNames[$c->category_id] ?? 'Other';
            $grouped[$name] ??= ['category' => $name, 'm2' => 0, 'm1' => 0, 'm1_same' => 0, 'm0' => 0];
            $dt = $c->created_at;
            if ($dt >= $m2Start && $dt <= $m2End) {
                $grouped[$name]['m2']++;
            } elseif ($dt >= $m1Start && $dt <= $m1End) {
                $grouped[$name]['m1']++;
                if ($dt <= $m1SameDayEnd) {
                    $grouped[$name]['m1_same']++;
                }
            } elseif ($dt >= $m0Start && $dt <= $m0End) {
                $grouped[$name]['m0']++;
            }
        }

        $rows = collect($grouped)->map(function ($r) {
            $base = $r['m1_same'];
            $pct = $base > 0 ? round((($r['m0'] - $base) / $base) * 100, 1) : ($r['m0'] > 0 ? 100.0 : 0.0);
            $r['change_pct'] = $pct;

            return $r;
        })->sortByDesc(fn ($r) => $r['m0'] + $r['m1'] + $r['m2'])->values();

        if (! $all && ! $request->boolean('show_all')) {
            $rows = $rows->take(10);
        }

        return [
            'labels' => [
                $nowDhaka->copy()->subMonthsNoOverflow(2)->format('M Y'),
                $nowDhaka->copy()->subMonthNoOverflow()->format('M Y'),
                $nowDhaka->format('M Y').' (to '.$dayOfMonth.')',
            ],
            'rows' => $rows->values(),
        ];
    }
}
