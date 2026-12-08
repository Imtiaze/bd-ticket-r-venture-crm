<?php

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CrmCase;
use App\Models\ServiceType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
});

test('backend and tl can view pending calls and filter by service type and status', function () {
    $agent = User::where('username', 'agent1')->first();
    $backend = User::where('username', 'be1')->first();
    $services = ServiceType::take(2)->get();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    CrmCase::create([
        'case_number' => '20261209RD0001',
        'ticket_id' => 'BT-9001',
        'msisdn' => '01711000001',
        'service_type_id' => $services[0]->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'No',
        'gender' => 'Male',
        'mood' => 'Annoyed',
        'status' => CrmCase::STATUS_NOT_SOLVED,
        'is_not_solved' => true,
        'created_by' => $agent->id,
    ]);

    CrmCase::create([
        'case_number' => '20261209RD0002',
        'ticket_id' => 'BT-9002',
        'msisdn' => '01711000002',
        'service_type_id' => $services[1]->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'No',
        'gender' => 'Female',
        'mood' => 'Angry',
        'status' => CrmCase::STATUS_ONGOING,
        'is_not_solved' => true,
        'created_by' => $agent->id,
    ]);

    $this->actingAs($backend)->get(route('crm.pending'))->assertOk();

    $this->actingAs($backend)
        ->getJson(route('crm.pending.list', ['service_type_ids' => [$services[0]->id]]))
        ->assertOk()
        ->assertJsonPath('counters.total_pending', 2)
        ->assertJsonPath('meta.total', 1);

    $this->actingAs($backend)
        ->getJson(route('crm.pending.list', ['status' => 'Ongoing']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

test('backend can mark ongoing, solved, or solved without feedback and ack urgent', function () {
    $agent = User::where('username', 'agent1')->first();
    $backend = User::where('username', 'be1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    $case = CrmCase::create([
        'case_number' => '20261209RD0003',
        'msisdn' => '01711000003',
        'service_type_id' => $service->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'No',
        'gender' => 'Male',
        'mood' => 'Neutral',
        'status' => CrmCase::STATUS_NOT_SOLVED,
        'is_not_solved' => true,
        'is_urgent' => true,
        'created_by' => $agent->id,
        'version' => 1,
    ]);

    $this->actingAs($backend)
        ->postJson(route('crm.cases.ack-urgent', $case))
        ->assertOk();

    expect($case->fresh()->urgent_acks)->toContain($backend->id);

    $this->actingAs($backend)
        ->postJson(route('crm.cases.act', $case), [
            'action' => 'ongoing',
            'remark' => 'Checking with bus operator',
            'version' => 1,
        ])
        ->assertOk();

    expect($case->fresh()->status)->toBe(CrmCase::STATUS_ONGOING);

    $this->actingAs($backend)
        ->postJson(route('crm.cases.act', $case), [
            'action' => 'solved_no_feedback',
            'remark' => 'Refund confirmed directly',
            'version' => 2,
        ])
        ->assertOk();

    expect($case->fresh()->status)->toBe(CrmCase::STATUS_CLOSED);
});

test('tl can view and export call entry report while agent is blocked', function () {
    $agent = User::where('username', 'agent1')->first();
    $tl = User::where('username', 'tl1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    $this->actingAs($agent)
        ->postJson(route('crm.entry.store'), [
            'msisdn' => '01711000088',
            'service_type_id' => $service->id,
            'call_type' => 'Inbound',
            'call_reason_id' => $reason->id,
            'category_id' => $category->id,
            'fcr' => 'Yes',
            'gender' => 'Male',
            'mood' => 'Happy',
            'status' => 'Solved',
        ])
        ->assertStatus(201);

    $this->actingAs($agent)
        ->getJson(route('crm.report.data'))
        ->assertStatus(403);

    $this->actingAs($tl)->get(route('crm.report'))->assertOk();

    $this->actingAs($tl)
        ->getJson(route('crm.report.data'))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.entry_type', 'New Entry');

    $this->actingAs($tl)
        ->get(route('crm.report.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
