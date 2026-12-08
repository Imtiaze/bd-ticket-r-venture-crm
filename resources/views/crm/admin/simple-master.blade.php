<x-crm-layout :title="$title">
    <div x-data="{ editItem: null }" class="space-y-5">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-slate-900">{{ $title }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Search -->
                <form method="GET" action="{{ route($indexRoute) }}" class="flex gap-2 items-center">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search {{ $entityLabel }}..." class="flex-1 rounded-md border-slate-300 text-sm">
                    <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm font-semibold rounded-md">Search</button>
                    <a href="{{ route($indexRoute) }}" class="px-3 py-2 border border-slate-300 rounded-md text-sm font-semibold">Clear</a>
                </form>

                <!-- Add New -->
                <form method="POST" action="{{ route($storeRoute) }}" class="flex gap-2 items-center">
                    @csrf
                    <input type="text" name="name" required placeholder="New {{ $entityLabel }} name..." class="flex-1 rounded-md border-slate-300 text-sm">
                    <select name="is_active" class="rounded-md border-slate-300 text-sm">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-md">+ Add</button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Name</th>
                        <th class="px-4 py-3 text-left font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-50">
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
                                    class="px-3 py-1 text-xs font-semibold rounded bg-slate-100 hover:bg-slate-200"
                                >Edit</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-slate-200">{{ $items->links() }}</div>
        </div>

        <!-- Edit Modal -->
        <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6" @click.outside="editItem = null" x-if="editItem">
                <h3 class="text-lg font-bold mb-4">Edit {{ $entityLabel }}</h3>
                <form method="POST" :action="editItem?.url" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Name <span class="text-red-600">*</span></label>
                        <input type="text" name="name" x-model="editItem.name" required class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status</label>
                        <select name="is_active" x-model="editItem.is_active" class="w-full rounded-md border-slate-300 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editItem = null" class="px-4 py-2 border border-slate-300 rounded-md text-sm font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-md text-sm font-semibold">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-crm-layout>
