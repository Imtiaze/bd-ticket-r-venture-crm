<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleMenu extends Model
{
    protected $fillable = ['role_name', 'menu_key', 'sort_order'];

    public const ALL_MENUS = [
        'live' => 'Live Dashboard',
        'entry' => 'Call Entry',
        'pending' => 'Pending Calls',
        'review' => 'Review',
        'feedback' => 'Feedback Calls',
        'assign' => 'Assign Call',
        'buscancel' => 'Bus Cancel Update',
        'bcassigned' => 'Assigned Bus Cancel',
        'notice' => 'Notices & Campaigns',
        'adash' => 'Agent Dashboard',
        'report' => 'Call Entry Report',
        'dcr' => 'Daily Call Center Report',
        'bcreport' => 'Bus Cancel Report',
        'ctrack' => 'Case Track View',
        'admin' => 'Administrative Setup',
    ];

    public const DEFAULT_ROLE_MENUS = [
        'Agent' => ['entry', 'assign', 'feedback', 'buscancel', 'bcassigned', 'notice', 'adash'],
        'Backend' => ['pending', 'feedback', 'buscancel', 'bcassigned', 'bcreport', 'ctrack'],
        'TL' => ['live', 'entry', 'pending', 'review', 'feedback', 'assign', 'buscancel', 'bcassigned', 'notice', 'report', 'dcr', 'bcreport', 'ctrack'],
        'Admin' => ['live', 'entry', 'pending', 'review', 'feedback', 'assign', 'buscancel', 'bcassigned', 'notice', 'report', 'dcr', 'bcreport', 'ctrack', 'admin'],
        'Client' => ['live', 'pending', 'feedback', 'buscancel', 'bcassigned', 'bcreport', 'dcr'],
    ];

    public static function menusForRole(string $role): array
    {
        $menus = static::where('role_name', $role)
            ->orderBy('sort_order')
            ->pluck('menu_key')
            ->all();

        return $menus ?: (self::DEFAULT_ROLE_MENUS[$role] ?? []);
    }
}
