<?php

namespace Database\Seeders;

use App\Models\BusCancelLog;
use App\Models\BusCancelTicket;
use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\DailyCallReport;
use App\Models\FcrDownReason;
use App\Models\Notice;
use App\Models\ServiceType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (CrmCase::exists()) {
            return;
        }

        $agent1 = User::where('username', 'agent1')->firstOrFail();
        $agent2 = User::where('username', 'agent2')->firstOrFail();
        $backend = User::where('username', 'be1')->firstOrFail();
        $tl = User::where('username', 'tl1')->firstOrFail();

        $agent1->update(['is_online' => true, 'last_seen_at' => now()]);

        $services = ServiceType::all()->keyBy('name');
        $reasons = CallReason::all()->keyBy('name');
        $categories = CallCategory::all();
        $fcrDown = FcrDownReason::first();

        $now = Carbon::now('Asia/Dhaka');

        // 1. Sample Pending, Feedback, Assigned, Review, and Closed Cases
        $samples = [
            [
                'msisdn' => '01711000001', 'name' => 'Mina Begum', 'ticket_id' => 'BT-10482',
                'svc' => 'Refund Issue', 'ct' => 'Inbound', 'rs' => 'Complain', 'cat' => 'Refund delay',
                'status' => CrmCase::STATUS_NOT_SOLVED, 'mins_ago' => 8, 'urgent' => false,
                'remark' => 'Refund not received after 7 working days',
            ],
            [
                'msisdn' => '01711000002', 'name' => 'Rafiqul Islam', 'ticket_id' => 'BT-10477',
                'svc' => 'Bus Cancel Issue', 'ct' => 'Inbound', 'rs' => 'Complain', 'cat' => 'Bus not arrived',
                'status' => CrmCase::STATUS_ONGOING, 'mins_ago' => 22, 'urgent' => false,
                'remark' => 'Bus cancelled without prior SMS notice; checking with operator',
            ],
            [
                'msisdn' => '01711000003', 'name' => 'Salma Khatun', 'ticket_id' => 'BT-10459',
                'svc' => 'Ticket Cancel Issue', 'ct' => 'Outbound', 'rs' => 'Request', 'cat' => 'Ticket cancel request',
                'status' => CrmCase::STATUS_NOT_SOLVED, 'mins_ago' => 45, 'urgent' => true,
                'remark' => 'Urgent departure in 2 hours — customer wants seat cancellation',
            ],
            [
                'msisdn' => '01711000004', 'name' => 'Jamal Hossain', 'ticket_id' => 'BT-10311',
                'svc' => 'Others', 'ct' => 'Query Management', 'chan' => 'Inbox', 'rs' => 'Query', 'cat' => 'Seat plan query',
                'status' => CrmCase::STATUS_SOLVED, 'mins_ago' => 70, 'urgent' => false,
                'remark' => 'Confirmed AC sleeper seat layout and boarding point',
            ],
            [
                'msisdn' => '01711000005', 'name' => 'Nusrat Jahan', 'ticket_id' => 'BT-10290',
                'svc' => 'Refund Issue', 'ct' => 'Inbound', 'rs' => 'Complain', 'cat' => 'Refund delay',
                'status' => CrmCase::STATUS_ASSIGNED, 'mins_ago' => 95, 'urgent' => false,
                'remark' => 'Backend processed bKash refund; awaiting callback confirmation',
            ],
            [
                'msisdn' => '01711000006', 'name' => 'Tariq Hasan', 'ticket_id' => 'BT-10210',
                'svc' => 'Ticket Cancel Issue', 'ct' => 'Inbound', 'rs' => 'Complain', 'cat' => 'Wrong seat',
                'status' => CrmCase::STATUS_REVIEW, 'mins_ago' => 130, 'urgent' => false,
                'remark' => 'Seat corrected with operator; customer satisfied',
            ],
        ];

        foreach ($samples as $idx => $s) {
            $cat = $categories->firstWhere('name', $s['cat']) ?? $categories->first();
            $createdAt = $now->copy()->subMinutes($s['mins_ago'])->utc();
            $customer = Customer::firstOrCreate(['msisdn' => $s['msisdn']], ['name' => $s['name'], 'account_msisdn' => $s['msisdn'], 'gender' => 'Male']);

            $case = CrmCase::create([
                'case_number' => $now->format('Ymd').$cat->prefix.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'ticket_id' => $s['ticket_id'],
                'customer_id' => $customer->id,
                'msisdn' => $s['msisdn'],
                'account_msisdn' => $s['msisdn'],
                'customer_name' => $s['name'],
                'service_type_id' => $services[$s['svc']]->id,
                'call_type' => $s['ct'],
                'channel' => $s['chan'] ?? null,
                'call_reason_id' => $reasons[$s['rs']]->id,
                'category_id' => $cat->id,
                'fcr' => $s['status'] === CrmCase::STATUS_SOLVED ? 'Yes' : 'No',
                'fcr_down_reason_id' => $s['status'] === CrmCase::STATUS_SOLVED ? null : $fcrDown?->id,
                'gender' => $idx % 2 === 0 ? 'Female' : 'Male',
                'mood' => $s['urgent'] ? 'Angry' : ($s['status'] === CrmCase::STATUS_SOLVED ? 'Happy' : 'Annoyed'),
                'operator_name' => ['Hanif Enterprise', 'Shyamoli Paribahan', 'Green Line', 'Euro Coach'][$idx % 4],
                'status' => $s['status'],
                'is_not_solved' => $s['status'] !== CrmCase::STATUS_SOLVED,
                'created_by' => $idx % 2 === 0 ? $agent1->id : $agent2->id,
                'assigned_to' => $s['status'] === CrmCase::STATUS_ASSIGNED ? $agent1->id : null,
                'solved_by' => in_array($s['status'], [CrmCase::STATUS_SOLVED, CrmCase::STATUS_ASSIGNED, CrmCase::STATUS_REVIEW], true) ? $backend->id : null,
                'dept_remark' => in_array($s['status'], [CrmCase::STATUS_SOLVED, CrmCase::STATUS_ASSIGNED], true) ? 'Resolved by backend team' : null,
                'review_at' => $s['status'] === CrmCase::STATUS_REVIEW ? $createdAt : null,
                'review_by' => $s['status'] === CrmCase::STATUS_REVIEW ? $agent1->id : null,
                'review_note' => $s['status'] === CrmCase::STATUS_REVIEW ? $s['remark'] : null,
                'review_from' => $s['status'] === CrmCase::STATUS_REVIEW ? 'Marked Solved by agent' : null,
                'is_urgent' => $s['urgent'],
                'urgent_by' => $s['urgent'] ? $agent1->id : null,
                'urgent_at' => $s['urgent'] ? $createdAt : null,
                'urgent_reason' => $s['urgent'] ? $s['remark'] : null,
                'hop_started_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            CaseLog::create([
                'case_id' => $case->id,
                'user_id' => $case->created_by,
                'user_name' => $case->created_by === $agent1->id ? $agent1->name : $agent2->name,
                'user_role' => 'Agent',
                'action' => 'Created',
                'entry_type' => 'New Entry',
                'new_value' => ['status' => $case->status],
                'remark' => $s['remark'],
                'created_at' => $createdAt,
            ]);
        }

        // Historical 3-month cases for Live Dashboard 3-month comparison chart
        foreach ([0, 1, 2] as $monthsAgo) {
            for ($i = 0; $i < 6; $i++) {
                $cat = $categories[$i % $categories->count()];
                $dt = $now->copy()->subMonthsNoOverflow($monthsAgo)->startOfMonth()->addDays($i)->utc();
                $case = CrmCase::create([
                    'case_number' => $dt->format('Ymd').$cat->prefix.str_pad((string) (50 + $monthsAgo * 10 + $i), 4, '0', STR_PAD_LEFT),
                    'ticket_id' => 'BT-H'.$monthsAgo.$i,
                    'msisdn' => '01811000'.$monthsAgo.$i,
                    'service_type_id' => $services->first()->id,
                    'call_type' => $cat->call_type,
                    'channel' => $cat->call_type === 'Query Management' ? 'Comment' : null,
                    'call_reason_id' => $cat->call_reason_id,
                    'category_id' => $cat->id,
                    'fcr' => 'Yes',
                    'gender' => 'Male',
                    'mood' => 'Happy',
                    'status' => CrmCase::STATUS_CLOSED,
                    'is_not_solved' => true,
                    'created_by' => $agent1->id,
                    'solved_by' => $backend->id,
                    'closed_by' => $tl->id,
                    'closed_at' => $dt,
                    'hop_started_at' => $dt,
                    'created_at' => $dt,
                    'updated_at' => $dt,
                ]);
                CaseLog::create([
                    'case_id' => $case->id,
                    'user_id' => $agent1->id,
                    'user_name' => $agent1->name,
                    'user_role' => 'Agent',
                    'action' => 'Created',
                    'entry_type' => 'New Entry',
                    'remark' => 'Historical case',
                    'created_at' => $dt,
                ]);
            }
        }

        // 2. Sample Bus Cancel Tickets
        $bc1 = BusCancelTicket::create([
            'ticket_id' => 'BT-BC-701',
            'instruction' => 'Dhaka–Chattogram 10:00 PM trip cancelled; offer next coach or full refund.',
            'status' => BusCancelTicket::STATUS_NEW,
            'posted_by' => $backend->id,
            'is_urgent' => true,
            'urgent_by' => $backend->id,
            'urgent_at' => now(),
            'urgent_reason' => 'Departure tonight',
        ]);
        BusCancelLog::create([
            'bus_cancel_ticket_id' => $bc1->id,
            'user_id' => $backend->id,
            'user_name' => $backend->name,
            'user_role' => 'Backend',
            'action' => 'Posted',
            'remark' => $bc1->instruction,
        ]);

        // 3. Sample Notice & Campaign
        Notice::create([
            'type' => 'Campaign',
            'title' => 'Winter Promo 10% Discount',
            'details' => "Use code WINTER10 on Green Line & Hanif AC coaches.\nValid for online bookings above BDT 800.",
            'start_date' => $now->copy()->subDay()->toDateString(),
            'end_date' => $now->copy()->addDays(14)->toDateString(),
            'created_by' => $tl->id,
        ]);

        // 4. Sample Daily Call Center Report (last 7 days)
        for ($d = 6; $d >= 0; $d--) {
            $date = $now->copy()->subDays($d)->toDateString();
            $offered = 360 + ($d * 15);
            $answered = (int) round($offered * 0.91);
            $abn = $offered - $answered;
            $attempted = 130 + ($d * 5);
            $connected = (int) round($attempted * 0.84);

            DailyCallReport::updateOrCreate(
                ['report_date' => $date],
                [
                    'ivr_hit' => $offered + 45,
                    'call_offered' => $offered,
                    'call_answered' => $answered,
                    'abn' => $abn,
                    'abn_pct' => $abn / $offered,
                    'acr_pct' => $answered / $offered,
                    'service_level_pct' => 0.88,
                    'sales_query' => 42 + $d,
                    'sales_query_pct' => (42 + $d) / $answered,
                    'ib_aht_sec' => 185,
                    'ib_waiting_sec' => 16,
                    'fcr_pct_1' => 0.85,
                    'fcr_pct_2' => 0.87,
                    'qa_score' => 0.93,
                    'customer_count' => $answered - 20,
                    'attempted_call' => $attempted,
                    'connect_call' => $connected,
                    'connect_pct' => $connected / $attempted,
                    'ob_aht_sec' => 155,
                    'uploaded_by' => $tl->id,
                ]
            );
        }
    }
}
