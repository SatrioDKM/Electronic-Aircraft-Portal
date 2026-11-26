@php
    $canManageAircraft = auth()->user()->hasRole('Super Admin')
        || auth()->user()->hasRole('Engineering')
        || strcasecmp((string) auth()->user()->division, 'Engineering') === 0
        || auth()->user()->can('manage_engineering');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    Master Pesawat (Fleet Hierarchy)
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Hierarki Manufaktur, Tipe Pesawat, dan Manajemen Armada Pesawat</p>
            </div>

            <!-- Add Unit Pesawat Button (Only Super Admin / Engineering) -->
            @if ($canManageAircraft)
                <button @click="$dispatch('open-add-aircraft-modal')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-500 hover:to-blue-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-sky-600/30 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Unit Pesawat Baru</span>
                </button>
            @endif
        </div>
    </x-slot>

    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        statusModalOpen: false,
        flightLogModalOpen: false,
        activeAircraft: { id: null, reg: '', status: '' },
        editForm: { id: null, aircraft_type_id: '', registration_number: '', msn: '', total_fh: 0, total_fc: 0, status: 'Serviceable' },
        activeFlightLogAircraft: { reg: '', msn: '', type: '', total_fh: '0.00', total_fc: '0', logs: [] },
        openEditModal(ac) {
            this.editForm = ac;
            this.editModalOpen = true;
        },
        openStatusModal(id, reg, status) {
            this.activeAircraft = { id: id, reg: reg, status: status };
            this.statusModalOpen = true;
        },
        openFlightLogModal(aircraftData) {
            this.activeFlightLogAircraft = aircraftData;
            this.flightLogModalOpen = true;
        }
    }"
    @open-add-aircraft-modal.window="addModalOpen = true"
    class="space-y-6">

        <!-- Hierarchy Tree Container -->
        <div class="space-y-6">
            @foreach ($manufacturers as $manufacturer)
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-xl">
                    <!-- 1. Manufacturer Level -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700/60 flex items-center justify-center font-bold text-sky-400">
                                {{ substr($manufacturer->name, 0, 1) }}
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-white tracking-wide">
                                    {{ $manufacturer->name }}
                                </h2>
                                <span class="text-xs text-slate-400">Manufaktur Pesawat Terbang &bull; {{ $manufacturer->aircraftTypes->count() }} Tipe Terdaftar</span>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-800 text-slate-300 border border-slate-700">
                            Manufacturer
                        </span>
                    </div>

                    <!-- 2. Aircraft Types Level -->
                    <div class="mt-5 space-y-4">
                        @forelse ($manufacturer->aircraftTypes as $type)
                            <div class="bg-slate-950/60 border border-slate-800/80 rounded-xl p-4 sm:p-5">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                        <h3 class="text-sm font-bold text-slate-200">
                                            Tipe: <span class="text-white">{{ $type->name }}</span>
                                        </h3>
                                    </div>
                                    <span class="text-xs text-slate-400">
                                        {{ $type->aircrafts->count() }} Armada Unit
                                    </span>
                                </div>

                                <!-- 3. Aircraft Units (Tail Numbers) -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @forelse ($type->aircrafts as $ac)
                                        <div class="p-4 rounded-xl bg-slate-900 border border-slate-800/90 hover:border-slate-700 transition flex flex-col justify-between">
                                            <div>
                                                <div class="flex items-center justify-between mb-2">
                                                    <span class="text-base font-black font-mono tracking-wider text-sky-300">
                                                        {{ $ac->registration_number }}
                                                    </span>

                                                    <!-- Status Badge -->
                                                    @if ($ac->status === 'Serviceable')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5"></span>
                                                            Serviceable
                                                        </span>
                                                    @elseif ($ac->status === 'Under Maintenance')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                                                            Under Maintenance
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5"></span>
                                                            AOG
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="grid grid-cols-3 gap-2 text-xs py-2 border-y border-slate-800/60 my-2 font-mono">
                                                    <div>
                                                        <span class="text-[10px] text-slate-500 block uppercase font-sans">MSN</span>
                                                        <span class="text-slate-300 font-semibold">{{ $ac->msn }}</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[10px] text-slate-500 block uppercase font-sans">Total FH</span>
                                                        <span class="text-sky-300 font-semibold">{{ number_format($ac->total_fh, 1) }}</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[10px] text-slate-500 block uppercase font-sans">Total FC</span>
                                                        <span class="text-purple-300 font-semibold">{{ $ac->total_fc }}</span>
                                                    </div>
                                                </div>

                                                <p class="text-[11px] text-slate-400 mt-1">
                                                    Komponen Terpasang: <strong class="text-slate-200">{{ $ac->parts->count() }} item</strong>
                                                </p>
                                            </div>

                                            @php
                                                $editPayload = [
                                                    'id' => $ac->id,
                                                    'aircraft_type_id' => $ac->aircraft_type_id,
                                                    'registration_number' => $ac->registration_number,
                                                    'msn' => $ac->msn,
                                                    'total_fh' => (float) $ac->total_fh,
                                                    'total_fc' => (int) $ac->total_fc,
                                                    'status' => $ac->status,
                                                ];
                                                $flightLogsPayload = [
                                                    'reg' => $ac->registration_number,
                                                    'msn' => $ac->msn,
                                                    'type' => ($manufacturer->name ?? '-') . ' ' . ($type->name ?? '-'),
                                                    'total_fh' => number_format($ac->total_fh, 2),
                                                    'total_fc' => number_format($ac->total_fc),
                                                    'logs' => $ac->flightLogs->map(function ($log) {
                                                        return [
                                                            'id' => $log->id,
                                                            'flight_date' => $log->flight_date ? $log->flight_date->format('d M Y') : '-',
                                                            'log_number' => $log->log_number,
                                                            'added_fh' => number_format($log->added_fh, 2),
                                                            'added_fc' => number_format($log->added_fc),
                                                            'recorded_by' => $log->recordedBy->name ?? 'User',
                                                        ];
                                                    })->values()->toArray(),
                                                ];
                                            @endphp

                                            <div class="mt-3 pt-3 flex flex-col gap-2.5 border-t border-slate-800/60">
                                                <!-- 3 Tombol Aksi Terpisah: Buku Teknis, Arsip Dokumen & Flight Log -->
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                    <a href="{{ route('engineering.aircrafts.show', $ac) }}"
                                                       class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg bg-sky-500/20 hover:bg-sky-500/30 text-sky-300 font-semibold text-xs border border-sky-500/30 transition">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                                        <span>Buku Teknis</span>
                                                    </a>

                                                    <a href="{{ route('engineering.aircrafts.documents', $ac) }}"
                                                       class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 font-semibold text-xs border border-emerald-500/30 transition">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                                                        <span>Arsip Dokumen</span>
                                                    </a>

                                                    <button type="button"
                                                            @click='openFlightLogModal(@json($flightLogsPayload))'
                                                            class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg bg-purple-500/20 hover:bg-purple-500/30 text-purple-300 font-semibold text-xs border border-purple-500/30 transition">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        <span>Flight Log</span>
                                                    </button>
                                                </div>

                                                @can('view_planning')
                                                    <a href="{{ route('engineering.aircrafts.planning', $ac) }}"
                                                       class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 font-semibold text-xs border border-amber-500/30 transition">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                                                        <span>Workspace Planning (1-2-1-3)</span>
                                                    </a>
                                                @endcan

                                                <div class="flex flex-wrap items-center justify-end gap-2">
                                                    @can('view_engineering')
                                                        <a href="{{ route('engineering.components', ['aircraft_id' => $ac->id]) }}"
                                                           class="px-2.5 py-1 text-xs text-slate-400 hover:text-white rounded bg-slate-800/60 border border-slate-700/60 transition">
                                                            Tabel Komponen
                                                        </a>
                                                    @endcan

                                                    @if ($canManageAircraft)
                                                        <button type="button"
                                                                @click='openEditModal(@json($editPayload))'
                                                                class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 transition">
                                                            Edit
                                                        </button>

                                                        <button type="button"
                                                                @click="openStatusModal({{ $ac->id }}, '{{ $ac->registration_number }}', '{{ $ac->status }}')"
                                                                class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                                                            Ubah Status
                                                        </button>

                                                        <form action="{{ route('engineering.aircrafts.destroy', $ac) }}" method="POST"
                                                              onsubmit="return confirm('Hapus unit pesawat {{ $ac->registration_number }} secara permanen?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 transition">
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-span-full py-4 text-center text-xs text-slate-500">
                                            Belum ada unit pesawat untuk tipe ini.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-slate-500">
                                Belum ada tipe pesawat terdaftar untuk manufaktur ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

        @if ($canManageAircraft)
        <!-- MODAL: Tambah Unit Pesawat Baru -->
        <div x-show="addModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity"
                     @click="addModalOpen = false"></div>

                <!-- Dialog Box -->
                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Pendaftaran Unit Pesawat Baru
                        </h3>
                        <button @click="addModalOpen = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('engineering.aircrafts.store') }}" class="mt-4 space-y-4">
                        @csrf

                        <!-- Tipe Pesawat -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Tipe Pesawat & Manufaktur
                            </label>
                            <select name="aircraft_type_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                <option value="">-- Pilih Tipe Pesawat --</option>
                                @foreach ($aircraftTypes as $type)
                                    <option value="{{ $type->id }}">
                                        {{ $type->manufacturer->name }} - {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Registration Number (Tail Number) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Nomor Registrasi (Tail Number)
                            </label>
                            <input type="text" name="registration_number" required placeholder="misal: PK-EAP03"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono uppercase focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                        </div>

                        <!-- MSN -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                MSN (Manufacturer Serial Number)
                            </label>
                            <input type="text" name="msn" required placeholder="misal: 42109"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                        </div>

                        <!-- Initial FH & FC -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Initial Total FH
                                </label>
                                <input type="number" step="0.01" name="total_fh" value="0.00" required
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                    Initial Total FC
                                </label>
                                <input type="number" name="total_fc" value="0" required
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                            </div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Status Operasional
                            </label>
                            <select name="status" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                <option value="Serviceable">Serviceable (Siap Terbang)</option>
                                <option value="Under Maintenance">Under Maintenance (Perawatan)</option>
                                <option value="AOG">AOG (Aircraft On Ground / Rusak)</option>
                            </select>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-lg shadow-sky-600/30">
                                Simpan Unit Pesawat
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Ubah Status Pesawat -->
        <div x-show="statusModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     @click="statusModalOpen = false"></div>

                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-sm w-full p-6 shadow-2xl z-10">
                    <h3 class="text-base font-bold text-white mb-2">
                        Ubah Status Pesawat: <span class="text-sky-400 font-mono" x-text="activeAircraft.reg"></span>
                    </h3>
                    <p class="text-xs text-slate-400 mb-4">
                        Pembaruan status operasional pesawat akan langsung berdampak pada readiness dashboard & audit log.
                    </p>

                    <form :action="'{{ url('/engineering/aircrafts') }}/' + activeAircraft.id + '/status'" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Status Baru
                            </label>
                            <select name="status" x-model="activeAircraft.status" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                <option value="Serviceable">Serviceable (Hijau)</option>
                                <option value="Under Maintenance">Under Maintenance (Kuning)</option>
                                <option value="AOG">AOG (Merah)</option>
                            </select>
                        </div>

                        <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="statusModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500">
                                Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <!-- MODAL: Edit Data Unit Pesawat -->
        <div x-show="editModalOpen"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity"
                     @click="editModalOpen = false"></div>

                <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                    <h3 class="text-base font-bold text-white mb-4 pb-2 border-b border-slate-800">
                        Edit Unit Pesawat: <span class="font-mono text-sky-300" x-text="editForm.registration_number"></span>
                    </h3>

                    <form :action="'{{ url('/engineering/aircrafts') }}/' + editForm.id" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Tipe Pesawat *</label>
                            <select name="aircraft_type_id" x-model="editForm.aircraft_type_id" required
                                    class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm focus:ring-2 focus:ring-amber-500">
                                @foreach ($aircraftTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->manufacturer->name ?? '' }} &mdash; {{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Registrasi *</label>
                                <input type="text" name="registration_number" x-model="editForm.registration_number" required
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">MSN *</label>
                                <input type="text" name="msn" x-model="editForm.msn" required
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Total FH *</label>
                                <input type="number" step="0.01" min="0" name="total_fh" x-model="editForm.total_fh" required
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Total FC *</label>
                                <input type="number" min="0" name="total_fc" x-model="editForm.total_fc" required
                                       class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Status Operasional *</label>
                            <select name="status" x-model="editForm.status" required
                                    class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-sm">
                                <option value="Serviceable">Serviceable</option>
                                <option value="Under Maintenance">Under Maintenance</option>
                                <option value="AOG">AOG</option>
                            </select>
                        </div>

                        <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-500">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Riwayat Flight Log (View-Only) -->
        <div x-show="flightLogModalOpen"
             @keydown.escape.window="flightLogModalOpen = false"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity"
                     @click="flightLogModalOpen = false"></div>

                <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10 space-y-5">
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-800">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300 border border-purple-500/30 text-[10px] font-bold uppercase tracking-wider">
                                    View-Only
                                </span>
                                <h3 class="text-base font-bold text-white">
                                    Riwayat Flight Log &mdash;
                                    <span class="font-mono text-sky-300" x-text="activeFlightLogAircraft.reg"></span>
                                </h3>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">
                                <span x-text="activeFlightLogAircraft.type"></span> &bull;
                                MSN: <span class="font-mono text-slate-200" x-text="activeFlightLogAircraft.msn"></span>
                            </p>
                        </div>

                        <button type="button" @click="flightLogModalOpen = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Summary FH & FC -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-950/80 border border-slate-800">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Total Flight Hours (FH)</span>
                            <span class="text-lg font-black font-mono text-sky-300" x-text="activeFlightLogAircraft.total_fh + ' FH'"></span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-950/80 border border-slate-800">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Total Flight Cycles (FC)</span>
                            <span class="text-lg font-black font-mono text-purple-300" x-text="activeFlightLogAircraft.total_fc + ' FC'"></span>
                        </div>
                    </div>

                    <!-- Flight Log Table -->
                    <div class="max-h-[50vh] overflow-y-auto rounded-xl border border-slate-800 bg-slate-950/60">
                        <template x-if="activeFlightLogAircraft.logs && activeFlightLogAircraft.logs.length > 0">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-900 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800 sticky top-0">
                                    <tr>
                                        <th class="py-2.5 px-4">Tanggal Flight</th>
                                        <th class="py-2.5 px-4">No. Log / Flight</th>
                                        <th class="py-2.5 px-4 text-right">Tambahan FH</th>
                                        <th class="py-2.5 px-4 text-right">Tambahan FC</th>
                                        <th class="py-2.5 px-4">Dicatat Oleh</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/70 text-slate-200">
                                    <template x-for="log in activeFlightLogAircraft.logs" :key="log.id">
                                        <tr class="hover:bg-slate-900/60 transition">
                                            <td class="py-2.5 px-4 font-mono text-slate-300 whitespace-nowrap" x-text="log.flight_date"></td>
                                            <td class="py-2.5 px-4 font-mono font-semibold text-white" x-text="log.log_number"></td>
                                            <td class="py-2.5 px-4 text-right font-mono text-sky-300 font-semibold" x-text="'+' + log.added_fh + ' FH'"></td>
                                            <td class="py-2.5 px-4 text-right font-mono text-purple-300 font-semibold" x-text="'+' + log.added_fc + ' FC'"></td>
                                            <td class="py-2.5 px-4 text-slate-300" x-text="log.recorded_by"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </template>

                        <template x-if="!activeFlightLogAircraft.logs || activeFlightLogAircraft.logs.length === 0">
                            <div class="py-10 px-4 text-center">
                                <p class="text-xs text-slate-400">Belum ada riwayat Flight Log yang tercatat untuk unit pesawat ini.</p>
                            </div>
                        </template>
                    </div>

                    <div class="pt-2 border-t border-slate-800 flex justify-end">
                        <button type="button" @click="flightLogModalOpen = false"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
