<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CrmCase extends Model
{
    protected $table = 'cases';

    public const STATUS_NOT_SOLVED = 'Not Solved';
    public const STATUS_ONGOING = 'Ongoing';
    public const STATUS_SOLVED = 'Solved';
    public const STATUS_ASSIGNED = 'Assigned';
    public const STATUS_REVIEW = 'Review';
    public const STATUS_CLOSED = 'Closed';

    public const OPEN_STATUSES = [self::STATUS_NOT_SOLVED, self::STATUS_ONGOING];
    public const ALL_STATUSES = [
        self::STATUS_NOT_SOLVED,
        self::STATUS_ONGOING,
        self::STATUS_SOLVED,
        self::STATUS_ASSIGNED,
        self::STATUS_REVIEW,
        self::STATUS_CLOSED,
    ];

    public const CALL_TYPES = ['Inbound', 'Outbound', 'Query Management'];
    public const CHANNELS = ['Inbox', 'Comment'];
    public const GENDERS = ['Male', 'Female', 'Other'];
    public const MOODS = ['Happy', 'Neutral', 'Annoyed', 'Angry'];

    protected $fillable = [
        'case_number',
        'ticket_id',
        'customer_id',
        'bc_id',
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
        'status',
        'is_not_solved',
        'created_by',
        'assigned_to',
        'solved_by',
        'dept_remark',
        'closed_by',
        'closed_at',
        'feedback_at',
        'feedback_note',
        'review_at',
        'review_by',
        'review_note',
        'review_from',
        'is_urgent',
        'urgent_by',
        'urgent_at',
        'urgent_reason',
        'urgent_acks',
        'hop_started_at',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'is_not_solved' => 'boolean',
            'is_urgent' => 'boolean',
            'urgent_acks' => 'array',
            'closed_at' => 'datetime',
            'feedback_at' => 'datetime',
            'review_at' => 'datetime',
            'urgent_at' => 'datetime',
            'hop_started_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function busCancelTicket(): BelongsTo
    {
        return $this->belongsTo(BusCancelTicket::class, 'bc_id');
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function solver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solved_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CaseLog::class, 'case_id')->orderBy('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CaseAttachment::class, 'attachable');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isFeedback(): bool
    {
        return $this->status === self::STATUS_SOLVED && $this->assigned_to === null;
    }

    public function displayStatus(): string
    {
        return $this->isFeedback() ? 'Feedback' : $this->status;
    }

    public function slaAgeMinutes(): int
    {
        $start = $this->hop_started_at ?? $this->created_at;

        return (int) floor($start->diffInSeconds(now()) / 60);
    }

    public function slaColor(?array $cfg = null): string
    {
        $cfg ??= CrmSetting::slaConfig();
        $mins = $this->slaAgeMinutes();

        if ($mins < $cfg['yellow_minutes']) {
            return 'g';
        }
        if ($mins < $cfg['red_minutes']) {
            return 'y';
        }

        return 'r';
    }

    /**
     * Format: YYYYMMDD + Category Prefix + 4-digit daily serial (Asia/Dhaka).
     */
    public static function generateCaseNumber(CallCategory $category): string
    {
        $dhakaNow = Carbon::now('Asia/Dhaka');
        $dayPrefix = $dhakaNow->format('Ymd');
        $startUtc = $dhakaNow->copy()->startOfDay()->utc();
        $endUtc = $dhakaNow->copy()->endOfDay()->utc();

        $dailyCount = static::whereBetween('created_at', [$startUtc, $endUtc])->count() + 1;
        $px = strtoupper($category->prefix ?: 'GEN');

        return $dayPrefix.$px.str_pad((string) $dailyCount, 4, '0', STR_PAD_LEFT);
    }
}
