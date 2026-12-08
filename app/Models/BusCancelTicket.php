<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BusCancelTicket extends Model
{
    public const STATUS_NEW = 'New';
    public const STATUS_ONGOING = 'Ongoing';
    public const STATUS_WITH_BACKEND = 'With Backend';
    public const STATUS_RESOLVED = 'Resolved';
    public const STATUS_CLOSED = 'Closed';

    protected $fillable = [
        'crm_ticket_id',
        'ticket_id',
        'instruction',
        'status',
        'posted_by',
        'assigned_to',
        'started_at',
        'resolved_by',
        'resolved_at',
        'closed_by',
        'closed_at',
        'linked_case_id',
        'msisdn',
        'account_msisdn',
        'customer_name',
        'service_type_id',
        'call_type',
        'channel',
        'call_reason_id',
        'category_id',
        'fcr',
        'fcr_down_reason_id',
        'gender',
        'mood',
        'operator_name',
        'is_urgent',
        'urgent_by',
        'urgent_at',
        'urgent_reason',
        'urgent_acks',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'urgent_acks' => 'array',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'urgent_at' => 'datetime',
        ];
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function linkedCase(): BelongsTo
    {
        return $this->belongsTo(CrmCase::class, 'linked_case_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function callReason(): BelongsTo
    {
        return $this->belongsTo(CallReason::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CallCategory::class, 'category_id');
    }

    public function fcrDownReason(): BelongsTo
    {
        return $this->belongsTo(FcrDownReason::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BusCancelLog::class)->orderBy('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CaseAttachment::class, 'attachable');
    }

    public static function ensureCrmTicketId(self $ticket): string
    {
        if ($ticket->crm_ticket_id) {
            return $ticket->crm_ticket_id;
        }

        $dhakaNow = Carbon::now('Asia/Dhaka');
        $dayPrefix = $dhakaNow->format('Ymd').'BC';
        $count = static::where('crm_ticket_id', 'like', $dayPrefix.'%')->count() + 1;
        $id = $dayPrefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);

        $ticket->forceFill(['crm_ticket_id' => $id])->saveQuietly();

        return $id;
    }
}
