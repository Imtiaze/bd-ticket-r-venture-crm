<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Notice extends Model
{
    public const TYPES = ['Notice', 'Update', 'Campaign'];

    protected $fillable = [
        'type',
        'title',
        'details',
        'start_date',
        'end_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(NoticeAcknowledgement::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(CaseAttachment::class, 'attachable');
    }

    public function campaignStatus(): string
    {
        if ($this->type !== 'Campaign') {
            return 'Active';
        }
        $today = Carbon::now('Asia/Dhaka')->toDateString();
        if ($this->start_date && $today < $this->start_date->toDateString()) {
            return 'Scheduled';
        }
        if ($this->end_date && $today > $this->end_date->toDateString()) {
            return 'Expired';
        }

        return 'Running';
    }

    public function isVisibleToAgents(): bool
    {
        return in_array($this->campaignStatus(), ['Active', 'Running'], true);
    }
}
