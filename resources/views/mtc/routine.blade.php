<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" />
                </svg>
                Maintenance Rutin Execution & Job Cards
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Eksekusi Job Cards Teknisi, Sign-Off Pekerjaan, dan Verifikasi Inspektur Mutu</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                    Daftar Eksekusi Job Card Perawatan ({{ $jobCards->count() }} Tasks)
                </h2>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                    Pilar MTC
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">JC Number</th>
                            <th class="py-3 px-4">Work Package</th>
                            <th class="py-3 px-4">Target Aircraft</th>
                            <th class="py-3 px-4">ATA</th>
                            <th class="py-3 px-4">Task Description</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Completed By</th>
                            <th class="py-3 px-4">Inspected By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($jobCards as $jc)
                            <tr class="hover:bg-slate-800/50 transition">
                                <td class="py-3 px-4 font-mono font-bold text-sky-400 whitespace-nowrap">
                                    {{ $jc->jc_number }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-400 whitespace-nowrap">
                                    {{ $jc->workPackage->wp_number ?? '-' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-sky-300">
                                    {{ $jc->workPackage->aircraft->registration_number ?? '-' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-slate-300">
                                    ATA {{ $jc->ataChapter->chapter_code ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-200 font-medium">
                                    {{ $jc->task_title }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                        @if($jc->status === 'Completed' || $jc->status === 'Inspected') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                        @elseif($jc->status === 'In Progress') bg-sky-500/15 text-sky-400 border border-sky-500/30
                                        @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                        {{ $jc->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-300 whitespace-nowrap">
                                    {{ $jc->completedBy->name ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300 whitespace-nowrap">
                                    {{ $jc->inspectedBy->name ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada Job Card terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
