<?php

namespace App\Http\Controllers;

use App\Models\CaseAttachment;
use App\Models\Notice;
use App\Models\NoticeAcknowledgement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        return view('crm.notices');
    }

    public function list(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();
        $isPublisher = in_array($role, ['TL', 'Admin'], true);

        $activeAgents = User::role('Agent')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username']);
        $totalAgents = $activeAgents->count();

        $notices = Notice::with(['creator', 'acknowledgements', 'attachments'])
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Notice $n) => $isPublisher || $n->isVisibleToAgents())
            ->values();

        $rows = $notices->map(function (Notice $n) use ($user, $totalAgents) {
            $ackedUserIds = $n->acknowledgements->whereNotNull('acknowledged_at')->pluck('user_id')->all();
            $myAck = $n->acknowledgements->firstWhere('user_id', $user->id);

            return [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'details' => $n->details,
                'start_date' => $n->start_date?->format('Y-m-d'),
                'end_date' => $n->end_date?->format('Y-m-d'),
                'campaign_status' => $n->campaignStatus(),
                'created_by' => $n->creator?->name ?? '-',
                'created_at_dhaka' => $n->created_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
                'acked_count' => count($ackedUserIds),
                'total_agents' => $totalAgents,
                'is_acknowledged' => $myAck && $myAck->acknowledged_at !== null,
                'is_reminded' => $myAck && $myAck->reminded_at !== null && $myAck->acknowledged_at === null,
                'attachments' => $n->attachments->map(fn (CaseAttachment $a) => [
                    'id' => $a->id,
                    'name' => $a->original_name,
                    'url' => $a->url(),
                ]),
            ];
        });

        return response()->json([
            'is_publisher' => $isPublisher,
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! in_array($request->user()->primaryRoleName(), ['TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(Notice::TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'details' => ['required', 'string'],
            'start_date' => ['nullable', Rule::requiredIf(fn () => $request->input('type') === 'Campaign'), 'date'],
            'end_date' => ['nullable', Rule::requiredIf(fn () => $request->input('type') === 'Campaign'), 'date', 'after_or_equal:start_date'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $notice = Notice::create([
                'type' => $data['type'],
                'title' => $data['title'],
                'details' => $data['details'],
                'start_date' => $data['type'] === 'Campaign' ? $data['start_date'] : null,
                'end_date' => $data['type'] === 'Campaign' ? $data['end_date'] : null,
                'created_by' => $request->user()->id,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('notices/'.now()->format('Y/m'), 'public');
                    CaseAttachment::create([
                        'attachable_type' => Notice::class,
                        'attachable_id' => $notice->id,
                        'uploaded_by' => $request->user()->id,
                        'disk' => 'public',
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            }
        });

        return response()->json(['message' => 'Notice published.'], 201);
    }

    public function update(Request $request, Notice $notice): JsonResponse
    {
        if (! in_array($request->user()->primaryRoleName(), ['TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(Notice::TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'details' => ['required', 'string'],
            'start_date' => ['nullable', Rule::requiredIf(fn () => $request->input('type') === 'Campaign'), 'date'],
            'end_date' => ['nullable', Rule::requiredIf(fn () => $request->input('type') === 'Campaign'), 'date', 'after_or_equal:start_date'],
            'reset_acks' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($notice, $data) {
            $notice->update([
                'type' => $data['type'],
                'title' => $data['title'],
                'details' => $data['details'],
                'start_date' => $data['type'] === 'Campaign' ? $data['start_date'] : null,
                'end_date' => $data['type'] === 'Campaign' ? $data['end_date'] : null,
            ]);

            if (! empty($data['reset_acks'])) {
                $notice->acknowledgements()->delete();
            }
        });

        return response()->json(['message' => 'Notice updated.']);
    }

    public function destroy(Request $request, Notice $notice): JsonResponse
    {
        if (! in_array($request->user()->primaryRoleName(), ['TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $notice->delete();

        return response()->json(['message' => 'Notice deleted.']);
    }

    public function acknowledge(Request $request, Notice $notice): JsonResponse
    {
        NoticeAcknowledgement::updateOrCreate(
            ['notice_id' => $notice->id, 'user_id' => $request->user()->id],
            ['acknowledged_at' => now()]
        );

        return response()->json(['message' => 'Acknowledged.']);
    }

    public function pendingUsers(Request $request, Notice $notice): JsonResponse
    {
        if (! in_array($request->user()->primaryRoleName(), ['TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $ackedIds = $notice->acknowledgements()->whereNotNull('acknowledged_at')->pluck('user_id')->all();
        $pending = User::role('Agent')
            ->where('is_active', true)
            ->whereNotIn('id', $ackedIds)
            ->orderBy('name')
            ->get(['id', 'name', 'username']);

        return response()->json(['users' => $pending]);
    }

    public function remind(Request $request, Notice $notice): JsonResponse
    {
        if (! in_array($request->user()->primaryRoleName(), ['TL', 'Admin'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $ackedIds = $notice->acknowledgements()->whereNotNull('acknowledged_at')->pluck('user_id')->all();
        $pendingIds = User::role('Agent')->where('is_active', true)->whereNotIn('id', $ackedIds)->pluck('id');

        foreach ($pendingIds as $uid) {
            NoticeAcknowledgement::updateOrCreate(
                ['notice_id' => $notice->id, 'user_id' => $uid],
                ['reminded_at' => now()]
            );
        }

        return response()->json(['message' => 'Reminder sent to '.$pendingIds->count().' agent(s).']);
    }
}
