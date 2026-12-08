<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'username',
    'name',
    'first_name',
    'last_name',
    'email',
    'contact',
    'password',
    'is_active',
    'is_online',
    'last_seen_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_online' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function primaryRoleName(): string
    {
        return $this->roles->first()?->name ?? 'Agent';
    }

    public function allowedMenus(): array
    {
        return RoleMenu::menusForRole($this->primaryRoleName());
    }

    public function hasMenuAccess(string $menuKey): bool
    {
        return in_array($menuKey, $this->allowedMenus(), true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnlineAgents($query)
    {
        return $query->role('Agent')
            ->where('is_active', true)
            ->where('is_online', true);
    }
}
