<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Flight Log Input & Auto-Accumulation
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Input Jam Terbang Harian & Akumulasi Otomatis ke Badan Pesawat dan Komponen Terpasang</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-8">

        <!-- Form Card & Info Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Input Form -->
            <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-800">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200 flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Formulir Input Log Penerbangan Baru
                    </h2>
                    <span class="text-[11px] text-slate-400">Aircraft Maintenance Logbook (AML)</span>
                </div>

                <form method="POST" action="{{ route('mtc.flight_logs.store') }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Aircraft Selection -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Pesawat (Tail Number)
                            </label>
                            <select name="aircraft_id" required class="w-full px-3 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none">
                                <option value="">-- Pilih Pesawat --</option>
                                @foreach ($aircrafts as $ac)
                                    <option value="{{ $ac->id }}" {{ old('aircraft_id') == $ac->id ? 'selected' : '' }}>
                                        {{ $ac->registration_number }} - {{ $ac->aircraftType->name ?? '' }} (Current: {{ number_format($ac->total_fh, 1) }} FH / {{ $ac->total_fc }} FC)
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('aircraft_id')" class="mt-1 text-rose-400 text-xs" />
                        </div>

                        <!-- Flight Date -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Tanggal Penerbangan (Flight Date)
                            </label>
                            <input type="date" name="flight_date" value="{{ old('flight_date', date('Y-m-d')) }}" required
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-sans focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                            <x-input-error :messages="$errors->get('flight_date')" class="mt-1 text-rose-400 text-xs" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                        <!-- Log Number -->
                        <div class="flex flex-col">
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5 whitespace-nowrap">
                                No. Flight Log (AML)
                            </label>
                            <input type="text" name="log_number" value="{{ old('log_number') }}" required placeholder="misal: FL-2026-8805"
                                   class="w-full px-3 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                            <x-input-error :messages="$errors->get('log_number')" class="mt-1 text-rose-400 text-xs" />
                        </div>

                        <!-- Added Flight Hours -->
                        <div class="flex flex-col">
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5 whitespace-nowrap">
                                Added FH (Jam Terbang)
                            </label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0.01" name="added_fh" value="{{ old('added_fh') }}" required placeholder="2.50"
                                       class="w-full px-3 py-2.5 pr-16 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-500 uppercase font-mono">Hours</span>
                            </div>
                            <x-input-error :messages="$errors->get('added_fh')" class="mt-1 text-rose-400 text-xs" />
                        </div>

                        <!-- Added Flight Cycles -->
                        <div class="flex flex-col">
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5 whitespace-nowrap">
                                Added FC (Siklus)
                            </label>
                            <div class="relative">
                                <input type="number" min="1" name="added_fc" value="{{ old('added_fc', 1) }}" required placeholder="1"
                                       class="w-full px-3 py-2.5 pr-16 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-500 uppercase font-mono">Cycles</span>
                            </div>
                            <x-input-error :messages="$errors->get('added_fc')" class="mt-1 text-rose-400 text-xs" />
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-3 border-t border-slate-800 flex items-center justify-end">
                        <button type="submit"
                                class="px-6 py-2.5 bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500 text-white font-semibold rounded-xl text-xs shadow-lg shadow-rose-600/30 transition flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan & Akumulasi Data Penerbangan</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Live Fleet FH & FC Summary Card -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-800">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-sky-400 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            Status Jam Terbang Armada
                        </h3>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-sky-500/15 text-sky-300 border border-sky-500/30">Live</span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($aircrafts as $ac)
                            <div class="p-3 rounded-xl bg-slate-950/75 border border-slate-800/90 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-black font-mono text-white">{{ $ac->registration_number }}</span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold
                                            {{ $ac->status === 'Serviceable' ? 'bg-emerald-500/15 text-emerald-300' : ($ac->status === 'Under Maintenance' ? 'bg-amber-500/15 text-amber-300' : 'bg-rose-500/15 text-rose-300') }}">
                                            {{ $ac->status }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 block truncate">{{ $ac->aircraftType->name ?? '-' }}</span>
                                </div>
                                <div class="text-right font-mono shrink-0">
                                    <div class="text-xs font-bold text-sky-300">{{ number_format($ac->total_fh, 2) }} FH</div>
                                    <div class="text-[11px] font-semibold text-purple-300">{{ number_format($ac->total_fc) }} FC</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-800/80 text-[11px] text-slate-400 flex items-center justify-between">
                    <span>Total Log Tercatat</span>
                    <span class="font-mono font-bold text-slate-200">{{ $flightLogs->count() }} Penerbangan</span>
                </div>
            </div>
        </div>

        <!-- History Table of Flight Logs -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200 flex items-center gap-2">
                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Riwayat Flight Log Terdata ({{ $flightLogs->count() }} Records)
                </h2>
                <span class="text-xs text-slate-400 font-mono">Sorted by Flight Date (Latest)</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Flight Date</th>
                            <th class="py-3 px-4">Log Number (AML)</th>
                            <th class="py-3 px-4">Aircraft</th>
                            <th class="py-3 px-4">Added FH</th>
                            <th class="py-3 px-4">Added FC</th>
                            <th class="py-3 px-4">Recorded By</th>
                            <th class="py-3 px-4">Created Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($flightLogs as $log)
                            <tr class="hover:bg-slate-800/50 transition font-mono">
                                <td class="py-3 px-4 whitespace-nowrap text-slate-300 font-bold">
                                    {{ $log->flight_date->format('d M Y') }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-sky-400 font-bold">
                                    {{ $log->log_number }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-sky-500/10 text-sky-300 border border-sky-500/20 font-bold">
                                        {{ $log->aircraft->registration_number ?? '-' }}
                                    </span>
                                    <span class="text-[11px] text-slate-500 font-sans ml-1">
                                        ({{ $log->aircraft->aircraftType->name ?? '' }})
                                    </span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-emerald-400 font-bold">
                                    +{{ number_format($log->added_fh, 2) }} <span class="text-[10px] text-slate-500 font-sans">Hours</span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-purple-400 font-bold">
                                    +{{ $log->added_fc }} <span class="text-[10px] text-slate-500 font-sans">Cycles</span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-sans text-slate-300">
                                    {{ $log->recordedBy->name ?? 'System' }}
                                    <span class="text-[10px] text-slate-500 block">({{ $log->recordedBy->division ?? 'MTC' }})</span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-slate-500 text-[11px]">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 font-sans text-xs">
                                    Belum ada data flight log yang dimasukkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
