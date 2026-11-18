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

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Log Number -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                No. Flight Log (AML Number)
                            </label>
                            <input type="text" name="log_number" value="{{ old('log_number') }}" required placeholder="misal: FL-2026-8805"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                            <x-input-error :messages="$errors->get('log_number')" class="mt-1 text-rose-400 text-xs" />
                        </div>

                        <!-- Added Flight Hours -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Added FH (Jam Terbang)
                            </label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0.01" name="added_fh" value="{{ old('added_fh') }}" required placeholder="2.50"
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                                <span class="absolute right-3 top-2 text-[10px] text-slate-500 uppercase font-mono">Hours</span>
                            </div>
                            <x-input-error :messages="$errors->get('added_fh')" class="mt-1 text-rose-400 text-xs" />
                        </div>

                        <!-- Added Flight Cycles -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Added FC (Siklus Pendaratan)
                            </label>
                            <div class="relative">
                                <input type="number" min="1" name="added_fc" value="{{ old('added_fc', 1) }}" required placeholder="1"
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none" />
                                <span class="absolute right-3 top-2 text-[10px] text-slate-500 uppercase font-mono">Cycles</span>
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

            <!-- Auto-Accumulation Logic Card -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-rose-400 flex items-center gap-2 mb-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Mekanisme Auto-Accumulation
                    </h3>
                    <p class="text-xs text-slate-300 leading-relaxed">
                        Saat Flight Log disimpan dalam transaksi database terproteksi (<code class="text-sky-300">DB::transaction</code>):
                    </p>

                    <ul class="mt-3 space-y-2.5 text-xs text-slate-400">
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-rose-500/20 text-rose-400 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span>Mencatat baris log baru ke tabel <strong class="text-slate-200">flight_logs</strong> beserta user pencatat.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-rose-500/20 text-rose-400 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span>Menambahkan <strong class="text-sky-300">added_fh</strong> ke <strong class="text-slate-200">total_fh</strong> dan <strong class="text-purple-300">added_fc</strong> ke <strong class="text-slate-200">total_fc</strong> pesawat.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-rose-500/20 text-rose-400 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span>Mengakumulasi <strong class="text-slate-200">tsn_fh, tso_fh, csn_fc, cso_fc</strong> pada <strong class="text-emerald-400">SEMUA komponen</strong> berstatus <em class="text-white">Installed</em> di pesawat tersebut.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-4 h-4 rounded-full bg-rose-500/20 text-rose-400 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">4</span>
                            <span>Membuat catatan kronologis otomatis di tabel audit <strong class="text-slate-200">audit_logs</strong>.</span>
                        </li>
                    </ul>
                </div>

                <div class="mt-4 p-3 rounded-xl bg-slate-950/70 border border-slate-800 text-[11px] text-slate-400">
                    <span class="text-emerald-400 font-semibold block mb-0.5">&check; Airworthiness Audit Ready</span>
                    Menjamin akurasi kalkulasi jam terbang komponen tanpa intervensi manual.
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
