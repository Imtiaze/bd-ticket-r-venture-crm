<x-crm-layout title="Call Entry">
    <div x-data="callEntryApp()" class="space-y-5">
        <!-- Success Banner -->
        <div x-show="successBanner" x-cloak class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-xl flex items-center justify-between">
            <span class="text-sm font-semibold" x-text="successBanner"></span>
            <button type="button" @click="successBanner = ''" class="text-emerald-700 hover:text-emerald-900 text-xs font-bold">Dismiss</button>
        </div>

        <!-- Lookup Bar -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900 mb-3">Call Entry</h2>
            <div class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Account MSISDN / Account Number</label>
                    <input
                        type="text"
                        x-model="lookup.msisdn"
                        @keydown.enter.prevent="runLookup(1)"
                        inputmode="numeric"
                        placeholder="11-digit BD mobile (e.g. 01711000001)"
                        class="w-full rounded-lg border-slate-300 text-sm"
                    >
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ticket ID</label>
                    <input
                        type="text"
                        x-model="lookup.ticket_id"
                        @keydown.enter.prevent="runLookup(1)"
                        placeholder="e.g. BT-10482"
                        class="w-full rounded-lg border-slate-300 text-sm"
                    >
                </div>
                <button
                    type="button"
                    @click="runLookup(1)"
                    class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold rounded-lg transition"
                >
                    Enter
                </button>
            </div>
            <p class="text-xs text-slate-500 mt-2">Enter MSISDN or Ticket ID (either one is enough).</p>
        </div>

        <!-- Call Details Form -->
        <form @submit.prevent="submitCall()" class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-slate-900">Call Details</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Service Type -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Service Type <span class="text-red-600">*</span></label>
                    <select id="f_service_type_id" x-model="form.service_type_id" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($serviceTypes as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Customer Name -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Name</label>
                    <input type="text" x-model="form.customer_name" class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <!-- Account MSISDN -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Account MSISDN</label>
                    <input type="text" x-model="form.account_msisdn" inputmode="numeric" placeholder="Digits only" class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <!-- Call Type -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Call Type <span class="text-red-600">*</span></label>
                    <select id="f_call_type" x-model="form.call_type" @change="onTypeOrReasonChange()" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($callTypes as $ct)
                            <option value="{{ $ct }}">{{ $ct }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Conditional Channel -->
                <div x-show="form.call_type === 'Query Management'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Channel <span class="text-red-600">*</span></label>
                    <select id="f_channel" x-model="form.channel" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($channels as $ch)
                            <option value="{{ $ch }}">{{ $ch }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Call Reason -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Call Reason <span class="text-red-600">*</span></label>
                    <select id="f_call_reason_id" x-model="form.call_reason_id" @change="onTypeOrReasonChange()" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($callReasons as $cr)
                            <option value="{{ $cr->id }}">{{ $cr->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Searchable Dependent Category -->
                <div class="relative" @click.outside="catOpen = false">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category <span class="text-red-600">*</span></label>
                    <button
                        type="button"
                        id="f_category_id"
                        @click="catOpen = !catOpen"
                        class="w-full flex items-center justify-between rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-left"
                    >
                        <span :class="selectedCategoryName() ? 'text-slate-900' : 'text-slate-400'" x-text="selectedCategoryName() || (form.call_type && form.call_reason_id ? 'Select Category' : 'Select Call Type and Reason first')"></span>
                        <span class="text-slate-400 text-xs">&#9662;</span>
                    </button>
                    <div x-show="catOpen" x-cloak class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-300 rounded-lg shadow-lg p-2">
                        <input
                            type="text"
                            x-model="catSearch"
                            placeholder="Type to search category..."
                            class="w-full rounded-md border-slate-300 text-xs mb-1.5"
                        >
                        <div class="max-h-48 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="cat in filteredCategories()" :key="cat.id">
                                <button
                                    type="button"
                                    @click="form.category_id = String(cat.id); catOpen = false; catSearch = ''"
                                    class="w-full text-left px-2.5 py-1.5 text-xs hover:bg-amber-50 rounded"
                                    x-text="cat.name"
                                ></button>
                            </template>
                            <div x-show="filteredCategories().length === 0" class="px-2.5 py-2 text-xs text-slate-400">No matching categories</div>
                        </div>
                    </div>
                </div>

                <!-- FCR -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">FCR <span class="text-red-600">*</span></label>
                    <select id="f_fcr" x-model="form.fcr" @change="if (form.fcr !== 'No') form.fcr_down_reason_id = ''" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        <option value="Yes">Yes</option>
                        <option value="No">No</option>
                    </select>
                </div>

                <!-- FCR Down Reason (when FCR = No) -->
                <div x-show="form.fcr === 'No'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">FCR Down Reason <span class="text-red-600">*</span></label>
                    <select id="f_fcr_down_reason_id" x-model="form.fcr_down_reason_id" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($fcrDownReasons as $fdr)
                            <option value="{{ $fdr->id }}">{{ $fdr->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Gender -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gender <span class="text-red-600">*</span></label>
                    <select id="f_gender" x-model="form.gender" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($genders as $g)
                            <option value="{{ $g }}">{{ $g }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Customer's Mood -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer's Mood <span class="text-red-600">*</span></label>
                    <select id="f_mood" x-model="form.mood" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        @foreach($moods as $m)
                            <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-red-600">*</span></label>
                    <select id="f_status" x-model="form.status" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Select</option>
                        <option value="Solved">Solved</option>
                        <option value="Not Solved">Not Solved</option>
                    </select>
                </div>

                <!-- Operator Name -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Operator Name</label>
                    <input type="text" x-model="form.operator_name" placeholder="e.g. Euro Coach" class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <!-- Remarks & Attachments -->
                <div class="md:col-span-2 lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Remarks / Comments
                        <span x-show="form.status === 'Not Solved'" class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="f_remark"
                        x-model="form.remark"
                        @paste="handlePaste($event, formFiles)"
                        rows="3"
                        placeholder="Type remarks here (you can paste a screenshot with Ctrl+V)..."
                        class="w-full rounded-lg border-slate-300 text-sm"
                    ></textarea>
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700">
                            <span>Attach Files (max 25MB)</span>
                            <input type="file" multiple class="hidden" @change="addFiles($event, formFiles)">
                        </label>
                        <template x-for="(file, idx) in formFiles" :key="idx">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-200 text-xs font-medium">
                                <span x-text="file.name"></span>
                                <button type="button" @click="formFiles.splice(idx, 1)" class="text-red-600 font-bold ml-1">&times;</button>
                            </span>
                        </template>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white text-sm font-bold rounded-lg transition"
                >
                    <span x-text="submitting ? 'Submitting...' : 'Submit Call'"></span>
                </button>
                <button
                    type="button"
                    @click="resetAll()"
                    class="px-5 py-2.5 border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-lg"
                >
                    Reset
                </button>
            </div>
        </form>

        <!-- Customer History Grid -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold text-slate-900">Customer History</h2>
                <span x-show="historyMeta.total > 0" class="text-xs text-slate-500" x-text="historyMeta.total + ' record(s)'"></span>
            </div>

            <div x-show="history.length === 0" class="text-sm text-slate-500 py-4">No Data Found</div>

            <div x-show="history.length > 0" x-cloak class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-800 text-white">
                        <tr>
                            <th class="px-3 py-2.5 text-left font-semibold">SL</th>
                            <th class="px-3 py-2.5 text-left font-semibold cursor-pointer" @click="sortBy('created_at')">Date Time</th>
                            <th class="px-3 py-2.5 text-left font-semibold cursor-pointer" @click="sortBy('case_number')">Ticket No</th>
                            <th class="px-3 py-2.5 text-left font-semibold">MSISDN</th>
                            <th class="px-3 py-2.5 text-left font-semibold">Customer</th>
                            <th class="px-3 py-2.5 text-left font-semibold">Call Reason</th>
                            <th class="px-3 py-2.5 text-left font-semibold">Remarks</th>
                            <th class="px-3 py-2.5 text-left font-semibold">Status</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <template x-for="(row, i) in history" :key="row.id">
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5" x-text="(historyMeta.current_page - 1) * 20 + i + 1"></td>
                                <td class="px-3 py-2.5 whitespace-nowrap" x-text="row.created_at_dhaka"></td>
                                <td class="px-3 py-2.5 font-mono font-semibold" x-text="row.case_number"></td>
                                <td class="px-3 py-2.5" x-text="row.msisdn"></td>
                                <td class="px-3 py-2.5" x-text="row.customer_name || '-'"></td>
                                <td class="px-3 py-2.5" x-text="row.call_reason"></td>
                                <td class="px-3 py-2.5 whitespace-pre-wrap max-w-xs" x-text="row.remark"></td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-800" x-text="row.status"></span>
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-1">
                                    <button type="button" @click="openCase(row.id)" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded">
                                        View / Update
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div x-show="historyMeta.last_page > 1" class="flex justify-end gap-2 mt-3">
                    <button type="button" :disabled="historyMeta.current_page <= 1" @click="runLookup(historyMeta.current_page - 1)" class="px-3 py-1 border rounded text-xs disabled:opacity-40">Prev</button>
                    <span class="text-xs self-center" x-text="'Page ' + historyMeta.current_page + ' of ' + historyMeta.last_page"></span>
                    <button type="button" :disabled="historyMeta.current_page >= historyMeta.last_page" @click="runLookup(historyMeta.current_page + 1)" class="px-3 py-1 border rounded text-xs disabled:opacity-40">Next</button>
                </div>
            </div>
        </div>

        <!-- Case View & Update Modal -->
        <div x-show="modalCase" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[92vh] overflow-y-auto p-6 space-y-4" x-if="modalCase">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-bold font-mono text-slate-900" x-text="modalCase.case_number"></h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-800" x-text="modalCase.display_status"></span>
                        <span x-show="modalCase.is_urgent" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-600 text-white">URGENT</span>
                    </div>
                </div>

                <!-- Case Header Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm bg-slate-50 p-4 rounded-lg border border-slate-200">
                    <div>
                        <p><b>Ticket ID:</b> <span x-text="modalCase.ticket_id || '-'"></span></p>
                        <p><b>MSISDN:</b> <span x-text="modalCase.msisdn"></span></p>
                        <p><b>Customer:</b> <span x-text="modalCase.customer_name || '-'"></span></p>
                    </div>
                    <div>
                        <p><b>Service:</b> <span x-text="modalCase.service_type"></span></p>
                        <p><b>Type:</b> <span x-text="modalCase.call_type + (modalCase.channel ? ' / ' + modalCase.channel : '')"></span></p>
                        <p><b>Reason / Category:</b> <span x-text="modalCase.call_reason + ' / ' + modalCase.category"></span></p>
                        <p><b>Operator:</b> <span x-text="modalCase.operator_name || '-'"></span></p>
                    </div>
                </div>

                <!-- Case Track Timeline -->
                <div>
                    <h4 class="text-sm font-bold text-slate-800 mb-2">Case track and remarks</h4>
                    <div class="max-h-60 overflow-y-auto space-y-2 pr-1">
                        <template x-for="log in modalLogs" :key="log.id">
                            <div class="border border-slate-200 rounded-lg p-3 bg-slate-50 flex flex-col sm:flex-row sm:justify-between gap-2">
                                <div class="space-y-1">
                                    <div class="text-xs font-bold text-slate-900" x-text="log.action"></div>
                                    <div class="text-sm text-slate-700 whitespace-pre-wrap" x-text="log.remark"></div>
                                    <div x-show="log.attachments && log.attachments.length" class="flex flex-wrap gap-2 pt-1">
                                        <template x-for="att in log.attachments" :key="att.id">
                                            <a :href="att.url" target="_blank" class="text-xs text-amber-700 underline font-medium" x-text="att.name"></a>
                                        </template>
                                    </div>
                                </div>
                                <div class="text-xs text-slate-500 sm:text-right shrink-0">
                                    <div class="font-semibold text-slate-700" x-text="log.user_name + ' (' + log.user_role + ')'"></div>
                                    <div x-text="log.created_at_dhaka"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Agent Update Entry Details Block -->
                @if(auth()->user()->primaryRoleName() === 'Agent')
                <div x-show="modalCase.status !== 'Review'" class="border border-amber-200 bg-amber-50/40 rounded-lg p-4 space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900">Update Entry Details (optional correction)</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <label class="block font-semibold mb-1">Service Type</label>
                            <select x-model="modalEdit.service_type_id" class="w-full rounded border-slate-300 text-xs">
                                @foreach($serviceTypes as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Call Type</label>
                            <select x-model="modalEdit.call_type" @change="modalEdit.category_id = ''" class="w-full rounded border-slate-300 text-xs">
                                @foreach($callTypes as $ct) <option value="{{ $ct }}">{{ $ct }}</option> @endforeach
                            </select>
                        </div>
                        <div x-show="modalEdit.call_type === 'Query Management'">
                            <label class="block font-semibold mb-1">Channel</label>
                            <select x-model="modalEdit.channel" class="w-full rounded border-slate-300 text-xs">
                                <option value="">Select</option>
                                @foreach($channels as $ch) <option value="{{ $ch }}">{{ $ch }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Call Reason</label>
                            <select x-model="modalEdit.call_reason_id" @change="modalEdit.category_id = ''" class="w-full rounded border-slate-300 text-xs">
                                @foreach($callReasons as $cr) <option value="{{ $cr->id }}">{{ $cr->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Category</label>
                            <select x-model="modalEdit.category_id" class="w-full rounded border-slate-300 text-xs">
                                <option value="">Select Category</option>
                                <template x-for="cat in modalCategories()" :key="cat.id">
                                    <option :value="String(cat.id)" x-text="cat.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">FCR</label>
                            <select x-model="modalEdit.fcr" class="w-full rounded border-slate-300 text-xs">
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <div x-show="modalEdit.fcr === 'No'">
                            <label class="block font-semibold mb-1">FCR Down Reason</label>
                            <select x-model="modalEdit.fcr_down_reason_id" class="w-full rounded border-slate-300 text-xs">
                                <option value="">Select</option>
                                @foreach($fcrDownReasons as $fdr) <option value="{{ $fdr->id }}">{{ $fdr->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Gender</label>
                            <select x-model="modalEdit.gender" class="w-full rounded border-slate-300 text-xs">
                                @foreach($genders as $g) <option value="{{ $g }}">{{ $g }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Customer's Mood</label>
                            <select x-model="modalEdit.mood" class="w-full rounded border-slate-300 text-xs">
                                @foreach($moods as $m) <option value="{{ $m }}">{{ $m }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Operator Name</label>
                            <input type="text" x-model="modalEdit.operator_name" class="w-full rounded border-slate-300 text-xs">
                        </div>
                    </div>
                </div>
                @endif

                <!-- Inline Note / Remark -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Note / remark <span class="text-red-600">*</span></label>
                    <textarea
                        x-model="modalNote"
                        @paste="handlePaste($event, modalFiles)"
                        rows="3"
                        placeholder="Type your remark here (you can paste an image), then click an action below"
                        class="w-full rounded-lg border-slate-300 text-sm"
                    ></textarea>
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1 rounded border border-slate-300 bg-slate-50 text-xs font-semibold">
                            <span>Attach Files</span>
                            <input type="file" multiple class="hidden" @change="addFiles($event, modalFiles)">
                        </label>
                        <template x-for="(file, idx) in modalFiles" :key="idx">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-200 text-xs">
                                <span x-text="file.name"></span>
                                <button type="button" @click="modalFiles.splice(idx, 1)" class="text-red-600 font-bold">&times;</button>
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
                    <div class="flex flex-wrap gap-2">
                        <template x-if="modalCase.is_open">
                            <button type="button" @click="actOnCase('mark_solved')" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-md">Mark Solved</button>
                        </template>
                        <template x-if="modalCase.is_open">
                            <button type="button" @click="actOnCase('send_to_backend')" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-md">Send to Backend</button>
                        </template>
                        <template x-if="modalCase.is_open && !modalCase.is_urgent">
                            <button type="button" @click="actOnCase('escalate_urgent')" class="px-3.5 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-md">Escalate (Urgent)</button>
                        </template>
                        <template x-if="modalCase.can_reopen">
                            <button type="button" @click="actOnCase('reopen')" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-md">Reopen</button>
                        </template>
                    </div>
                    <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold rounded-md">
                        Close window
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function callEntryApp() {
            const allCats = @json($categories->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'call_type' => $c->call_type,
                'call_reason_id' => $c->call_reason_id,
            ]));

            const blankForm = () => ({
                customer_name: '',
                account_msisdn: '',
                service_type_id: '',
                call_type: '',
                channel: '',
                call_reason_id: '',
                category_id: '',
                fcr: '',
                fcr_down_reason_id: '',
                gender: '',
                mood: '',
                operator_name: '',
                status: '',
                remark: '',
            });

            return {
                allCats,
                lookup: { msisdn: '', ticket_id: '' },
                form: blankForm(),
                formFiles: [],
                catOpen: false,
                catSearch: '',
                submitting: false,
                successBanner: '',
                history: [],
                historyMeta: { current_page: 1, last_page: 1, total: 0 },
                sortCol: 'created_at',
                sortDir: 'desc',

                modalCase: null,
                modalLogs: [],
                modalNote: '',
                modalFiles: [],
                modalEdit: {},

                onTypeOrReasonChange() {
                    if (this.form.call_type !== 'Query Management') {
                        this.form.channel = '';
                    }
                    const valid = this.filteredCategories().some(c => String(c.id) === String(this.form.category_id));
                    if (!valid) this.form.category_id = '';
                },

                filteredCategories() {
                    if (!this.form.call_type || !this.form.call_reason_id) return [];
                    const q = this.catSearch.trim().toLowerCase();
                    return this.allCats.filter(c =>
                        c.call_type === this.form.call_type &&
                        String(c.call_reason_id) === String(this.form.call_reason_id) &&
                        (!q || c.name.toLowerCase().includes(q))
                    );
                },

                modalCategories() {
                    return this.allCats.filter(c =>
                        c.call_type === this.modalEdit.call_type &&
                        String(c.call_reason_id) === String(this.modalEdit.call_reason_id)
                    );
                },

                selectedCategoryName() {
                    const found = this.allCats.find(c => String(c.id) === String(this.form.category_id));
                    return found ? found.name : '';
                },

                addFiles(event, targetList) {
                    for (const file of event.target.files) {
                        if (file.size > 25 * 1024 * 1024) {
                            window.crmToast(`${file.name} exceeds 25MB limit`, 'error');
                            continue;
                        }
                        targetList.push(file);
                    }
                    event.target.value = '';
                },

                handlePaste(event, targetList) {
                    const items = event.clipboardData?.items || [];
                    for (const item of items) {
                        if (item.type.startsWith('image/')) {
                            const file = item.getAsFile();
                            if (file) {
                                const named = new File([file], `pasted-${Date.now()}.png`, { type: file.type });
                                targetList.push(named);
                                window.crmToast('Screenshot attached from clipboard');
                            }
                        }
                    }
                },

                sortBy(col) {
                    if (this.sortCol === col) {
                        this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        this.sortCol = col;
                        this.sortDir = 'desc';
                    }
                    this.runLookup(1);
                },

                async runLookup(page = 1) {
                    if (!this.lookup.msisdn.trim() && !this.lookup.ticket_id.trim()) {
                        window.crmToast('Please, Enter MSISDN or Ticket ID!', 'error');
                        return;
                    }
                    const params = new URLSearchParams({
                        msisdn: this.lookup.msisdn.trim(),
                        ticket_id: this.lookup.ticket_id.trim(),
                        sort_by: this.sortCol,
                        sort_dir: this.sortDir,
                        page,
                    });
                    const res = await fetch(@json(route('crm.entry.lookup')) + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        window.crmToast(data.message || 'Lookup failed', 'error');
                        return;
                    }
                    this.history = data.data;
                    this.historyMeta = data.meta;
                    if (data.prefill) {
                        this.form.customer_name = data.prefill.customer_name || '';
                        this.form.account_msisdn = data.prefill.account_msisdn || '';
                    }
                },

                async submitCall() {
                    const msisdn = this.lookup.msisdn.trim() || this.form.account_msisdn.trim();
                    const ticketId = this.lookup.ticket_id.trim();
                    if (!msisdn && !ticketId) {
                        window.crmToast('Please, Enter MSISDN or Ticket ID!', 'error');
                        return;
                    }

                    const required = [
                        ['service_type_id', 'Service Type'],
                        ['call_type', 'Call Type'],
                        ...(this.form.call_type === 'Query Management' ? [['channel', 'Channel']] : []),
                        ['call_reason_id', 'Call Reason'],
                        ['category_id', 'Category'],
                        ['fcr', 'FCR'],
                        ...(this.form.fcr === 'No' ? [['fcr_down_reason_id', 'FCR Down Reason']] : []),
                        ['gender', 'Gender'],
                        ['mood', "Customer's Mood"],
                        ['status', 'Status'],
                        ...(this.form.status === 'Not Solved' ? [['remark', 'Remarks / Comments']] : []),
                    ];

                    for (const [key, label] of required) {
                        if (!String(this.form[key] || '').trim()) {
                            window.crmToast(`Please, Select ${label}!`, 'error');
                            document.getElementById('f_' + key)?.focus();
                            return;
                        }
                    }

                    this.submitting = true;
                    const fd = new FormData();
                    fd.append('msisdn', this.lookup.msisdn.trim());
                    fd.append('ticket_id', ticketId);
                    for (const [k, val] of Object.entries(this.form)) {
                        if (val !== '') fd.append(k, val);
                    }
                    this.formFiles.forEach(f => fd.append('attachments[]', f));

                    const res = await fetch(@json(route('crm.entry.store')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    const data = await res.json();
                    this.submitting = false;

                    if (!res.ok) {
                        const err = data.message || Object.values(data.errors || {}).flat()[0] || 'Validation failed';
                        window.crmToast(err, 'error');
                        return;
                    }

                    this.successBanner = data.message;
                    this.form = blankForm();
                    this.formFiles = [];
                    this.lookup = { msisdn: '', ticket_id: '' };
                    this.history = [];
                    this.historyMeta = { current_page: 1, last_page: 1, total: 0 };
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                resetAll() {
                    this.form = blankForm();
                    this.formFiles = [];
                    this.lookup = { msisdn: '', ticket_id: '' };
                    this.history = [];
                    this.historyMeta = { current_page: 1, last_page: 1, total: 0 };
                },

                async openCase(id) {
                    const res = await fetch(`/crm/cases/${id}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return window.crmToast('Failed to load case', 'error');
                    const data = await res.json();
                    this.modalCase = data.case;
                    this.modalLogs = data.logs;
                    this.modalNote = '';
                    this.modalFiles = [];
                    this.modalEdit = {
                        service_type_id: String(data.case.service_type_id),
                        call_type: data.case.call_type,
                        channel: data.case.channel || '',
                        call_reason_id: String(data.case.call_reason_id),
                        category_id: String(data.case.category_id),
                        fcr: data.case.fcr,
                        fcr_down_reason_id: data.case.fcr_down_reason_id ? String(data.case.fcr_down_reason_id) : '',
                        gender: data.case.gender,
                        mood: data.case.mood,
                        operator_name: data.case.operator_name || '',
                    };
                },

                async actOnCase(action) {
                    if (!this.modalNote.trim()) {
                        window.crmToast('Please type a note / remark first', 'error');
                        return;
                    }

                    const fd = new FormData();
                    fd.append('action', action);
                    fd.append('remark', this.modalNote.trim());
                    fd.append('version', this.modalCase.version);

                    if (this.modalEdit.service_type_id) {
                        for (const [k, val] of Object.entries(this.modalEdit)) {
                            if (val !== '') fd.append(k, val);
                        }
                    }
                    this.modalFiles.forEach(f => fd.append('attachments[]', f));

                    const res = await fetch(`/crm/cases/${this.modalCase.id}/act`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    const data = await res.json();

                    if (!res.ok) {
                        window.crmToast(data.message || 'Action failed', 'error');
                        if (res.status === 409) {
                            await this.openCase(this.modalCase.id);
                        }
                        return;
                    }

                    window.crmToast(data.message);
                    if (action === 'escalate_urgent') {
                        await this.openCase(this.modalCase.id);
                    } else {
                        this.modalCase = null;
                    }
                    if (this.lookup.msisdn.trim() || this.lookup.ticket_id.trim()) {
                        await this.runLookup(this.historyMeta.current_page);
                    }
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
