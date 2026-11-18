<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Work Package & Maintenance Planning
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Perencanaan Paket Perawatan, Penjadwalan Job Cards, dan Estimasi Durasi Perawatan</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @forelse ($workPackages as $wp)
            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-amber-500/10 text-amber-300 border border-amber-500/30">
                            {{ $wp->wp_number }}
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-white">{{ $wp->title }}</h2>
                            <p class="text-xs text-slate-400">
                                Target Pesawat: <strong class="text-sky-400 font-mono">{{ $wp->aircraft->registration_number ?? '-' }}</strong> &bull;
                                Dibuat oleh: {{ $wp->createdBy->name ?? 'Planning Officer' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Progress</span>
                            <span class="text-xl font-black text-amber-400 font-mono">{{ $wp->progress_percentage }}%</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                            @if($wp->status === 'Completed') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                            @elseif($wp->status === 'In Progress') bg-amber-500/15 text-amber-400 border border-amber-500/30
                            @elseif($wp->status === 'Open') bg-sky-500/15 text-sky-400 border border-sky-500/30
                            @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                            {{ $wp->status }}
                        </span>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div>
                    <div class="w-full h-2 rounded-full bg-slate-950 border border-slate-800 overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-emerald-500 transition-all duration-300"
                             style="width: {{ $wp->progress_percentage }}%;"></div>
                    </div>
                </div>

                <!-- Job Cards Table -->
                <div class="pt-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block mb-2">
                        Daftar Job Cards ({{ $wp->jobCards->count() }} Tasks)
                    </span>
                    <div class="overflow-x-auto rounded-xl border border-slate-800/80">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                                <tr>
                                    <th class="py-2.5 px-3">JC Number</th>
                                    <th class="py-2.5 px-3">ATA</th>
                                    <th class="py-2.5 px-3">Task Title</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3">Completed At</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/80 font-mono">
                                @foreach ($wp->jobCards as $jc)
                                    <tr class="hover:bg-slate-800/40">
                                        <td class="py-2 px-3 text-sky-400 font-bold whitespace-nowrap">{{ $jc->jc_number }}</td>
                                        <td class="py-2 px-3 text-slate-400 whitespace-nowrap">ATA {{ $jc->ataChapter->chapter_code ?? '-' }}</td>
                                        <td class="py-2 px-3 font-sans text-slate-200">{{ $jc->task_title }}</td>
                                        <td class="py-2 px-3 whitespace-nowrap font-sans">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                                @if($jc->status === 'Completed' || $jc->status === 'Inspected') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                                @elseif($jc->status === 'In Progress') bg-sky-500/15 text-sky-400 border border-sky-500/30
                                                @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                                {{ $jc->status }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400 text-[11px] whitespace-nowrap">
                                            {{ $jc->completed_at ? $jc->completed_at->format('Y-m-d H:i') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 rounded-2xl bg-slate-900 border border-slate-800 text-center text-slate-400 text-xs">
                Belum ada Work Package terdaftar.
            </div>
        @endforelse
    </div>
</x-app-layout>
