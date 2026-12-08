<?php

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\FcrDownReason;
use App\Models\ServiceType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
});

test('user can login with username and inactive user is blocked', function () {
    $agent = User::where('username', 'agent1')->first();

    $this->post('/login', [
        'email' => 'agent1',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($agent);

    $this->post('/logout');
    $agent->update(['is_active' => false]);

    $this->post('/login', [
        'email' => 'agent1',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('agent can toggle online status and non-agent cannot', function () {
    $agent = User::where('username', 'agent1')->first();
    $tl = User::where('username', 'tl1')->first();

    $this->actingAs($agent)
        ->postJson(route('crm.presence.toggle'))
        ->assertOk()
        ->assertJson(['is_online' => true]);

    expect($agent->fresh()->is_online)->toBeTrue();

    $this->actingAs($tl)
        ->postJson(route('crm.presence.toggle'))
        ->assertStatus(403);
});

test('rbac blocks agent from admin setup and allows admin', function () {
    $agent = User::where('username', 'agent1')->first();
    $admin = User::where('username', 'admin1')->first();

    $this->actingAs($agent)
        ->get(route('crm.admin.users'))
        ->assertRedirect(route('crm.entry'));

    $this->actingAs($admin)
        ->get(route('crm.admin.users'))
        ->assertOk();

    foreach ([
        'crm.entry',
        'crm.admin.groups',
        'crm.admin.service-types',
        'crm.admin.categories',
        'crm.admin.reasons',
        'crm.admin.fcr-reasons',
        'crm.admin.sla-settings',
    ] as $routeName) {
        $this->actingAs($admin)->get(route($routeName))->assertOk();
    }
});

test('call entry validates query management channel, fcr down reason, and generates ticket number', function () {
    $agent = User::where('username', 'agent1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Query')->first();
    $category = CallCategory::where('call_type', 'Query Management')
        ->where('call_reason_id', $reason->id)
        ->first();
    $fcrReason = FcrDownReason::first();

    // Missing channel for Query Management
    $this->actingAs($agent)
        ->postJson(route('crm.entry.store'), [
            'msisdn' => '01711000099',
            'service_type_id' => $service->id,
            'call_type' => 'Query Management',
            'call_reason_id' => $reason->id,
            'category_id' => $category->id,
            'fcr' => 'No',
            'fcr_down_reason_id' => $fcrReason->id,
            'gender' => 'Male',
            'mood' => 'Happy',
            'status' => 'Solved',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('channel');

    // Valid submission
    $res = $this->actingAs($agent)
        ->postJson(route('crm.entry.store'), [
            'msisdn' => '01711000099',
            'customer_name' => 'Test Customer',
            'service_type_id' => $service->id,
            'call_type' => 'Query Management',
            'channel' => 'Inbox',
            'call_reason_id' => $reason->id,
            'category_id' => $category->id,
            'fcr' => 'No',
            'fcr_down_reason_id' => $fcrReason->id,
            'gender' => 'Male',
            'mood' => 'Annoyed',
            'status' => 'Not Solved',
            'remark' => 'Customer needs schedule confirmation',
        ])
        ->assertStatus(201);

    $caseNumber = $res->json('case_number');
    expect($caseNumber)->toStartWith(now('Asia/Dhaka')->format('Ymd').$category->prefix);

    // Lookup returns the created case
    $this->actingAs($agent)
        ->getJson(route('crm.entry.lookup', ['msisdn' => '01711000099']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('prefill.customer_name', 'Test Customer');
});

test('case actions enforce concurrency lock and immutable audit trail', function () {
    $agent = User::where('username', 'agent1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')
        ->where('call_reason_id', $reason->id)
        ->first();

    $case = CrmCase::create([
        'case_number' => CrmCase::generateCaseNumber($category),
        'msisdn' => '01811000011',
        'customer_name' => 'Amina Begum',
        'service_type_id' => $service->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'Yes',
        'gender' => 'Female',
        'mood' => 'Neutral',
        'status' => CrmCase::STATUS_SOLVED,
        'created_by' => $agent->id,
        'solved_by' => $agent->id,
        'version' => 1,
    ]);

    // Stale version rejected with 409
    $this->actingAs($agent)
        ->postJson(route('crm.cases.act', $case), [
            'action' => 'reopen',
            'remark' => 'Issue recurred',
            'version' => 99,
        ])
        ->assertStatus(409);

    // Valid reopen
    $this->actingAs($agent)
        ->postJson(route('crm.cases.act', $case), [
            'action' => 'reopen',
            'remark' => 'Issue recurred',
            'version' => 1,
        ])
        ->assertOk();

    expect($case->fresh()->status)->toBe(CrmCase::STATUS_NOT_SOLVED);
    expect($case->fresh()->version)->toBe(2);

    $log = CaseLog::where('case_id', $case->id)->first();
    expect($log->entry_type)->toBe('Reopened');
    expect(fn () => $log->update(['remark' => 'tampered']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});
