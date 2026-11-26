<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    System Administration — Dynamic Role & Permission Matrix
                </h2>
                <p class="text-xs text-slate-300 mt-1">
                    Kelola hak akses berbasis Role-Based Access Control (RBAC) dengan Spatie Permission dan delegasi wewenang personel.
                </p>
            </div>
            <button @click="$dispatch('open-modal', 'add-role-modal')" 
                    class="inline-flex items-center gap-2 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buat Role Baru
            </button>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            @if(session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 text-sm rounded shadow-sm flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- 1. PERMISSION MATRIX TABLE -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <h3 class="font-bold text-slate-800 text-base">Tabel Matriks Hak Akses (Permissions by Role)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Centang permission yang diizinkan untuk masing-masing role, lalu klik "Simpan Matriks".</p>
                    </div>
                </div>

                <form action="{{ route('settings.roles.matrix') }}" method="POST">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-slate-600 font-bold uppercase tracking-wider">
                                <tr>
                                    <th class="py-3 px-4 text-left w-64 bg-slate-100 sticky left-0 z-10">Permission Name</th>
                                    @foreach($roles as $role)
                                        <th class="py-3 px-4 text-center">
                                            <span class="inline-block px-2.5 py-1 rounded bg-slate-200 text-slate-800 font-black">
                                                {{ $role->name }}
                                            </span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @foreach($permissions as $perm)
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-2.5 px-4 font-mono font-medium text-slate-900 bg-slate-50/50 sticky left-0 z-10 border-r border-slate-100">
                                            {{ $perm->name }}
                                        </td>
                                        @foreach($roles as $role)
                                            <td class="py-2.5 px-4 text-center">
                                                <input type="checkbox" 
                                                       name="permissions[{{ $role->id }}][]" 
                                                       value="{{ $perm->name }}"
                                                       {{ $role->hasPermissionTo($perm->name) ? 'checked' : '' }}
                                                       class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 transition">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-lg shadow-sm transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Simpan Matriks Permission
                        </button>
                    </div>
                </form>
            </div>

            <!-- 2. USER ROLE ASSIGNMENT SECTION -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800 text-base">Penugasan Role Pengguna (User Role Assignment)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ubah dan tetapkan role utama bagi setiap personel terdaftar.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Nama Lengkap</th>
                                <th class="py-3 px-4">Email</th>
                                <th class="py-3 px-4">Divisi & Jabatan</th>
                                <th class="py-3 px-4">Role Aktif Saat Ini</th>
                                <th class="py-3 px-4 text-right">Ubah Role</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($users as $user)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4 font-bold text-slate-900 flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold text-[10px]">
                                            {{ substr($user->name, 0, 2) }}
                                        </div>
                                        <span>{{ $user->name }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-500 font-mono">{{ $user->email }}</td>
                                    <td class="py-3 px-4">
                                        <span class="font-medium text-slate-800">{{ $user->division }}</span>
                                        <span class="text-slate-400 text-[11px] block">{{ $user->position }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @foreach($user->roles as $userRole)
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                                {{ $userRole->name }}
                                            </span>
                                        @endforeach
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <form action="{{ route('settings.users.role', $user) }}" method="POST" class="inline-flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="role" class="text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-2 py-1 focus:ring-1 focus:ring-blue-500">
                                                @foreach($roles as $r)
                                                    <option value="{{ $r->name }}" class="text-slate-900 bg-white" {{ $user->hasRole($r->name) ? 'selected' : '' }}>
                                                        {{ $r->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded text-xs font-semibold transition">
                                                Update
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- MODAL TAMBAH ROLE BARU -->
        <x-modal name="add-role-modal" focusable>
            <form action="{{ route('settings.roles.store') }}" method="POST" class="p-6">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800 text-base">Buat Role Baru</h3>
                    <button type="button" @click="$dispatch('close')" class="text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Role *</label>
                        <input type="text" name="name" required placeholder="Contoh: Auditor, Inspector, Lead Engineer" 
                               class="w-full text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500">
                        <p class="text-[11px] text-slate-400 mt-1">Nama role akan langsung aktif di tabel matriks permission di atas.</p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" @click="$dispatch('close')" 
                            class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-200 rounded-lg">Batal</button>
                    <button type="submit" 
                            class="px-5 py-2 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-700 text-white rounded-lg shadow-sm">
                        Simpan Role
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
