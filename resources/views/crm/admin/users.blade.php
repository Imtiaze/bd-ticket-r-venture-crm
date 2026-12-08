<x-crm-layout title="User Management">
    <div x-data="{ addOpen: false, editUser: null, pwUser: null }" class="space-y-5">
        <!-- Search & Filter Card -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-lg font-bold text-slate-900">User Management</h2>
                <button type="button" @click="addOpen = true" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg">
                    + Add New User
                </button>
            </div>

            <form method="GET" action="{{ route('crm.admin.users') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Name</label>
                    <input type="text" name="name" value="{{ request('name') }}" placeholder="Search name..." class="w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Username</label>
                    <input type="text" name="username" value="{{ request('username') }}" placeholder="Search username..." class="w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Group</label>
                    <select name="group" class="w-full rounded-md border-slate-300 text-sm">
                        <option value="">All Groups</option>
                        @foreach($roles as $r)
                            <option value="{{ $r }}" @selected(request('group') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-md border-slate-300 text-sm">
                        <option value="">All</option>
                        <option value="1" @selected(request('status') === '1')>Active</option>
                        <option value="0" @selected(request('status') === '0')>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-md">Search</button>
                    <a href="{{ route('crm.admin.users') }}" class="px-4 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold rounded-md">Clear</a>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-800 text-white">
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
                <tbody class="divide-y divide-slate-200">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $u->username }}</td>
                            <td class="px-4 py-3">{{ $u->name }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-800">{{ $u->primaryRoleName() }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->email }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->contact ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if($u->primaryRoleName() === 'Agent')
                                    <span class="text-xs font-semibold {{ $u->is_online ? 'text-emerald-700' : 'text-slate-400' }}">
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
                                    class="px-2.5 py-1 text-xs font-semibold rounded bg-slate-100 hover:bg-slate-200 text-slate-800"
                                >Edit Profile</button>
                                <button
                                    type="button"
                                    @click='pwUser = {{ Js::from(["id" => $u->id, "username" => $u->username]) }}'
                                    class="px-2.5 py-1 text-xs font-semibold rounded bg-amber-100 hover:bg-amber-200 text-amber-900"
                                >Reset Password</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-slate-200">{{ $users->links() }}</div>
        </div>

        <!-- Add User Modal -->
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6" @click.outside="addOpen = false">
                <h3 class="text-lg font-bold mb-4">Add New User</h3>
                <form method="POST" action="{{ route('crm.admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Group <span class="text-red-600">*</span></label>
                        <select name="role" required class="w-full rounded-md border-slate-300 text-sm">
                            @foreach($roles as $r) <option value="{{ $r }}">{{ $r }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status <span class="text-red-600">*</span></label>
                        <select name="is_active" required class="w-full rounded-md border-slate-300 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">First Name <span class="text-red-600">*</span></label>
                        <input type="text" name="first_name" required class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Last Name</label>
                        <input type="text" name="last_name" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Username <span class="text-red-600">*</span></label>
                        <input type="text" name="username" required class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Contact</label>
                        <input type="text" name="contact" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Email Address</label>
                        <input type="email" name="email" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Password <span class="text-red-600">*</span></label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Confirm Password <span class="text-red-600">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 border border-slate-300 rounded-md text-sm font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-md text-sm font-semibold">Create User</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit User Modal -->
        <div x-show="editUser" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6" @click.outside="editUser = null" x-if="editUser">
                <h3 class="text-lg font-bold mb-4">Edit Profile (<span x-text="editUser?.username"></span>)</h3>
                <form method="POST" :action="'/crm/admin/users/' + editUser?.id" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Group <span class="text-red-600">*</span></label>
                        <select name="role" x-model="editUser.role" required class="w-full rounded-md border-slate-300 text-sm">
                            @foreach($roles as $r) <option value="{{ $r }}">{{ $r }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status <span class="text-red-600">*</span></label>
                        <select name="is_active" x-model="editUser.is_active" required class="w-full rounded-md border-slate-300 text-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">First Name <span class="text-red-600">*</span></label>
                        <input type="text" name="first_name" x-model="editUser.first_name" required class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Last Name</label>
                        <input type="text" name="last_name" x-model="editUser.last_name" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Email <span class="text-red-600">*</span></label>
                        <input type="email" name="email" x-model="editUser.email" required class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Contact</label>
                        <input type="text" name="contact" x-model="editUser.contact" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2 pt-3">
                        <button type="button" @click="editUser = null" class="px-4 py-2 border border-slate-300 rounded-md text-sm font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-md text-sm font-semibold">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div x-show="pwUser" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6" @click.outside="pwUser = null" x-if="pwUser">
                <h3 class="text-lg font-bold mb-4">Reset Password (<span x-text="pwUser?.username"></span>)</h3>
                <form method="POST" :action="'/crm/admin/users/' + pwUser?.id + '/reset-password'" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">New Password <span class="text-red-600">*</span></label>
                        <input type="password" name="password" required minlength="6" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Confirm Password <span class="text-red-600">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="pwUser = null" class="px-4 py-2 border border-slate-300 rounded-md text-sm font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-md text-sm font-semibold">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-crm-layout>
