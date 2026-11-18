<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Audit Trail & System Activity Logs
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Jejak Rekam Aktivitas Transaksional, Perubahan Data, dan Audit Kelaikan Udara</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Kronologi Audit Log ({{ $auditLogs->total() }} Log Entries)
                </h2>
                <span class="text-xs text-slate-400 font-mono">Immutable Compliance Log</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Timestamp</th>
                            <th class="py-3 px-4">Actor / User</th>
                            <th class="py-3 px-4">Action</th>
                            <th class="py-3 px-4">Target Table</th>
                            <th class="py-3 px-4">Target ID</th>
                            <th class="py-3 px-4">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 font-mono">
                        @forelse ($auditLogs as $log)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 whitespace-nowrap text-slate-400 text-[11px]">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="py-3 px-4 font-sans text-slate-200 whitespace-nowrap">
                                    {{ $log->user->name ?? 'System Process' }}
                                    @if ($log->user)
                                        <span class="text-[10px] text-slate-500 block font-mono">({{ $log->user->division }})</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-sky-300 border border-slate-700">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-purple-400 whitespace-nowrap">
                                    {{ $log->target_table }}
                                </td>
                                <td class="py-3 px-4 text-slate-400">
                                    #{{ $log->target_id ?? '-' }}
                                </td>
                                <td class="py-3 px-4 font-sans text-slate-300">
                                    {{ $log->description }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 font-sans text-xs">
                                    Belum ada log audit tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($auditLogs->hasPages())
                <div class="p-4 border-t border-slate-800">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
