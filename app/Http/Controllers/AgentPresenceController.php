<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentPresenceController extends Controller
{
    public function toggle(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole('Agent')) {
            return response()->json(['message' => 'Only Agents can toggle online status.'], 403);
        }

        $user->forceFill([
            'is_online' => ! $user->is_online,
            'last_seen_at' => now(),
        ])->save();

        return response()->json([
            'is_online' => $user->is_online,
            'label' => $user->is_online ? '● Online - You are Active' : '○ Offline - click to go Online',
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->is_online) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        return response()->json(['is_online' => $user->is_online]);
    }
}
