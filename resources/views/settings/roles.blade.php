<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                Role & Permission Matrix
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Spatie Laravel-Permission Matrix & Mapping Hak Akses Pengguna</p>
        </div>
    </x-slot>

    <div class="space-y-8">
        <!-- Matrix Table -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Matriks Hak Akses Peran ({{ $roles->count() }} Roles &bull; {{ $permissions->count() }} Permissions)
                </h2>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                    RBAC Security
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Permission Name</th>
                            @foreach ($roles as $role)
                                <th class="py-3 px-4 text-center">{{ $role->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($permissions as $perm)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-2.5 px-4 font-mono font-bold text-sky-400 whitespace-nowrap">
                                    {{ $perm->name }}
                                </td>
                                @foreach ($roles as $role)
                                    <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                        @if ($role->hasPermissionTo($perm->name))
                                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 text-xs font-bold border border-emerald-500/30">
                                                &check;
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-800 text-slate-600 text-xs">
                                                &minus;
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Registered User Accounts -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Pengguna & Peran Terdaftar ({{ $users->count() }} Users)
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Name</th>
                            <th class="py-3 px-4">Email</th>
                            <th class="py-3 px-4">Division</th>
                            <th class="py-3 px-4">Position</th>
                            <th class="py-3 px-4">Assigned Role</th>
                            <th class="py-3 px-4">Active Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($users as $user)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 font-semibold text-slate-200">{{ $user->name }}</td>
                                <td class="py-3 px-4 font-mono text-slate-400">{{ $user->email }}</td>
                                <td class="py-3 px-4 text-slate-300">{{ $user->division }}</td>
                                <td class="py-3 px-4 text-slate-300">{{ $user->position }}</td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @foreach ($user->roles as $r)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-sky-500/15 text-sky-400 border border-sky-500/30">
                                            {{ $r->name }}
                                        </span>
                                    @endforeach
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                        Active
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
