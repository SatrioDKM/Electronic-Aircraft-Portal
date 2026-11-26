@php
    $canManage = auth()->user()->hasRole('Super Admin')
        || auth()->user()->hasRole('Engineering')
        || strcasecmp((string) auth()->user()->division, 'Engineering') === 0
        || auth()->user()->can('manage_engineering');
    $regTitle = $selectedAircraft ? $selectedAircraft->registration_number : 'ALL FLEET';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
                    </svg>
                    Component Status List (OC/CM)
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Daftar Status Komponen Terpasang per Unit Pesawat (Acuan: OC-CM COmponent Status PK-NYU.pdf)</p>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            body { background: #ffffff !important; color: #000000 !important; font-size: 9px !important; }
            main { padding: 0 !important; background: #ffffff !important; overflow: visible !important; }
            .report-print-table { width: 100% !important; border-collapse: collapse !important; background: #ffffff !important; color: #000000 !important; }
            .report-print-table th, .report-print-table td {
                border: 1px solid #334155 !important; padding: 4px 5px !important; color: #000000 !important;
                background: #ffffff !important; font-size: 8.5px !important; white-space: normal !important;
            }
            .report-print-table thead th { background: #e2e8f0 !important; font-weight: 700 !important; }
        }
    </style>

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        editItem: {
            id: null, aircraft_id: '{{ $selectedAircraft?->id ?? ($aircrafts->first()?->id ?? '') }}',
            ata: '', part_no: '', description: '', serial_no: '', position: '', date_installed: '',
            evidence_name: '', update_url: ''
        },
        openEditModal(item) {
            this.editItem = { ...item };
            this.editModalOpen = true;
        },
        previewEvidence(streamUrl, title, downloadUrl, isPdf) {
            if (window.openEapEvidencePreview) {
                window.openEapEvidencePreview(streamUrl, title, downloadUrl, isPdf);
            }
        }
    }" class="space-y-6">

        @if (isset($errors) && $errors->any())
            <div class="print:hidden p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
                <p class="font-bold">Terjadi kesalahan validasi input Component Status:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Print-Only Header -->
        <div class="hidden print:block mb-3 border-b-2 border-slate-800 pb-2">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-base font-bold text-black uppercase tracking-wide">COMPONENT STATUS LIST &mdash; {{ $regTitle }}</h1>
                    @if ($selectedAircraft)
                        <p class="text-[10px] text-slate-700">
                            {{ $selectedAircraft->aircraftType->manufacturer->name ?? '' }} {{ $selectedAircraft->aircraftType->name ?? '' }} &bull; MSN: {{ $selectedAircraft->msn }}
                        </p>
                    @endif
                </div>
                <div class="text-right text-[9px] text-slate-700">
                    <div>Dicetak: {{ now()->format('d M Y H:i') }}</div>
                    <div>Total: {{ $items->count() }} Komponen</div>
                </div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="print:hidden bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <form action="{{ route('engineering.component_status_list') }}" method="GET" class="flex flex-wrap items-center gap-3 flex-1">
                    <select name="aircraft_id" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                        <option value="all" {{ $selectedAircraftId === 'all' ? 'selected' : '' }}>Semua Pesawat</option>
                        @foreach ($aircrafts as $ac)
                            <option value="{{ $ac->id }}" {{ (string) $selectedAircraftId === (string) $ac->id ? 'selected' : '' }}>
                                {{ $ac->registration_number }} ({{ $ac->aircraftType->name ?? '' }})
                            </option>
                        @endforeach
                    </select>

                    <input type="text" name="ata" value="{{ request('ata') }}" placeholder="Filter ATA (21, 32...)"
                           class="w-36 px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">

                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari Part No, Serial No, Position, Description..."
                           class="flex-1 min-w-[180px] px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">

                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition">
                        Filter
                    </button>
                </form>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition">
                        Print Out
                    </button>
                    <a href="{{ route('engineering.component_status_list.export_pdf', array_merge(['aircraft_id' => $selectedAircraftId], request()->only(['ata', 'q']))) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600/25 hover:bg-indigo-600/35 text-indigo-300 text-xs font-semibold border border-indigo-500/40 transition">
                        Export PDF
                    </a>
                    @if ($canManage)
                        <button type="button" @click="createModalOpen = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-500 hover:to-blue-500 text-white text-xs font-bold shadow-lg shadow-sky-600/30 transition">
                            + Input Component Baru
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Component Status List Table -->
        <div class="bg-slate-900/95 border border-slate-800 rounded-2xl shadow-xl overflow-hidden print:border-0 print:rounded-none print:shadow-none">
            <div class="overflow-x-auto print:overflow-visible">
                <table class="report-print-table w-full text-left text-xs">
                    <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-3">No</th>
                            <th class="py-3 px-3">AC Reg</th>
                            <th class="py-3 px-3">ATA</th>
                            <th class="py-3 px-3">Part No</th>
                            <th class="py-3 px-3 min-w-[220px]">Description</th>
                            <th class="py-3 px-3">Serial No</th>
                            <th class="py-3 px-3">Position</th>
                            <th class="py-3 px-3">Date Installed</th>
                            <th class="print:hidden py-3 px-3 text-center">Evidence</th>
                            @if ($canManage)
                                <th class="print:hidden py-3 px-3 text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80 text-slate-200">
                        @forelse ($items as $idx => $item)
                            @php
                                $editPayload = [
                                    'id' => $item->id,
                                    'aircraft_id' => (string) $item->aircraft_id,
                                    'ata' => $item->ata,
                                    'part_no' => $item->part_no,
                                    'description' => $item->description,
                                    'serial_no' => $item->serial_no ?? '',
                                    'position' => $item->position ?? '',
                                    'date_installed' => $item->date_installed?->format('Y-m-d') ?? '',
                                    'evidence_name' => $item->evidence_name ?? '',
                                    'update_url' => route('engineering.component_status_list.update', $item->id),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-800/50 transition align-top">
                                <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3 font-mono font-bold text-sky-300 whitespace-nowrap">{{ $item->ac_reg }}</td>
                                <td class="py-3 px-3 font-mono font-semibold text-slate-200 whitespace-nowrap">{{ $item->ata }}</td>
                                <td class="py-3 px-3 font-mono font-semibold text-white whitespace-nowrap">{{ $item->part_no }}</td>
                                <td class="py-3 px-3 leading-relaxed">{{ $item->description }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->serial_no ?: '-' }}</td>
                                <td class="py-3 px-3 whitespace-nowrap">{{ $item->position ?: '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->date_installed?->format('d M Y') ?? '-' }}</td>
                                <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                    @if ($item->evidence_path)
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button"
                                                    @click="previewEvidence('{{ route('engineering.component_status_list.evidence.stream', $item->id) }}', 'Evidence Component {{ addslashes($item->part_no) }}', '{{ route('engineering.component_status_list.evidence.download', $item->id) }}', {{ $item->isPdfEvidence() ? 'true' : 'false' }})"
                                                    class="px-2.5 py-1 rounded-lg bg-sky-600/20 hover:bg-sky-600/30 text-sky-300 border border-sky-500/30 text-[11px] font-semibold transition">
                                                Preview
                                            </button>
                                            <a href="{{ route('engineering.component_status_list.evidence.download', $item->id) }}" download
                                               class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] font-semibold transition">
                                                Download
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-500 italic">-</span>
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button" @click='openEditModal(@json($editPayload))'
                                                    class="px-2.5 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 text-[11px] font-semibold transition">
                                                Edit
                                            </button>
                                            <form action="{{ route('engineering.component_status_list.destroy', $item->id) }}" method="POST"
                                                  onsubmit="return confirm('Hapus komponen P/N {{ $item->part_no }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 text-[11px] font-semibold transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 10 : 9 }}" class="py-10 text-center text-slate-400">
                                    Belum ada data Component Status List yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($canManage)
            <!-- MODAL: Create Component Status -->
            <div x-show="createModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="createModalOpen = false"></div>
                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">Input Component Status Baru</h3>
                            <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-white">&times;</button>
                        </div>

                        <form action="{{ route('engineering.component_status_list.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Unit Pesawat (AC Reg) *</label>
                                    <select name="aircraft_id" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        @foreach ($aircrafts as $ac)
                                            <option value="{{ $ac->id }}" {{ (string) $selectedAircraftId === (string) $ac->id ? 'selected' : '' }}>{{ $ac->registration_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label>
                                    <input type="text" name="ata" required placeholder="21-51" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">PART NO *</label>
                                    <input type="text" name="part_no" required placeholder="171480-4" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">DESCRIPTION *</label>
                                <textarea name="description" rows="2" required placeholder="Nama / deskripsi komponen..." class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">SERIAL NO</label>
                                    <input type="text" name="serial_no" placeholder="ACM-NYU-1153-L" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">POSITION</label>
                                    <input type="text" name="position" placeholder="LH Pack Bay" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">DATE INSTALLED</label>
                                    <input type="date" name="date_installed" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Upload Evidence (PDF / Gambar, Opsional)</label>
                                <input type="file" name="evidence_file" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                       class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-200 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-600 file:text-white">
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold">Simpan Komponen</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL: Edit Component Status -->
            <div x-show="editModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="editModalOpen = false"></div>
                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">Edit Komponen: <span class="font-mono text-amber-300" x-text="editItem.part_no"></span></h3>
                            <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white">&times;</button>
                        </div>

                        <form :action="editItem.update_url" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Unit Pesawat (AC Reg) *</label>
                                    <select name="aircraft_id" x-model="editItem.aircraft_id" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        @foreach ($aircrafts as $ac)
                                            <option value="{{ $ac->id }}">{{ $ac->registration_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label>
                                    <input type="text" name="ata" x-model="editItem.ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">PART NO *</label>
                                    <input type="text" name="part_no" x-model="editItem.part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">DESCRIPTION *</label>
                                <textarea name="description" x-model="editItem.description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">SERIAL NO</label>
                                    <input type="text" name="serial_no" x-model="editItem.serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">POSITION</label>
                                    <input type="text" name="position" x-model="editItem.position" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">DATE INSTALLED</label>
                                    <input type="date" name="date_installed" x-model="editItem.date_installed" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Ganti Evidence (Opsional)</label>
                                <input type="file" name="evidence_file" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                       class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-200 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white">
                                <p class="text-[11px] text-slate-400 mt-1" x-show="editItem.evidence_name" x-text="'Saat ini: ' + editItem.evidence_name"></p>
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-app-layout>
