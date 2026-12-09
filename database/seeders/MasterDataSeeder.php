<?php

namespace Database\Seeders;

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CrmSetting;
use App\Models\FcrDownReason;
use App\Models\ServiceType;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $serviceTypes = ['Bus Cancel Issue', 'Ticket Cancel Issue', 'Refund Issue', 'Others'];
        foreach ($serviceTypes as $i => $name) {
            ServiceType::firstOrCreate(['name' => $name], ['is_active' => true, 'sort_order' => $i + 1]);
        }

        $reasons = ['Query', 'Request', 'Complain'];
        $reasonIds = [];
        foreach ($reasons as $i => $name) {
            $r = CallReason::firstOrCreate(['name' => $name], ['is_active' => true, 'sort_order' => $i + 1]);
            $reasonIds[$name] = $r->id;
        }

        $categories = [
            // Inbound
            ['Refund delay', 'Inbound', 'Complain', 'RD'],
            ['Bus not arrived', 'Inbound', 'Complain', 'BN'],
            ['Wrong seat', 'Inbound', 'Complain', 'WS'],
            ['Driver / Staff behaviour', 'Inbound', 'Complain', 'DB'],
            ['Payment failed', 'Inbound', 'Query', 'PF'],
            ['Bus schedule & fare query', 'Inbound', 'Query', 'BS'],
            ['Boarding point query', 'Inbound', 'Query', 'BP'],
            ['Ticket cancel request', 'Inbound', 'Request', 'TC'],
            ['Reschedule / Date change', 'Inbound', 'Request', 'RC'],
            // Outbound
            ['Ticket cancel request', 'Outbound', 'Request', 'TC'],
            ['Refund confirmation', 'Outbound', 'Request', 'RF'],
            ['Bus cancel notification', 'Outbound', 'Query', 'BC'],
            ['Schedule change info', 'Outbound', 'Query', 'SC'],
            ['Customer feedback complaint', 'Outbound', 'Complain', 'FC'],
            // Query Management
            ['Seat plan query', 'Query Management', 'Query', 'SP'],
            ['Bus schedule query', 'Query Management', 'Query', 'BS'],
            ['Ticket cancel request', 'Query Management', 'Request', 'TC'],
            ['Refund status request', 'Query Management', 'Request', 'RS'],
            ['Promo code issue', 'Query Management', 'Complain', 'PC'],
            ['Payment / booking issue', 'Query Management', 'Complain', 'PB'],
        ];

        foreach ($categories as [$name, $callType, $reasonName, $prefix]) {
            CallCategory::firstOrCreate(
                [
                    'call_type' => $callType,
                    'call_reason_id' => $reasonIds[$reasonName],
                    'name' => $name,
                ],
                ['prefix' => $prefix, 'is_active' => true]
            );
        }

        $fcrDownReasons = [
            'Requires Backend Verification',
            'Operator Confirmation Pending',
            'Payment Gateway Delay',
            'Customer Callback Needed',
            'Technical / System Issue',
        ];
        foreach ($fcrDownReasons as $i => $name) {
            FcrDownReason::firstOrCreate(['name' => $name], ['is_active' => true, 'sort_order' => $i + 1]);
        }

        CrmSetting::setValue('yellow_minutes', CrmSetting::getValue('yellow_minutes', 15));
        CrmSetting::setValue('red_minutes', CrmSetting::getValue('red_minutes', 30));
        CrmSetting::setValue('sla_hours', CrmSetting::getValue('sla_hours', 24));
    }
}
