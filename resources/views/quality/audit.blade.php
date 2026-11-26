<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    Quality Assurance — Audit Trail & System Compliance Logs
                </h2>
                <p class="text-xs text-slate-300 mt-1">
                    Rekam jejak seluruh aktivitas perubahan data teknis, approval dokumen, dan riwayat sistem aviasi secara kronologis.
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Audit Logging Active (ISO/EASA/FAA Ready)
            </span>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Filter Card -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                <form action="{{ route('quality.audit') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cari Deskripsi / User</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kata kunci..." 
                                   class="w-full pl-9 pr-3 py-2 text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 placeholder:text-slate-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Filter Aksi</label>
                        <select name="action" class="w-full text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                            <option value="" class="text-slate-900 bg-white font-semibold">Semua Aksi</option>
                            @foreach($actions as $act)
                                <option value="{{ $act }}" class="text-slate-900 bg-white" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tabel Sasaran</label>
                        <select name="table" class="w-full text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                            <option value="" class="text-slate-900 bg-white font-semibold">Semua Modul / Tabel</option>
                            @foreach($targetTables as $tbl)
                                <option value="{{ $tbl }}" class="text-slate-900 bg-white" {{ request('table') === $tbl ? 'selected' : '' }}>{{ $tbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 py-2 px-4 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                            Terapkan Filter
                        </button>
                        @if(request()->hasAny(['search', 'action', 'table']))
                            <a href="{{ route('quality.audit') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-lg transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Audit Trail Table -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-4">Timestamp</th>
                                <th class="py-3 px-4">Operator / User</th>
                                <th class="py-3 px-4 text-center">Aksi</th>
                                <th class="py-3 px-4">Target Entitas</th>
                                <th class="py-3 px-4">Deskripsi Perubahan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($auditLogs as $log)
                                @php
                                    $actionLower = strtolower($log->action);
                                    $actionColor = 'bg-slate-100 text-slate-700';
                                    if(str_contains($actionLower, 'approve')) {
                                        $actionColor = 'bg-emerald-100 text-emerald-800 border border-emerald-300';
                                    } elseif(str_contains($actionLower, 'delete')) {
                                        $actionColor = 'bg-rose-100 text-rose-800 border border-rose-300';
                                    } elseif(str_contains($actionLower, 'create') || str_contains($actionLower, 'upload')) {
                                        $actionColor = 'bg-blue-100 text-blue-800 border border-blue-300';
                                    } elseif(str_contains($actionLower, 'update') || str_contains($actionLower, 'stock')) {
                                        $actionColor = 'bg-amber-100 text-amber-800 border border-amber-300';
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4 whitespace-nowrap font-mono text-slate-500 text-[11px]">
                                        {{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '-' }}
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-[10px]">
                                                {{ substr($log->user->name ?? 'SYS', 0, 2) }}
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-900">{{ $log->user->name ?? 'System Automated' }}</p>
                                                <p class="text-[10px] text-slate-400">{{ $log->user->division ?? 'System' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $actionColor }}">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="font-mono text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded text-[11px]">
                                            {{ $log->target_table }} #{{ $log->target_id ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-700 leading-relaxed max-w-md">
                                        {{ $log->description }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400">
                                        Belum ada riwayat audit log yang tercatat atau cocok dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($auditLogs->hasPages())
                    <div class="p-4 border-t border-slate-100 bg-slate-50">
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
