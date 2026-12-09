<?php

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CrmCase;
use App\Models\DailyCallReport;
use App\Models\ServiceType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, MasterDataSeeder::class]);
});

test('agent dashboard and live dashboard return scoped data and render views', function () {
    $agent = User::where('username', 'agent1')->first();
    $tl = User::where('username', 'tl1')->first();
    $client = User::where('username', 'client1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    CrmCase::create([
        'case_number' => '20261209RD0099',
        'ticket_id' => 'BT-999',
        'msisdn' => '01711000099',
        'service_type_id' => $service->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'No',
        'gender' => 'Male',
        'mood' => 'Happy',
        'status' => CrmCase::STATUS_NOT_SOLVED,
        'is_not_solved' => true,
        'created_by' => $agent->id,
    ]);

    $this->actingAs($agent)->get(route('crm.adash'))->assertOk();
    $this->actingAs($agent)
        ->getJson(route('crm.adash.data'))
        ->assertOk()
        ->assertJsonPath('kpis.total_call', 1)
        ->assertJsonPath('kpis.inbound', 1);

    $this->actingAs($tl)->get(route('crm.live'))->assertOk();
    $this->actingAs($tl)
        ->getJson(route('crm.live.data'))
        ->assertOk()
        ->assertJsonPath('is_client', false)
        ->assertJsonPath('kpis.total_pending', 1);

    $this->actingAs($client)
        ->getJson(route('crm.live.data'))
        ->assertOk()
        ->assertJsonPath('is_client', true)
        ->assertJsonPath('online_agents', []);
});

test('daily call center report supports csv upload, mtd recalculation, sample and export', function () {
    $tl = User::where('username', 'tl1')->first();
    $client = User::where('username', 'client1')->first();

    $csv = implode("\n", [
        'Date,IVR Hit,Call Offered,Call Answered,ABN,ABN%,ACR%,Service Level %,Sales Query,Sales Query %,IB_AHT,IB Waiting Time,FCR % (1),FCR % (2),QA Score,No. of Customer,Attempted Call,Connect Call,Connect%,OB_AHT',
        now('Asia/Dhaka')->format('Y-m-d').',400,350,315,35,10,90,85,40,12.7,00:03:00,00:00:15,85,86,92,300,100,80,80,00:02:30',
        'MTD,999,999,999,0,0,0,0,0,0,00:00:00,00:00:00,0,0,0,0,0,0,0,00:00:00',
    ]);

    $file = UploadedFile::fake()->createWithContent('dcr.csv', $csv);

    // Client cannot upload
    $this->actingAs($client)
        ->postJson(route('crm.dcr.upload'), ['file' => $file])
        ->assertStatus(403);

    $this->actingAs($tl)
        ->postJson(route('crm.dcr.upload'), ['file' => $file])
        ->assertOk();

    // MTD row ignored; 1 daily row stored
    expect(DailyCallReport::count())->toBe(1);

    $this->actingAs($tl)->get(route('crm.dcr'))->assertOk();
    $this->actingAs($tl)->get(route('crm.dcr.sample'))->assertOk();
    $this->actingAs($client)->get(route('crm.dcr.export'))->assertOk();
});

test('case track view searches min 3 chars and exports excel', function () {
    $agent = User::where('username', 'agent1')->first();
    $tl = User::where('username', 'tl1')->first();
    $service = ServiceType::first();
    $reason = CallReason::where('name', 'Complain')->first();
    $category = CallCategory::where('call_type', 'Inbound')->where('call_reason_id', $reason->id)->first();

    $case = CrmCase::create([
        'case_number' => '20261209RD0123',
        'ticket_id' => 'BT-7777',
        'msisdn' => '01711007777',
        'service_type_id' => $service->id,
        'call_type' => 'Inbound',
        'call_reason_id' => $reason->id,
        'category_id' => $category->id,
        'fcr' => 'Yes',
        'gender' => 'Male',
        'mood' => 'Happy',
        'status' => CrmCase::STATUS_SOLVED,
        'created_by' => $agent->id,
    ]);

    $this->actingAs($tl)->get(route('crm.ctrack'))->assertOk();

    $this->actingAs($tl)
        ->getJson(route('crm.ctrack.search', ['q' => 'BT']))
        ->assertStatus(422);

    $this->actingAs($tl)
        ->getJson(route('crm.ctrack.search', ['q' => 'BT-7777']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($tl)
        ->get(route('crm.ctrack.excel', ['type' => 'case', 'id' => $case->id]))
        ->assertOk();
});
