<x-crm-layout title="User Group Management">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">User Group Management (Menu Access Matrix)</h2>
                <p class="text-xs text-slate-500">Changes apply immediately to every user in that group. Administrative Setup stays with Admin, and every group keeps at least one menu.</p>
            </div>
            <form method="POST" action="{{ route('crm.admin.groups.reset') }}" onsubmit="return confirm('Reset all group menus to defaults?')">
                @csrf
                <button type="submit" class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold rounded-xl">
                    Reset to Default
                </button>
            </form>
        </div>

        <form method="POST" action="{{ route('crm.admin.groups.update') }}">
            @csrf
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Menu / Module</th>
                            @foreach($roles as $role)
                                <th class="px-4 py-3 text-center font-semibold">{{ $role }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($allMenus as $menuKey => $label)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $label }}</td>
                                @foreach($roles as $role)
                                    @php
                                        $checked = in_array($menuKey, $matrix[$role] ?? [], true);
                                        $locked = $menuKey === 'admin' && $role === 'Admin';
                                    @endphp
                                    <td class="px-4 py-3 text-center">
                                        <input
                                            type="checkbox"
                                            name="menus[{{ $role }}][]"
                                            value="{{ $menuKey }}"
                                            @checked($checked)
                                            @disabled($locked)
                                            class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                        >
                                        @if($locked)
                                            <input type="hidden" name="menus[Admin][]" value="admin">
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Save Menu Permissions
                </button>
            </div>
        </form>
    </div>
</x-crm-layout>
