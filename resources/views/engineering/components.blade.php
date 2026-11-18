<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Component Status (Comp Status)
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Pemantauan Batas Umur Komponen, Life Limits, dan Riwayat Pemasangan</p>
            </div>

            <!-- Add Part Button -->
            <button @click="$dispatch('open-add-part-modal')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-500 hover:to-blue-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-sky-600/30 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Part / Komponen</span>
            </button>
        </div>
    </x-slot>

    <div x-data="{
        addModalOpen: false,
        historyModalOpen: false,
        activePart: null,
        openHistoryModal(part) {
            this.activePart = part;
            this.historyModalOpen = true;
        }
    }"
    @open-add-part-modal.window="addModalOpen = true"
    class="space-y-6">

        <!-- Filter Bar -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl">
            <form method="GET" action="{{ route('engineering.components') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <!-- Filter Aircraft -->
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                        Filter Pesawat
                    </label>
                    <select name="aircraft_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        <option value="">Semua Pesawat / Lokasi</option>
                        <option value="unassigned" {{ request('aircraft_id') === 'unassigned' ? 'selected' : '' }}>-- Spare / Belum Terpasang --</option>
                        @foreach ($aircrafts as $ac)
                            <option value="{{ $ac->id }}" {{ request('aircraft_id') == $ac->id ? 'selected' : '' }}>
                                {{ $ac->registration_number }} ({{ $ac->aircraftType->name ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter ATA Chapter -->
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                        Filter ATA Chapter
                    </label>
                    <select name="ata_chapter_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        <option value="">Semua ATA Chapter</option>
                        @foreach ($ataChapters as $ata)
                            <option value="{{ $ata->id }}" {{ request('ata_chapter_id') == $ata->id ? 'selected' : '' }}>
                                ATA {{ $ata->chapter_code }} - {{ $ata->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status -->
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">
                        Status Komponen
                    </label>
                    <select name="status" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="Installed" {{ request('status') === 'Installed' ? 'selected' : '' }}>Installed</option>
                        <option value="Spare" {{ request('status') === 'Spare' ? 'selected' : '' }}>Spare</option>
                        <option value="Unserviceable" {{ request('status') === 'Unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                    </select>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold transition border border-slate-700 flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Filter Data</span>
                    </button>
                    @if (request()->hasAny(['aircraft_id', 'ata_chapter_id', 'status']))
                        <a href="{{ route('engineering.components') }}" class="px-3 py-2 bg-slate-950 hover:bg-slate-800 text-slate-400 hover:text-slate-200 rounded-xl text-xs border border-slate-800 transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table of Components -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Condition</th>
                            <th class="py-3 px-4">Part Number & Name</th>
                            <th class="py-3 px-4">Serial No</th>
                            <th class="py-3 px-4">ATA</th>
                            <th class="py-3 px-4">Install Loc</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Accumulation (TSN / TSO)</th>
                            <th class="py-3 px-4">Remaining Life (FH / FC / Exp)</th>
                            <th class="py-3 px-4 text-center">Riwayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($parts as $part)
                            <tr class="hover:bg-slate-800/50 transition">
                                <!-- Condition Badge (Normal, Warning, Critical) -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($part->condition === 'Critical')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 animate-pulse">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5"></span>
                                            Critical
                                        </span>
                                    @elseif ($part->condition === 'Warning')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                                            Warning
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5"></span>
                                            Normal
                                        </span>
                                    @endif
                                </td>

                                <!-- Part No & Name -->
                                <td class="py-3 px-4">
                                    <div class="font-mono font-bold text-sky-400">{{ $part->part_number }}</div>
                                    <div class="text-slate-300 font-medium">{{ $part->name }}</div>
                                </td>

                                <!-- Serial No -->
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-slate-300">
                                    {{ $part->serial_number }}
                                </td>

                                <!-- ATA -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-800 font-mono text-slate-300">
                                        {{ $part->ataChapter->chapter_code ?? '-' }}
                                    </span>
                                </td>

                                <!-- Aircraft -->
                                <td class="py-3 px-4 whitespace-nowrap font-mono">
                                    @if ($part->aircraft)
                                        <span class="px-2 py-0.5 rounded bg-sky-500/10 text-sky-300 border border-sky-500/20 font-bold">
                                            {{ $part->aircraft->registration_number }}
                                        </span>
                                    @else
                                        <span class="text-slate-500 italic">Spare / Rack</span>
                                    @endif
                                </td>

                                <!-- Status -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                        @if($part->status === 'Installed') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                        @elseif($part->status === 'Spare') bg-blue-500/15 text-blue-400 border border-blue-500/30
                                        @else bg-rose-500/15 text-rose-400 border border-rose-500/30 @endif">
                                        {{ $part->status }}
                                    </span>
                                </td>

                                <!-- Accumulation -->
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-[11px]">
                                    <div class="text-slate-200">TSN: {{ number_format($part->tsn_fh, 1) }} FH / {{ $part->csn_fc }} FC</div>
                                    <div class="text-slate-400">TSO: {{ number_format($part->tso_fh, 1) }} FH / {{ $part->cso_fc }} FC</div>
                                </td>

                                <!-- Remaining Life -->
                                <td class="py-3 px-4 whitespace-nowrap font-mono text-[11px]">
                                    @if ($part->limit_fh !== null)
                                        <div class="text-slate-300">
                                            Sisa FH: <span class="{{ $part->remaining_fh <= 10 ? 'text-rose-400 font-bold' : ($part->remaining_fh <= 50 ? 'text-amber-400 font-bold' : 'text-emerald-400') }}">{{ $part->remaining_fh }}</span> (Limit: {{ $part->limit_fh }})
                                        </div>
                                    @endif
                                    @if ($part->limit_fc !== null)
                                        <div class="text-slate-300">
                                            Sisa FC: <span class="{{ $part->remaining_fc <= 5 ? 'text-rose-400 font-bold' : ($part->remaining_fc <= 20 ? 'text-amber-400 font-bold' : 'text-emerald-400') }}">{{ $part->remaining_fc }}</span> (Limit: {{ $part->limit_fc }})
                                        </div>
                                    @endif
                                    @if ($part->expiry_date !== null)
                                        <div class="text-slate-300">
                                            Exp: <span class="{{ $part->remaining_days <= 7 ? 'text-rose-400 font-bold' : ($part->remaining_days <= 30 ? 'text-amber-400 font-bold' : 'text-emerald-400') }}">{{ $part->expiry_date->format('d M Y') }}</span>
                                            <span class="text-[10px] text-slate-400">({{ $part->remaining_days }}d)</span>
                                        </div>
                                    @endif
                                    @if ($part->limit_fh === null && $part->limit_fc === null && $part->expiry_date === null)
                                        <span class="text-slate-500 italic">No limit specified</span>
                                    @endif
                                </td>

                                <!-- Riwayat Button -->
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <button type="button"
                                            @click="openHistoryModal({{ json_encode($part) }})"
                                            class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-sky-400 hover:text-sky-300 text-xs font-semibold border border-slate-700 transition">
                                        Riwayat ({{ $part->histories->count() }})
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-400 text-xs">
                                    Tidak ada data part yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL: Tambah Part Baru -->
        <div x-show="addModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center py-6">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     @click="addModalOpen = false"></div>

                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-2xl w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Registrasi Komponen Pesawat Baru
                        </h3>
                        <button @click="addModalOpen = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('engineering.components.store') }}" class="mt-4 space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Part Number -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Part Number (P/N)
                                </label>
                                <input type="text" name="part_number" required placeholder="misal: 305-000-101-0"
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                            </div>

                            <!-- Serial Number -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Serial Number (S/N)
                                </label>
                                <input type="text" name="serial_number" required placeholder="misal: SN-84920"
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                            </div>
                        </div>

                        <!-- Name -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Nama Komponen / Deskripsi
                            </label>
                            <input type="text" name="name" required placeholder="misal: Hydraulic Engine Driven Pump"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- ATA Chapter -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    ATA Chapter
                                </label>
                                <select name="ata_chapter_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                    <option value="">-- Pilih ATA --</option>
                                    @foreach ($ataChapters as $ata)
                                        <option value="{{ $ata->id }}">ATA {{ $ata->chapter_code }} - {{ $ata->title }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Aircraft Assignment -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Pesawat Terpasang
                                </label>
                                <select name="aircraft_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                    <option value="">-- Tidak Terpasang (Spare) --</option>
                                    @foreach ($aircrafts as $ac)
                                        <option value="{{ $ac->id }}">{{ $ac->registration_number }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Status -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Status
                                </label>
                                <select name="status" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                    <option value="Installed">Installed</option>
                                    <option value="Spare">Spare</option>
                                    <option value="Unserviceable">Unserviceable</option>
                                </select>
                            </div>
                        </div>

                        <!-- Current Accumulation -->
                        <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                            <span class="text-[11px] font-bold text-sky-400 uppercase tracking-wider block mb-2">Akumulasi Jam / Siklus Saat Ini</span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono">
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">TSN FH</label>
                                    <input type="number" step="0.01" name="tsn_fh" value="0.00" required class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">CSN FC</label>
                                    <input type="number" name="csn_fc" value="0" required class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">TSO FH</label>
                                    <input type="number" step="0.01" name="tso_fh" value="0.00" required class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">CSO FC</label>
                                    <input type="number" name="cso_fc" value="0" required class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs" />
                                </div>
                            </div>
                        </div>

                        <!-- Limits -->
                        <div class="p-3 bg-slate-950/60 rounded-xl border border-slate-800">
                            <span class="text-[11px] font-bold text-amber-400 uppercase tracking-wider block mb-2">Batas Operasional (Life Limits)</span>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 font-mono">
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">Limit FH (Opsional)</label>
                                    <input type="number" step="0.01" name="limit_fh" placeholder="misal: 2000.00" class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">Limit FC (Opsional)</label>
                                    <input type="number" name="limit_fc" placeholder="misal: 1500" class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs" />
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-0.5">Expiry Date (Opsional)</label>
                                    <input type="date" name="expiry_date" class="w-full px-2 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-slate-100 text-xs font-sans" />
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-lg shadow-sky-600/30">
                                Simpan Komponen
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Riwayat Pemasangan / Part Histories -->
        <div x-show="historyModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center py-6">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     @click="historyModalOpen = false"></div>

                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-2xl w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-white flex items-center gap-2">
                                <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Riwayat Pemasangan & Perawatan Komponen
                            </h3>
                            <p class="text-xs text-slate-400 mt-0.5" x-text="activePart ? activePart.part_number + ' (' + activePart.name + ' - SN: ' + activePart.serial_number + ')' : ''"></p>
                        </div>
                        <button @click="historyModalOpen = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4">
                        <template x-if="activePart && activePart.histories && activePart.histories.length > 0">
                            <div class="space-y-3">
                                <template x-for="history in activePart.histories" :key="history.id">
                                    <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 text-xs flex flex-col gap-1">
                                        <div class="flex items-center justify-between">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                                  :class="{
                                                      'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30': history.action === 'Installed',
                                                      'bg-rose-500/20 text-rose-400 border border-rose-500/30': history.action === 'Removed',
                                                      'bg-amber-500/20 text-amber-400 border border-amber-500/30': history.action === 'Overhauled'
                                                  }"
                                                  x-text="history.action">
                                            </span>
                                            <span class="text-slate-400 font-mono text-[11px]" x-text="history.event_date"></span>
                                        </div>
                                        <div class="text-slate-300 mt-1">
                                            <span class="font-mono text-sky-400 font-bold" x-text="'FH @ Event: ' + history.fh_at_event + ' | FC: ' + history.fc_at_event"></span>
                                            <span class="text-slate-400 ml-2" x-text="history.aircraft ? 'Pesawat: ' + history.aircraft.registration_number : ''"></span>
                                        </div>
                                        <p class="text-slate-400 text-xs italic" x-text="history.remarks || 'Tidak ada catatan tambahan.'"></p>
                                        <div class="text-[10px] text-slate-500 pt-1 border-t border-slate-800/60 mt-1 flex justify-between">
                                            <span x-text="'Dicatat oleh: ' + (history.recorded_by_user ? history.recorded_by_user.name : 'User #' + history.recorded_by)"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="!activePart || !activePart.histories || activePart.histories.length === 0">
                            <div class="py-8 text-center text-slate-400 text-xs">
                                Belum ada catatan riwayat pergerakan / pemasangan untuk komponen ini.
                            </div>
                        </template>
                    </div>

                    <div class="pt-4 border-t border-slate-800 mt-4 text-right">
                        <button type="button" @click="historyModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-800 hover:bg-slate-700">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
