<x-crm-layout title="Call Category Management">
    <div x-data="{ addOpen: false, editCat: null }" class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Call Category Management</h2>
                    <p class="text-xs text-slate-500">Categories are filtered in Call Entry by Call Type and Call Reason, and supply the Ticket Number prefix.</p>
                </div>
                <button type="button" @click="addOpen = true" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm">
                    + Add New Category
                </button>
            </div>

            <form method="GET" action="{{ route('crm.admin.categories') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Name / Prefix</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search..." class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Call Type</label>
                    <select name="call_type" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">All Call Types</option>
                        @foreach($callTypes as $ct)
                            <option value="{{ $ct }}" @selected(request('call_type') === $ct)>{{ $ct }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Call Reason</label>
                    <select name="call_reason_id" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">All Reasons</option>
                        @foreach($allReasons as $r)
                            <option value="{{ $r->id }}" @selected((string) request('call_reason_id') === (string) $r->id)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">All</option>
                        <option value="1" @selected(request('status') === '1')>Active</option>
                        <option value="0" @selected(request('status') === '0')>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-[#0F1E3D] text-white text-xs font-semibold rounded-xl">Search</button>
                    <a href="{{ route('crm.admin.categories') }}" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Clear</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Category Name</th>
                            <th class="px-4 py-3 text-left font-semibold">Prefix</th>
                            <th class="px-4 py-3 text-left font-semibold">Call Type</th>
                            <th class="px-4 py-3 text-left font-semibold">Call Reason</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($categories as $cat)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $cat->name }}</td>
                                <td class="px-4 py-3 font-mono font-bold text-blue-700">{{ $cat->prefix }}</td>
                                <td class="px-4 py-3">{{ $cat->call_type }}</td>
                                <td class="px-4 py-3">{{ $cat->callReason?->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $cat->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $cat->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        @click='editCat = {{ Js::from(["id" => $cat->id, "call_type" => $cat->call_type, "call_reason_id" => (string) $cat->call_reason_id, "name" => $cat->name, "prefix" => $cat->prefix, "is_active" => $cat->is_active ? "1" : "0"]) }}'
                                        class="px-3 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200"
                                    >Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No categories found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $categories->links() }}</div>
        </div>

        <!-- Add Modal -->
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-6" @click.outside="addOpen = false">
                <h3 class="text-base font-bold text-slate-900 mb-4">Add New Category</h3>
                <form method="POST" action="{{ route('crm.admin.categories.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Call Type <span class="text-rose-600">*</span></label>
                        <select name="call_type" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($callTypes as $ct) <option value="{{ $ct }}">{{ $ct }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Call Reason <span class="text-rose-600">*</span></label>
                        <select name="call_reason_id" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($reasons as $r) <option value="{{ $r->id }}">{{ $r->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Category Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Prefix (e.g. RD) <span class="text-rose-600">*</span></label>
                        <input type="text" name="prefix" required maxlength="10" class="w-full rounded-xl border-slate-200 text-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status</label>
                        <select name="is_active" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold">Add Category</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Modal -->
        <div x-show="editCat" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-6" @click.outside="editCat = null" x-if="editCat">
                <h3 class="text-base font-bold text-slate-900 mb-4">Edit Category</h3>
                <form method="POST" :action="'/crm/admin/categories/' + editCat?.id" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Call Type <span class="text-rose-600">*</span></label>
                        <select name="call_type" x-model="editCat.call_type" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($callTypes as $ct) <option value="{{ $ct }}">{{ $ct }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Call Reason <span class="text-rose-600">*</span></label>
                        <select name="call_reason_id" x-model="editCat.call_reason_id" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($allReasons as $r) <option value="{{ $r->id }}">{{ $r->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Category Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="name" x-model="editCat.name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Prefix <span class="text-rose-600">*</span></label>
                        <input type="text" name="prefix" x-model="editCat.prefix" required maxlength="10" class="w-full rounded-xl border-slate-200 text-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status</label>
                        <select name="is_active" x-model="editCat.is_active" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editCat = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-crm-layout>
