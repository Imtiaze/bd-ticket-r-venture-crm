<?php

namespace App\Http\Controllers;

use App\Models\CallCategory;
use App\Models\CallReason;
use App\Models\CaseAttachment;
use App\Models\CaseLog;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\FcrDownReason;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CallEntryController extends Controller
{
    public function index(): View
    {
        return view('crm.call-entry', [
            'serviceTypes' => ServiceType::active()->get(),
            'callReasons' => CallReason::active()->get(),
            'categories' => CallCategory::active()->with('callReason')->get(),
            'fcrDownReasons' => FcrDownReason::active()->get(),
            'callTypes' => CrmCase::CALL_TYPES,
            'channels' => CrmCase::CHANNELS,
            'genders' => CrmCase::GENDERS,
            'moods' => CrmCase::MOODS,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $msisdn = trim((string) $request->input('msisdn', ''));
        $ticketId = trim((string) $request->input('ticket_id', ''));

        if ($msisdn === '' && $ticketId === '') {
            return response()->json(['message' => 'Enter MSISDN or Ticket ID.'], 422);
        }

        $query = CrmCase::with(['serviceType', 'callReason', 'category', 'creator'])
            ->where(function ($q) use ($msisdn, $ticketId) {
                if ($msisdn !== '') {
                    $q->where('msisdn', $msisdn)->orWhere('account_msisdn', $msisdn);
                }
                if ($ticketId !== '') {
                    $q->orWhere('ticket_id', $ticketId);
                }
            });

        $allowedSorts = ['created_at', 'case_number', 'msisdn', 'customer_name', 'status'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'created_at';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $paginated = $query->orderBy($sortBy, $sortDir)->paginate(20);
        $latest = $paginated->first();

        $rows = collect($paginated->items())->map(function (CrmCase $c) {
            return [
                'id' => $c->id,
                'case_number' => $c->case_number,
                'ticket_id' => $c->ticket_id,
                'msisdn' => $c->msisdn,
                'account_msisdn' => $c->account_msisdn,
                'customer_name' => $c->customer_name,
                'call_reason' => $c->callReason?->name,
                'category' => $c->category?->name,
                'remark' => $c->logs()->latest('id')->value('remark') ?? '',
                'status' => $c->displayStatus(),
                'raw_status' => $c->status,
                'can_reopen' => in_array($c->status, [CrmCase::STATUS_SOLVED, CrmCase::STATUS_CLOSED], true),
                'created_at_dhaka' => $c->created_at->timezone('Asia/Dhaka')->format('d M Y, H:i'),
            ];
        });

        return response()->json([
            'prefill' => $latest ? [
                'customer_name' => $latest->customer_name,
                'msisdn' => $latest->msisdn,
                'account_msisdn' => $latest->account_msisdn ?: $latest->msisdn,
            ] : null,
            'data' => $rows,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $msisdn = trim((string) ($request->input('msisdn') ?: $request->input('account_msisdn') ?: ''));
        $ticketId = trim((string) $request->input('ticket_id', ''));

        if ($msisdn === '' && $ticketId === '') {
            return response()->json([
                'message' => 'Please, Enter MSISDN or Ticket ID!',
                'field' => 'msisdn',
            ], 422);
        }

        $validated = $request->validate([
            'msisdn' => ['nullable', 'regex:/^01\d{9}$/'],
            'account_msisdn' => ['nullable', 'regex:/^01\d{9}$/'],
            'ticket_id' => ['nullable', 'string', 'max:60'],
            'customer_name' => ['nullable', 'string', 'max:120'],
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
            'status' => ['required', Rule::in([CrmCase::STATUS_SOLVED, CrmCase::STATUS_NOT_SOLVED])],
            'remark' => [Rule::requiredIf(fn () => $request->input('status') === CrmCase::STATUS_NOT_SOLVED), 'nullable', 'string'],
            'attachments.*' => ['nullable', 'file', 'max:25600'],
        ], [
            'msisdn.regex' => 'MSISDN must be 11 digits starting with 01.',
            'account_msisdn.regex' => 'Account MSISDN must be 11 digits starting with 01.',
        ]);

        $category = CallCategory::where('id', $validated['category_id'])
            ->where('is_active', true)
            ->where('call_type', $validated['call_type'])
            ->where('call_reason_id', $validated['call_reason_id'])
            ->first();

        if (! $category) {
            return response()->json([
                'message' => 'Please, Select a valid active Category for the chosen Call Type and Reason!',
                'field' => 'category_id',
            ], 422);
        }

        $user = $request->user();
        $finalMsisdn = $msisdn !== '' ? $msisdn : ($validated['account_msisdn'] ?? '');
        $finalAccountMsisdn = $validated['account_msisdn'] ?? $finalMsisdn;

        $crmCase = DB::transaction(function () use ($validated, $category, $user, $finalMsisdn, $finalAccountMsisdn, $ticketId, $request) {
            $customer = null;
            if ($finalMsisdn !== '') {
                $customer = Customer::firstOrCreate(
                    ['msisdn' => $finalMsisdn],
                    [
                        'name' => $validated['customer_name'] ?? null,
                        'account_msisdn' => $finalAccountMsisdn ?: null,
                        'gender' => $validated['gender'],
                    ]
                );
                if (! empty($validated['customer_name']) && $customer->name !== $validated['customer_name']) {
                    $customer->update(['name' => $validated['customer_name']]);
                }
            }

            $isSolved = $validated['status'] === CrmCase::STATUS_SOLVED;
            $channel = $validated['call_type'] === 'Query Management' ? $validated['channel'] : null;
            $fcrDownId = $validated['fcr'] === 'No' ? $validated['fcr_down_reason_id'] : null;

            $case = CrmCase::create([
                'case_number' => CrmCase::generateCaseNumber($category),
                'ticket_id' => $ticketId ?: null,
                'customer_id' => $customer?->id,
                'msisdn' => $finalMsisdn,
                'account_msisdn' => $finalAccountMsisdn ?: null,
                'customer_name' => $validated['customer_name'] ?? null,
                'service_type_id' => $validated['service_type_id'],
                'call_type' => $validated['call_type'],
                'channel' => $channel,
                'call_reason_id' => $validated['call_reason_id'],
                'category_id' => $category->id,
                'fcr' => $validated['fcr'],
                'fcr_down_reason_id' => $fcrDownId,
                'gender' => $validated['gender'],
                'mood' => $validated['mood'],
                'operator_name' => $validated['operator_name'] ?? null,
                'status' => $validated['status'],
                'is_not_solved' => ! $isSolved,
                'created_by' => $user->id,
                'solved_by' => $isSolved ? $user->id : null,
                'hop_started_at' => now(),
                'version' => 1,
            ]);

            $log = CaseLog::create([
                'case_id' => $case->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->primaryRoleName(),
                'action' => 'Created',
                'entry_type' => 'New Entry',
                'new_value' => ['status' => $case->status],
                'snapshot' => [
                    'service_type_id' => $case->service_type_id,
                    'call_type' => $case->call_type,
                    'channel' => $case->channel,
                    'call_reason_id' => $case->call_reason_id,
                    'category_id' => $case->category_id,
                    'fcr' => $case->fcr,
                    'fcr_down_reason_id' => $case->fcr_down_reason_id,
                    'gender' => $case->gender,
                    'mood' => $case->mood,
                    'operator_name' => $case->operator_name,
                    'status' => $case->status,
                ],
                'remark' => $validated['remark'] ?? '',
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('case-attachments/'.now()->format('Y/m'), 'public');
                    CaseAttachment::create([
                        'attachable_type' => CrmCase::class,
                        'attachable_id' => $case->id,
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

            return $case;
        });

        return response()->json([
            'message' => "Successfully entry submitted ({$crmCase->case_number})",
            'case_number' => $crmCase->case_number,
            'id' => $crmCase->id,
        ], 201);
    }
}
