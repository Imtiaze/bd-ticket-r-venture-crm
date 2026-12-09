<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyCallReport extends Model
{
    protected $fillable = [
        'report_date',
        'ivr_hit',
        'call_offered',
        'call_answered',
        'abn',
        'abn_pct',
        'acr_pct',
        'service_level_pct',
        'sales_query',
        'sales_query_pct',
        'ib_aht_sec',
        'ib_waiting_sec',
        'fcr_pct_1',
        'fcr_pct_2',
        'qa_score',
        'customer_count',
        'attempted_call',
        'connect_call',
        'connect_pct',
        'ob_aht_sec',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
        ];
    }
}
