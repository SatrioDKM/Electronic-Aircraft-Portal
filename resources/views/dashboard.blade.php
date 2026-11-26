<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-sky-500 animate-ping"></span>
                    Operational Airworthiness Dashboard
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Real-time aircraft readiness, active maintenance progress, and component health alerts</p>
            </div>
            <div class="hidden sm:flex items-center gap-2 text-xs text-slate-400">
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-700/60 font-mono text-sky-400">
                    UTC {{ now()->format('Y-m-d H:i') }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-8">

        <!-- 1. Aircraft Readiness Cards -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    Aircraft Fleet Readiness
                </h2>
                <a href="{{ route('engineering.aircrafts') }}" class="text-xs text-sky-400 hover:text-sky-300 transition flex items-center gap-1">
                    <span>Manage Fleet</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($aircrafts as $aircraft)
                    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 relative overflow-hidden shadow-xl hover:border-slate-700 transition">
                        <!-- Background Glow Accent -->
                        @if ($aircraft->status === 'Serviceable')
                            <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
                        @elseif ($aircraft->status === 'Under Maintenance')
                            <div class="absolute top-0 right-0 w-32 h-32 bg-amber-500/10 rounded-full blur-2xl pointer-events-none"></div>
                        @else
                            <div class="absolute top-0 right-0 w-32 h-32 bg-rose-500/10 rounded-full blur-2xl pointer-events-none"></div>
                        @endif

                        <div class="flex items-start justify-between">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <h3 class="text-2xl font-black text-white tracking-wider font-mono">
                                        {{ $aircraft->registration_number }}
                                    </h3>
                                    <!-- Badge Status -->
                                    @if ($aircraft->status === 'Serviceable')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5"></span>
                                            Serviceable
                                        </span>
                                    @elseif ($aircraft->status === 'Under Maintenance')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                                            Under Maintenance
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5"></span>
                                            AOG
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-400 mt-1">
                                    {{ $aircraft->aircraftType->manufacturer->name ?? 'Manufacturer' }} &bull;
                                    <span class="text-slate-200 font-semibold">{{ $aircraft->aircraftType->name ?? 'Model' }}</span>
                                    <span class="text-slate-500 ml-1.5 font-mono">(MSN: {{ $aircraft->msn }})</span>
                                </p>
                            </div>

                            <div class="w-10 h-10 rounded-xl bg-slate-800/80 border border-slate-700/50 flex items-center justify-center text-slate-400">
                                <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                </svg>
                            </div>
                        </div>

                        <!-- FH & FC Metrics -->
                        <div class="grid grid-cols-2 gap-3 mt-6 pt-4 border-t border-slate-800">
                            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Total Flight Hours (FH)</span>
                                <span class="text-xl font-bold font-mono text-sky-300">
                                    {{ number_format($aircraft->total_fh, 2) }} <span class="text-xs font-sans text-slate-500">Hours</span>
                                </span>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Total Flight Cycles (FC)</span>
                                <span class="text-xl font-bold font-mono text-purple-300">
                                    {{ number_format($aircraft->total_fc) }} <span class="text-xs font-sans text-slate-500">Cycles</span>
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <span class="text-slate-400">Komponen: <strong class="text-slate-200">{{ $aircraft->parts->count() }} item terdaftar</strong></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('engineering.components', ['aircraft_id' => $aircraft->id]) }}" class="px-2.5 py-1 text-xs text-slate-400 hover:text-white rounded bg-slate-800/60 border border-slate-700/60 transition">
                                    Tabel
                                </a>
                                <a href="{{ route('engineering.aircrafts.show', $aircraft) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-500/20 hover:bg-sky-500/30 text-sky-300 font-semibold text-xs border border-sky-500/40 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    Buku Teknis
                                </a>
                                <a href="{{ route('engineering.aircrafts.documents', $aircraft) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 font-semibold text-xs border border-emerald-500/40 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                                    Arsip Dokumen
                                </a>
                                @can('view_planning')
                                    <a href="{{ route('engineering.aircrafts.planning', $aircraft) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 font-semibold text-xs border border-amber-500/40 transition">
                                        Workspace Planning
                                    </a>
                                @endcan
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 2. Active Maintenance Progress -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Active Maintenance Progress
                </h2>
                <a href="{{ route('planning.work_packages') }}" class="text-xs text-sky-400 hover:text-sky-300 transition flex items-center gap-1">
                    <span>All Work Packages</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            @if ($activeWorkPackage)
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl relative overflow-hidden">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-amber-500/10 text-amber-300 border border-amber-500/30">
                                    {{ $activeWorkPackage->wp_number }}
                                </span>
                                <h3 class="text-lg font-bold text-white">
                                    {{ $activeWorkPackage->title }}
                                </h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-slate-800 text-slate-300 border border-slate-700">
                                    Target: {{ $activeWorkPackage->aircraft->registration_number ?? 'Aircraft' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">
                                Schedule: {{ $activeWorkPackage->planned_start->format('d M Y') }} &mdash; {{ $activeWorkPackage->planned_end->format('d M Y') }}
                            </p>
                        </div>

                        <!-- Progress Value Display -->
                        <div class="text-right">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Overall Completion</span>
                            <span class="text-3xl font-black text-amber-400 font-mono">
                                {{ $activeWorkPackage->progress_percentage }}%
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar Visual -->
                    <div class="mt-4">
                        <div class="w-full h-3 rounded-full bg-slate-950 border border-slate-800 overflow-hidden p-0.5">
                            <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-emerald-500 transition-all duration-500 shadow-md shadow-amber-500/20"
                                 style="width: {{ $activeWorkPackage->progress_percentage }}%;"></div>
                        </div>
                    </div>

                    <!-- Job Cards Breakdown -->
                    <div class="mt-6 pt-4 border-t border-slate-800">
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-3">
                            Job Cards Execution Status ({{ $activeWorkPackage->jobCards->count() }} Total Tasks)
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach ($activeWorkPackage->jobCards as $jc)
                                <div class="p-2.5 rounded-xl bg-slate-950/60 border border-slate-800 flex items-center justify-between text-xs">
                                    <div class="truncate mr-2">
                                        <span class="font-mono text-slate-400 block text-[10px]">{{ $jc->jc_number }}</span>
                                        <span class="text-slate-200 truncate block font-medium">{{ $jc->task_title }}</span>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded text-[10px] font-semibold
                                        @if($jc->status === 'Completed' || $jc->status === 'Inspected') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                        @elseif($jc->status === 'In Progress') bg-sky-500/15 text-sky-400 border border-sky-500/30
                                        @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                        {{ $jc->status }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 text-center text-slate-400 text-sm">
                    No active maintenance work packages at this moment.
                </div>
            @endif
        </section>

        <!-- 3. Component Alerts (FH / FC / Expiry) -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Component Airworthiness Alerts
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Critical & Warning threshold alerts for installed aircraft components</p>
                </div>
                <a href="{{ route('engineering.components') }}" class="text-xs text-sky-400 hover:text-sky-300 transition flex items-center gap-1">
                    <span>View Component Status Matrix</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                            <tr>
                                <th class="py-3 px-4">Severity</th>
                                <th class="py-3 px-4">Aircraft</th>
                                <th class="py-3 px-4">Part Number & Name</th>
                                <th class="py-3 px-4">Serial No.</th>
                                <th class="py-3 px-4">ATA</th>
                                <th class="py-3 px-4">Remaining Life / Expiry</th>
                                <th class="py-3 px-4">Alert Trigger Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($alertParts as $part)
                                <tr class="hover:bg-slate-800/50 transition">
                                    <!-- Severity Badge -->
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if ($part->alert_level === 'Critical')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 animate-pulse">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5"></span>
                                                CRITICAL
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                                                WARNING
                                            </span>
                                        @endif
                                    </td>
                                    <!-- Aircraft Tail -->
                                    <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-slate-200">
                                        {{ $part->aircraft->registration_number ?? 'Spare' }}
                                    </td>
                                    <!-- Part Info -->
                                    <td class="py-3 px-4">
                                        <div class="font-mono font-semibold text-sky-400">{{ $part->part_number }}</div>
                                        <div class="text-slate-300 font-medium">{{ $part->name }}</div>
                                    </td>
                                    <!-- SN -->
                                    <td class="py-3 px-4 whitespace-nowrap font-mono text-slate-400">
                                        {{ $part->serial_number }}
                                    </td>
                                    <!-- ATA -->
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-800 font-mono text-slate-300">
                                            {{ $part->ataChapter->chapter_code ?? '-' }}
                                        </span>
                                    </td>
                                    <!-- Remaining Life Breakdown -->
                                    <td class="py-3 px-4 whitespace-nowrap font-mono">
                                        @if ($part->remaining_fh !== null)
                                            <div class="text-slate-200">
                                                FH Left: <span class="{{ $part->remaining_fh <= 10 ? 'text-rose-400 font-bold' : ($part->remaining_fh <= 50 ? 'text-amber-400' : 'text-slate-300') }}">{{ $part->remaining_fh }}</span> / {{ $part->limit_fh }}
                                            </div>
                                        @endif
                                        @if ($part->remaining_fc !== null)
                                            <div class="text-slate-200">
                                                FC Left: <span class="{{ $part->remaining_fc <= 5 ? 'text-rose-400 font-bold' : ($part->remaining_fc <= 20 ? 'text-amber-400' : 'text-slate-300') }}">{{ $part->remaining_fc }}</span> / {{ $part->limit_fc }}
                                            </div>
                                        @endif
                                        @if ($part->expiry_date !== null)
                                            <div class="text-slate-200">
                                                Exp: <span class="{{ $part->remaining_days <= 7 ? 'text-rose-400 font-bold' : ($part->remaining_days <= 30 ? 'text-amber-400' : 'text-slate-300') }}">{{ $part->expiry_date->format('d M Y') }}</span>
                                                <span class="text-[10px] text-slate-400">({{ $part->remaining_days }}d)</span>
                                            </div>
                                        @endif
                                    </td>
                                    <!-- Reason -->
                                    <td class="py-3 px-4 text-slate-300 font-medium">
                                        {{ $part->alert_reason }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-slate-400">
                                        All installed components are currently within normal operational limits.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </div>
</x-app-layout>
