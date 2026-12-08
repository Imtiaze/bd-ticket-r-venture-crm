<x-crm-layout :title="$title">
    <div x-data="{ editItem: null }" class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
                <p class="text-xs text-slate-500">Manage active and inactive {{ strtolower($entityLabel) }} options.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <form method="GET" action="{{ route($indexRoute) }}" class="flex gap-2 items-center">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search {{ $entityLabel }}..." class="flex-1 rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <button type="submit" class="px-4 py-2 bg-[#0F1E3D] text-white text-xs font-semibold rounded-xl">Search</button>
                    <a href="{{ route($indexRoute) }}" class="px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Clear</a>
                </form>

                <form method="POST" action="{{ route($storeRoute) }}" class="flex gap-2 items-center">
                    @csrf
                    <input type="text" name="name" required placeholder="New {{ $entityLabel }} name..." class="flex-1 rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <select name="is_active" class="rounded-xl border-slate-200 text-sm">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl">+ Add</button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Name</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        type="button"
                                        @click='editItem = {{ Js::from(["id" => $item->id, "name" => $item->name, "is_active" => $item->is_active ? "1" : "0", "url" => route($updateRoute, $item->id)]) }}'
                                        class="px-3 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200"
                                    >Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">No records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $items->links() }}</div>
        </div>

        <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-6" @click.outside="editItem = null" x-if="editItem">
                <h3 class="text-base font-bold text-slate-900 mb-4">Edit {{ $entityLabel }}</h3>
                <form method="POST" :action="editItem?.url" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="name" x-model="editItem.name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status</label>
                        <select name="is_active" x-model="editItem.is_active" class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editItem = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-crm-layout>
