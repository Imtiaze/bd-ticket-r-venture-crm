<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallCategory extends Model
{
    protected $fillable = ['call_type', 'call_reason_id', 'name', 'prefix', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function callReason(): BelongsTo
    {
        return $this->belongsTo(CallReason::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('name');
    }
}
