<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class BusCancelLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'bus_cancel_ticket_id',
        'user_id',
        'user_name',
        'user_role',
        'action',
        'entry_type',
        'remark',
        'snapshot',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Bus Cancel audit logs are immutable.');
        });

        static::deleting(function () {
            throw new LogicException('Bus Cancel audit logs are immutable.');
        });
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(BusCancelTicket::class, 'bus_cancel_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
