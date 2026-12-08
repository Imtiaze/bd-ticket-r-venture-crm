<x-crm-layout title="User Management">
    <div x-data="{ addOpen: false, editUser: null, pwUser: null }" class="space-y-5">
        <!-- Search & Filter Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">User Management</h2>
                    <p class="text-xs text-slate-500">Create CRM accounts, assign groups, and activate or deactivate users.</p>
                </div>
                <button type="button" @click="addOpen = true" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    + Add New User
                </button>
            </div>

            <form method="GET" action="{{ route('crm.admin.users') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Name</label>
                    <input type="text" name="name" value="{{ request('name') }}" placeholder="Search name..." class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Username</label>
                    <input type="text" name="username" value="{{ request('username') }}" placeholder="Search username..." class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Group</label>
                    <select name="group" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Groups</option>
                        @foreach($roles as $r)
                            <option value="{{ $r }}" @selected(request('group') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        <option value="1" @selected(request('status') === '1')>Active</option>
                        <option value="0" @selected(request('status') === '0')>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-[#0F1E3D] hover:bg-[#192F5C] text-white text-xs font-semibold rounded-xl">Search</button>
                    <a href="{{ route('crm.admin.users') }}" class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold rounded-xl">Clear</a>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Username</th>
                            <th class="px-4 py-3 text-left font-semibold">Name</th>
                            <th class="px-4 py-3 text-left font-semibold">Group</th>
                            <th class="px-4 py-3 text-left font-semibold">Email</th>
                            <th class="px-4 py-3 text-left font-semibold">Contact</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-left font-semibold">Presence</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $u)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $u->username }}</td>
                                <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700">{{ $u->primaryRoleName() }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 text-xs">{{ $u->email }}</td>
                                <td class="px-4 py-3 text-slate-600 text-xs">{{ $u->contact ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $u->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if($u->primaryRoleName() === 'Agent')
                                        <span class="text-xs font-semibold {{ $u->is_online ? 'text-emerald-600' : 'text-slate-400' }}">
                                            {{ $u->is_online ? '● Online' : '○ Offline' }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button
                                        type="button"
                                        @click='editUser = {{ Js::from(["id" => $u->id, "username" => $u->username, "first_name" => $u->first_name, "last_name" => $u->last_name, "email" => $u->email, "contact" => $u->contact, "role" => $u->primaryRoleName(), "is_active" => $u->is_active ? "1" : "0"]) }}'
                                        class="px-3 py-1 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800"
                                    >Edit</button>
                                    <button
                                        type="button"
                                        @click='pwUser = {{ Js::from(["id" => $u->id, "username" => $u->username]) }}'
                                        class="px-3 py-1 text-xs font-semibold rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800"
                                    >Reset PW</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $users->links() }}</div>
        </div>

        <!-- Add User Modal -->
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg p-6" @click.outside="addOpen = false">
                <h3 class="text-base font-bold text-slate-900 mb-4">Add New User</h3>
                <form method="POST" action="{{ route('crm.admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Group <span class="text-rose-600">*</span></label>
                        <select name="role" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($roles as $r) <option value="{{ $r }}">{{ $r }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status <span class="text-rose-600">*</span></label>
                        <select name="is_active" required class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">First Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="first_name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Last Name</label>
                        <input type="text" name="last_name" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Username <span class="text-rose-600">*</span></label>
                        <input type="text" name="username" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Contact</label>
                        <input type="text" name="contact" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Email Address</label>
                        <input type="email" name="email" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Password <span class="text-rose-600">*</span></label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Confirm Password <span class="text-rose-600">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold">Create User</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div x-show="editUser" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg p-6" @click.outside="editUser = null" x-if="editUser">
                <h3 class="text-base font-bold text-slate-900 mb-4">Edit Profile (<span x-text="editUser?.username"></span>)</h3>
                <form method="POST" :action="'/crm/admin/users/' + editUser?.id" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Group <span class="text-rose-600">*</span></label>
                        <select name="role" x-model="editUser.role" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach($roles as $r) <option value="{{ $r }}">{{ $r }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status <span class="text-rose-600">*</span></label>
                        <select name="is_active" x-model="editUser.is_active" required class="w-full rounded-xl border-slate-200 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">First Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="first_name" x-model="editUser.first_name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Last Name</label>
                        <input type="text" name="last_name" x-model="editUser.last_name" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Email <span class="text-rose-600">*</span></label>
                        <input type="email" name="email" x-model="editUser.email" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Contact</label>
                        <input type="text" name="contact" x-model="editUser.contact" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3">
                        <button type="button" @click="editUser = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div x-show="pwUser" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-6" @click.outside="pwUser = null" x-if="pwUser">
                <h3 class="text-base font-bold text-slate-900 mb-4">Reset Password (<span x-text="pwUser?.username"></span>)</h3>
                <form method="POST" :action="'/crm/admin/users/' + pwUser?.id + '/reset-password'" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">New Password <span class="text-rose-600">*</span></label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Confirm Password <span class="text-rose-600">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="pwUser = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-crm-layout>
