<x-crm-layout title="User Group Management">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">User Group Management (Menu Access Matrix)</h2>
                <p class="text-xs text-slate-500">Changes apply immediately to every user in that group. Administrative Setup stays with Admin, and every group keeps at least one menu.</p>
            </div>
            <form method="POST" action="{{ route('crm.admin.groups.reset') }}" onsubmit="return confirm('Reset all group menus to defaults?')">
                @csrf
                <button type="submit" class="px-4 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold rounded-md">
                    Reset to Default
                </button>
            </form>
        </div>

        <form method="POST" action="{{ route('crm.admin.groups.update') }}">
            @csrf
            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Menu / Module</th>
                            @foreach($roles as $role)
                                <th class="px-4 py-3 text-center font-semibold">{{ $role }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($allMenus as $menuKey => $label)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $label }}</td>
                                @foreach($roles as $role)
                                    @php
                                        $checked = in_array($menuKey, $matrix[$role] ?? [], true);
                                        $locked = $menuKey === 'admin' && $role === 'Admin';
                                    @endphp
                                    <td class="px-4 py-2.5 text-center">
                                        <input
                                            type="checkbox"
                                            name="menus[{{ $role }}][]"
                                            value="{{ $menuKey }}"
                                            @checked($checked)
                                            @disabled($locked)
                                            class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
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

            <div class="mt-4 flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg">
                    Save Menu Permissions
                </button>
            </div>
        </form>
    </div>
</x-crm-layout>
