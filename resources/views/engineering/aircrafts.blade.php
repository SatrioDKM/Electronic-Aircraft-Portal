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

            <!-- Add Unit Pesawat Button -->
            <button @click="$dispatch('open-add-aircraft-modal')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-500 hover:to-blue-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-sky-600/30 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Unit Pesawat Baru</span>
            </button>
        </div>
    </x-slot>

    <div x-data="{
        addModalOpen: false,
        statusModalOpen: false,
        activeAircraft: { id: null, reg: '', status: '' },
        openStatusModal(id, reg, status) {
            this.activeAircraft = { id: id, reg: reg, status: status };
            this.statusModalOpen = true;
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

                                            <div class="mt-3 pt-2 flex items-center justify-between border-t border-slate-800/60">
                                                <a href="{{ route('engineering.components', ['aircraft_id' => $ac->id]) }}"
                                                   class="text-xs text-sky-400 hover:text-sky-300 font-medium">
                                                    Kelola Komponen &rarr;
                                                </a>

                                                <button type="button"
                                                        @click="openStatusModal({{ $ac->id }}, '{{ $ac->registration_number }}', '{{ $ac->status }}')"
                                                        class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition">
                                                    Ubah Status
                                                </button>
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

    </div>
</x-app-layout>
