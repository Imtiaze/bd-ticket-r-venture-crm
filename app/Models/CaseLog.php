<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class CaseLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'case_id',
        'user_id',
        'user_name',
        'user_role',
        'action',
        'entry_type',
        'old_value',
        'new_value',
        'snapshot',
        'remark',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_value' => 'array',
            'new_value' => 'array',
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Audit trail entries are immutable and cannot be updated.');
        });

        static::deleting(function () {
            throw new LogicException('Audit trail entries are immutable and cannot be deleted.');
        });
    }

    public function crmCase(): BelongsTo
    {
        return $this->belongsTo(CrmCase::class, 'case_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CaseAttachment::class, 'case_log_id');
    }
}
