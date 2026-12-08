<?php

use App\Models\BusCancelTicket;
use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CrmCase;
use App\Models\FcrDownReason;
use App\Models\Notice;
use App\Models\ServiceType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
});

test('feedback call assignment requires online agent and flows through assign call and review', function () {
    $agent = User::where('username', 'agent1')->first();
    $tl = User::where('username', 'tl1')->first();
    $backend = User::where('username', 'be1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    $case = CrmCase::create([
        'case_number' => '20261209RD0010',
        'msisdn' => '01711000010',
        'service_type_id' => $service->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'No',
        'gender' => 'Male',
        'mood' => 'Annoyed',
        'status' => CrmCase::STATUS_SOLVED,
        'created_by' => $agent->id,
        'solved_by' => $backend->id,
        'dept_remark' => 'Refund processed',
    ]);

    // Backend sees masked view
    $this->actingAs($backend)
        ->getJson(route('crm.feedback.list'))
        ->assertOk()
        ->assertJsonPath('masked', true)
        ->assertJsonPath('data.0.complaint_by', null);

    // Offline agent cannot be assigned
    $this->actingAs($tl)
        ->postJson(route('crm.feedback.assign'), [
            'case_ids' => [$case->id],
            'agent_id' => $agent->id,
        ])
        ->assertStatus(422);

    // Online agent can be assigned
    $agent->update(['is_online' => true]);
    $this->actingAs($tl)
        ->postJson(route('crm.feedback.assign'), [
            'case_ids' => [$case->id],
            'agent_id' => $agent->id,
        ])
        ->assertOk();

    expect($case->fresh()->status)->toBe(CrmCase::STATUS_ASSIGNED);

    // Agent completes feedback call -> goes to Review
    $this->actingAs($agent)
        ->postJson(route('crm.cases.act', $case), [
            'action' => 'mark_solved',
            'remark' => 'Customer confirmed refund received',
            'version' => $case->fresh()->version,
        ])
        ->assertOk();

    expect($case->fresh()->status)->toBe(CrmCase::STATUS_REVIEW);

    // TL closes in Review
    $this->actingAs($tl)
        ->postJson(route('crm.review.case', $case), [
            'action' => 'close',
            'remark' => 'Verified',
            'version' => $case->fresh()->version,
        ])
        ->assertOk();

    expect($case->fresh()->status)->toBe(CrmCase::STATUS_CLOSED);
});

test('bus cancel workflow links to pending call and auto-closes when pending call closes', function () {
    $agent = User::where('username', 'agent1')->first();
    $backend = User::where('username', 'be1')->first();
    $tl = User::where('username', 'tl1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    $this->actingAs($backend)
        ->postJson(route('crm.buscancel.store'), [
            'ticket_ids' => "BT-501\nBT-502",
            'instruction' => 'Bus cancelled due to weather',
        ])
        ->assertStatus(201);

    $ticket = BusCancelTicket::where('ticket_id', 'BT-501')->first();
    expect($ticket)->not->toBeNull();

    // Agent starts ticket
    $this->actingAs($agent)
        ->postJson(route('crm.buscancel.start', $ticket))
        ->assertOk();

    expect($ticket->fresh()->status)->toBe(BusCancelTicket::STATUS_ONGOING);
    expect($ticket->fresh()->crm_ticket_id)->not->toBeNull();

    // Agent sends to Backend with entry details
    $this->actingAs($agent)
        ->postJson(route('crm.buscancel.act', $ticket), [
            'action' => 'send_to_backend',
            'remark' => 'Customer wants alternative bus',
            'version' => $ticket->fresh()->version,
            'msisdn' => '01711000055',
            'service_type_id' => $service->id,
            'call_type' => 'Inbound',
            'call_reason_id' => $reason->id,
            'category_id' => $category->id,
            'fcr' => 'No',
            'fcr_down_reason_id' => FcrDownReason::first()->id,
            'gender' => 'Male',
            'mood' => 'Angry',
        ])
        ->assertOk();

    $ticket->refresh();
    expect($ticket->status)->toBe(BusCancelTicket::STATUS_WITH_BACKEND);
    $linkedCase = CrmCase::find($ticket->linked_case_id);
    expect($linkedCase)->not->toBeNull();

    // Backend closes linked case without feedback -> auto-closes Bus Cancel ticket
    $this->actingAs($backend)
        ->postJson(route('crm.cases.act', $linkedCase), [
            'action' => 'solved_no_feedback',
            'remark' => 'Alternative bus arranged',
            'version' => $linkedCase->version,
        ])
        ->assertOk();

    expect($ticket->fresh()->status)->toBe(BusCancelTicket::STATUS_CLOSED);
});

test('notices can be published by tl and acknowledged by agent', function () {
    $agent = User::where('username', 'agent1')->first();
    $tl = User::where('username', 'tl1')->first();

    $this->actingAs($tl)
        ->postJson(route('crm.notice.store'), [
            'type' => 'Campaign',
            'title' => 'Eid Promo',
            'details' => '10% discount on selected routes',
            'start_date' => now('Asia/Dhaka')->toDateString(),
            'end_date' => now('Asia/Dhaka')->addDays(5)->toDateString(),
        ])
        ->assertStatus(201);

    $notice = Notice::first();

    $this->actingAs($agent)
        ->postJson(route('crm.notice.ack', $notice))
        ->assertOk();

    $this->actingAs($tl)
        ->getJson(route('crm.notice.list'))
        ->assertOk()
        ->assertJsonPath('data.0.acked_count', 1);

    foreach ([
        'crm.feedback',
        'crm.assign',
        'crm.review',
        'crm.buscancel',
        'crm.bcassigned',
        'crm.bcreport',
        'crm.notice',
    ] as $routeName) {
        $this->actingAs($tl)->get(route($routeName))->assertOk();
    }
});
