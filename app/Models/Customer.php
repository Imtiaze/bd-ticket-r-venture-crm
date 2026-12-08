<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'msisdn', 'account_msisdn', 'gender', 'email'];

    public function cases(): HasMany
    {
        return $this->hasMany(CrmCase::class);
    }
}
