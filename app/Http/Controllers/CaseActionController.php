<?php

namespace App\Http\Controllers;

use App\Models\BusCancelLog;
use App\Models\BusCancelTicket;
use App\Models\CallCategory;
use App\Models\CaseAttachment;
use App\Models\CaseLog;
use App\Models\CrmCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CaseActionController extends Controller
{
    public function show(Request $request, CrmCase $crmCase): JsonResponse
    {
        $role = $request->user()->primaryRoleName();
        $crmCase->load([
            'serviceType',
            'callReason',
            'category',
            'fcrDownReason',
            'creator',
            'assignee',
            'solver',
            'logs.attachments',
        ]);

        return response()->json([
            'case' => [
                'id' => $crmCase->id,
                'case_number' => $crmCase->case_number,
                'ticket_id' => $crmCase->ticket_id,
                'msisdn' => $crmCase->msisdn,
                'account_msisdn' => $crmCase->account_msisdn,
                'customer_name' => $crmCase->customer_name,
                'service_type_id' => $crmCase->service_type_id,
                'service_type' => $crmCase->serviceType?->name,
                'call_type' => $crmCase->call_type,
                'channel' => $crmCase->channel,
                'call_reason_id' => $crmCase->call_reason_id,
                'call_reason' => $crmCase->callReason?->name,
                'category_id' => $crmCase->category_id,
                'category' => $crmCase->category?->name,
                'fcr' => $crmCase->fcr,
                'fcr_down_reason_id' => $crmCase->fcr_down_reason_id,
                'gender' => $crmCase->gender,
                'mood' => $crmCase->mood,
                'operator_name' => $crmCase->operator_name,
                'status' => $crmCase->status,
                'display_status' => $crmCase->displayStatus(),
                'is_urgent' => $crmCase->is_urgent,
                'version' => $crmCase->version,
                'can_reopen' => $role !== 'Client' && in_array($crmCase->status, [CrmCase::STATUS_SOLVED, CrmCase::STATUS_CLOSED], true),
                'is_open' => $role !== 'Client' && $crmCase->isOpen(),
                'can_ongoing' => in_array($role, ['Backend', 'TL', 'Admin'], true) && $crmCase->isOpen(),
                'can_solved_no_feedback' => in_array($role, ['Backend', 'TL', 'Admin'], true) && $crmCase->isOpen(),
                'can_send_to_backend' => $role !== 'Client' && $role !== 'Backend' && $crmCase->isOpen(),
                'can_escalate_urgent' => $role === 'Agent' && $crmCase->isOpen() && ! $crmCase->is_urgent,
                'is_read_only' => $role === 'Client',
            ],
            'logs' => $crmCase->logs->sortByDesc('id')->values()->map(fn (CaseLog $l) => [
                'id' => $l->id,
                'action' => $l->action,
                'entry_type' => $l->entry_type,
                'remark' => $l->remark,
                'user_name' => $l->user_name,
                'user_role' => $l->user_role,
                'created_at_dhaka' => $l->created_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
                'attachments' => $l->attachments->map(fn (CaseAttachment $a) => [
                    'id' => $a->id,
                    'name' => $a->original_name,
                    'url' => $a->url(),
                    'is_image' => $a->isImage(),
                ]),
            ]),
        ]);
    }

    public function act(Request $request, CrmCase $crmCase): JsonResponse
    {
        $user = $request->user();
        $role = $user->primaryRoleName();

        if ($role === 'Client') {
            return response()->json(['message' => 'Client users have read-only access.'], 403);
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['note', 'ongoing', 'mark_solved', 'solved_no_feedback', 'fb_close', 'send_to_backend', 'escalate_urgent', 'reopen'])],
            'remark' => ['required', 'string'],
            'version' => ['required', 'integer'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
        ]);

        if ((int) $validated['version'] !== (int) $crmCase->version) {
            return response()->json([
                'message' => 'This case was updated by another user. Please refresh the case before saving.',
            ], 409);
        }

        $action = $validated['action'];
        $remark = trim($validated['remark']);

        // Agents updating entry details on reopen, send_to_backend, mark_solved, or note
        $entryDetails = null;
        if ($role === 'Agent' && in_array($action, ['note', 'mark_solved', 'send_to_backend', 'reopen'], true) && $request->filled('service_type_id')) {
            $entryDetails = $request->validate([
                'service_type_id' => ['required', 'exists:service_types,id'],
                'call_type' => ['required', Rule::in(CrmCase::CALL_TYPES)],
                'channel' => ['nullable', Rule::requiredIf(fn () => $request->input('call_type') === 'Query Management'), Rule::in(CrmCase::CHANNELS)],
                'call_reason_id' => ['required', 'exists:call_reasons,id'],
                'category_id' => ['required', 'exists:call_categories,id'],
                'fcr' => ['required', Rule::in(['Yes', 'No'])],
                'fcr_down_reason_id' => ['nullable', Rule::requiredIf(fn () => $request->input('fcr') === 'No'), 'exists:fcr_down_reasons,id'],
                'gender' => ['required', Rule::in(CrmCase::GENDERS)],
                'mood' => ['required', Rule::in(CrmCase::MOODS)],
                'operator_name' => ['nullable', 'string', 'max:120'],
            ]);

            $catValid = CallCategory::where('id', $entryDetails['category_id'])
                ->where('is_active', true)
                ->where('call_type', $entryDetails['call_type'])
                ->where('call_reason_id', $entryDetails['call_reason_id'])
                ->exists();

            if (! $catValid) {
                return response()->json(['message' => 'Selected Category is invalid for the Call Type and Reason.'], 422);
            }
        }

        $updated = DB::transaction(function () use ($crmCase, $user, $role, $action, $remark, $entryDetails, $request) {
            $oldValues = ['status' => $crmCase->status];
            if ($entryDetails) {
                $oldValues['category_id'] = $crmCase->category_id;
                $oldValues['fcr'] = $crmCase->fcr;
                $oldValues['mood'] = $crmCase->mood;

                $crmCase->fill([
                    'service_type_id' => $entryDetails['service_type_id'],
                    'call_type' => $entryDetails['call_type'],
                    'channel' => $entryDetails['call_type'] === 'Query Management' ? $entryDetails['channel'] : null,
                    'call_reason_id' => $entryDetails['call_reason_id'],
                    'category_id' => $entryDetails['category_id'],
                    'fcr' => $entryDetails['fcr'],
                    'fcr_down_reason_id' => $entryDetails['fcr'] === 'No' ? $entryDetails['fcr_down_reason_id'] : null,
                    'gender' => $entryDetails['gender'],
                    'mood' => $entryDetails['mood'],
                    'operator_name' => $entryDetails['operator_name'] ?? null,
                ]);
            }

            $logAction = 'Remark';
            $entryType = 'Remark';

            if ($action === 'escalate_urgent') {
                $crmCase->is_urgent = true;
                $crmCase->urgent_by = $user->id;
                $crmCase->urgent_at = now();
                $crmCase->urgent_reason = $remark;
                $crmCase->urgent_acks = [];
                $logAction = 'ESCALATED - URGENT';
                $entryType = null;
            } elseif ($action === 'reopen') {
                $crmCase->status = CrmCase::STATUS_NOT_SOLVED;
                $crmCase->is_not_solved = true;
                $crmCase->assigned_to = null;
                $crmCase->hop_started_at = now();
                $logAction = 'Reopened';
                $entryType = 'Reopened';
            } elseif ($action === 'send_to_backend') {
                $crmCase->status = CrmCase::STATUS_NOT_SOLVED;
                $crmCase->is_not_solved = true;
                $crmCase->assigned_to = null;
                $crmCase->hop_started_at = now();
                $logAction = 'Sent to Backend';
                $entryType = 'Sent to Backend';
            } elseif ($action === 'ongoing') {
                $crmCase->status = CrmCase::STATUS_ONGOING;
                $crmCase->dept_remark = $remark;
                $logAction = 'Status -> Ongoing';
                $entryType = null;
            } elseif ($action === 'solved_no_feedback') {
                $crmCase->status = CrmCase::STATUS_CLOSED;
                $crmCase->assigned_to = null;
                $crmCase->solved_by = $user->id;
                $crmCase->dept_remark = $remark;
                $crmCase->closed_by = $user->id;
                $crmCase->closed_at = now();
                $logAction = 'Solved - no feedback required (Closed)';
                $entryType = null;
            } elseif ($action === 'fb_close') {
                $crmCase->status = CrmCase::STATUS_CLOSED;
                $crmCase->assigned_to = null;
                $crmCase->closed_by = $user->id;
                $crmCase->closed_at = now();
                $logAction = 'Closed from Feedback (Mark Solved)';
                $entryType = null;
            } elseif ($action === 'mark_solved') {
                if ($crmCase->status === CrmCase::STATUS_ASSIGNED) {
                    $crmCase->feedback_at = now();
                    $crmCase->feedback_note = $remark;
                    if ($role === 'Agent') {
                        $crmCase->status = CrmCase::STATUS_REVIEW;
                        $crmCase->assigned_to = null;
                        $crmCase->review_at = now();
                        $crmCase->review_by = $user->id;
                        $crmCase->review_note = $remark;
                        $crmCase->review_from = 'Feedback call done';
                        $logAction = 'Feedback done - sent for TL / Admin review';
                        $entryType = 'Feedback Done';
                    } else {
                        $crmCase->status = CrmCase::STATUS_CLOSED;
                        $crmCase->assigned_to = null;
                        $crmCase->closed_by = $user->id;
                        $crmCase->closed_at = now();
                        $logAction = 'Feedback done - Closed';
                        $entryType = null;
                    }
                } elseif ($role === 'Agent') {
                    $crmCase->status = CrmCase::STATUS_REVIEW;
                    $crmCase->assigned_to = null;
                    $crmCase->solved_by = $user->id;
                    $crmCase->dept_remark = $remark;
                    $crmCase->review_at = now();
                    $crmCase->review_by = $user->id;
                    $crmCase->review_note = $remark;
                    $crmCase->review_from = 'Marked Solved by agent';
                    $logAction = 'Marked Solved by agent - sent for TL / Admin review';
                    $entryType = 'Marked Solved';
                } else {
                    $crmCase->status = CrmCase::STATUS_SOLVED;
                    $crmCase->assigned_to = null;
                    $crmCase->solved_by = $user->id;
                    $crmCase->dept_remark = $remark;
                    $logAction = 'Status -> Solved';
                    $entryType = null;
                }
            }

            $crmCase->version = $crmCase->version + 1;
            $crmCase->save();

            if ($crmCase->bc_id && $crmCase->status === CrmCase::STATUS_CLOSED) {
                $bc = BusCancelTicket::find($crmCase->bc_id);
                if ($bc && $bc->status !== BusCancelTicket::STATUS_CLOSED) {
                    $bc->update([
                        'status' => BusCancelTicket::STATUS_CLOSED,
                        'closed_by' => $user->id,
                        'closed_at' => now(),
                        'version' => $bc->version + 1,
                    ]);
                    BusCancelLog::create([
                        'bus_cancel_ticket_id' => $bc->id,
                        'user_id' => $user->id,
                        'user_name' => $user->name,
                        'user_role' => $role,
                        'action' => 'Closed - linked Pending Call closed',
                        'remark' => $remark,
                    ]);
                }
            }

            $log = CaseLog::create([
                'case_id' => $crmCase->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $role,
                'action' => $logAction,
                'entry_type' => $entryType,
                'old_value' => $oldValues,
                'new_value' => ['status' => $crmCase->status],
                'snapshot' => $entryDetails ? array_merge($entryDetails, ['status' => $crmCase->status]) : null,
                'remark' => $remark,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('case-attachments/'.now()->format('Y/m'), 'public');
                    CaseAttachment::create([
                        'attachable_type' => CrmCase::class,
                        'attachable_id' => $crmCase->id,
                        'case_log_id' => $log->id,
                        'uploaded_by' => $user->id,
                        'disk' => 'public',
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
            }

            return $crmCase;
        });

        return response()->json([
            'message' => 'Case updated successfully.',
            'status' => $updated->displayStatus(),
            'version' => $updated->version,
        ]);
    }

    public function ackUrgent(Request $request, CrmCase $crmCase): JsonResponse
    {
        $user = $request->user();
        $acks = $crmCase->urgent_acks ?? [];
        if (! in_array($user->id, $acks, true)) {
            $acks[] = $user->id;
            $crmCase->forceFill(['urgent_acks' => $acks])->save();
        }

        return response()->json(['message' => 'Urgent alert acknowledged.']);
    }
}
