<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCallReportUpload extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'filename',
        'uploaded_by',
        'new_days',
        'updated_days',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
