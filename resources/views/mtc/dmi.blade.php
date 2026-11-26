@php
    $canManageDmi = auth()->user()->hasRole('Super Admin')
        || auth()->user()->can('manage_mtc')
        || auth()->user()->hasRole('MTC');
    $regTitle = $selectedAircraft ? $selectedAircraft->registration_number : 'ALL FLEET';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    Summary DMI (Deferred Maintenance Items)
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Monitoring &amp; Pencatatan Deferred Maintenance Items (MEL / CDL) per Unit Pesawat</p>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            @page {
                size: A4 landscape;
                margin: 8mm;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 9px !important;
            }
            main {
                padding: 0 !important;
                background: #ffffff !important;
                overflow: visible !important;
            }
            .dmi-print-table {
                width: 100% !important;
                border-collapse: collapse !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
            .dmi-print-table th,
            .dmi-print-table td {
                border: 1px solid #334155 !important;
                padding: 4px 5px !important;
                color: #000000 !important;
                background: #ffffff !important;
                font-size: 8.5px !important;
                white-space: normal !important;
            }
            .dmi-print-table thead th {
                background: #e2e8f0 !important;
                font-weight: 700 !important;
            }
        }
    </style>

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        createStatus: 'OPEN',
        createClosedDate: '',
        createOtrClosed: '',
        createStaClosed: '',
        editItem: {
            id: null,
            aircraft_id: '{{ $selectedAircraft?->id ?? ($aircrafts->first()?->id ?? '') }}',
            aml_open_dmi_no: '',
            dmi_no: '',
            discrepancies: '',
            open_date_dmi: '',
            otr_no_open: '',
            sta_open_dmi: '',
            mel_reff: '',
            category: 'C',
            closed_date_dmi: '',
            otr_no_closed: '',
            sta_closed_dmi: '',
            status: 'OPEN',
            rectification_troubleshooting: '',
            update_url: ''
        },
        openCreateModal() {
            this.createStatus = 'OPEN';
            this.createClosedDate = '';
            this.createOtrClosed = '';
            this.createStaClosed = '';
            this.createModalOpen = true;
        },
        openEditModal(item) {
            this.editItem = { ...item };
            this.editModalOpen = true;
        }
    }" class="space-y-6">

        @if (isset($errors) && $errors->any())
            <div class="print:hidden p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
                <p class="font-bold">Terjadi kesalahan validasi input DMI:</p>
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
                    <h1 class="text-base font-bold text-black uppercase tracking-wide">
                        SUMMARY DMI &mdash; {{ $regTitle }}
                    </h1>
                    @if ($selectedAircraft)
                        <p class="text-[10px] text-slate-700">
                            {{ $selectedAircraft->aircraftType->manufacturer->name ?? '' }} {{ $selectedAircraft->aircraftType->name ?? '' }}
                            &bull; MSN: {{ $selectedAircraft->msn }}
                        </p>
                    @endif
                </div>
                <div class="text-right text-[9px] text-slate-700">
                    <div>Dicetak: {{ now()->format('d M Y H:i') }}</div>
                    <div>Total: {{ $totalCount }} | OPEN: {{ $openCount }} | CLOSED: {{ $closedCount }}</div>
                </div>
            </div>
        </div>

        <!-- Summary KPI Strip -->
        <div class="print:hidden grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 shadow-lg flex items-center justify-between">
                <div>
                    <span class="text-[11px] uppercase tracking-wider font-bold text-slate-400 block">Total DMI ({{ $regTitle }})</span>
                    <span class="text-2xl font-black text-white font-mono mt-1 block">{{ $totalCount }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-sky-500/15 border border-sky-500/30 flex items-center justify-center text-sky-400 font-bold">
                    #
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 shadow-lg flex items-center justify-between">
                <div>
                    <span class="text-[11px] uppercase tracking-wider font-bold text-amber-400 block">Status OPEN</span>
                    <span class="text-2xl font-black text-amber-300 font-mono mt-1 block">{{ $openCount }}</span>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                    Active Deferral
                </span>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/90 border border-slate-800 shadow-lg flex items-center justify-between">
                <div>
                    <span class="text-[11px] uppercase tracking-wider font-bold text-emerald-400 block">Status CLOSED</span>
                    <span class="text-2xl font-black text-emerald-300 font-mono mt-1 block">{{ $closedCount }}</span>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                    Rectified
                </span>
            </div>
        </div>

        <!-- Filter & Action Toolbar -->
        <div class="print:hidden bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <form action="{{ route('mtc.dmi') }}" method="GET" class="flex flex-wrap items-center gap-3 flex-1">
                    <div>
                        <select name="aircraft_id" onchange="this.form.submit()"
                                class="px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-rose-500">
                            <option value="all" {{ $selectedAircraftId === 'all' ? 'selected' : '' }}>Semua Pesawat</option>
                            @foreach ($aircrafts as $ac)
                                <option value="{{ $ac->id }}" {{ (string) $selectedAircraftId === (string) $ac->id ? 'selected' : '' }}>
                                    {{ $ac->registration_number }} ({{ $ac->aircraftType->name ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <select name="status"
                                class="px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-rose-500">
                            <option value="">Semua Status</option>
                            <option value="OPEN" {{ request('status') === 'OPEN' ? 'selected' : '' }}>OPEN</option>
                            <option value="CLOSED" {{ request('status') === 'CLOSED' ? 'selected' : '' }}>CLOSED</option>
                        </select>
                    </div>

                    <div>
                        <select name="category"
                                class="px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-rose-500">
                            <option value="">Semua Kategori</option>
                            @foreach (['A', 'B', 'C', 'D'] as $cat)
                                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>Cat {{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex-1 min-w-[180px]">
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="Cari DMI No, AML No, MEL Reff, Discrepancies..."
                               class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-rose-500">
                    </div>

                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition">
                        Filter
                    </button>
                </form>

                <!-- Action Buttons: Print Out, Export PDF, Input DMI -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition">
                        <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Print Out</span>
                    </button>

                    <a href="{{ route('mtc.dmi.export_pdf', array_merge(['aircraft_id' => $selectedAircraftId], request()->only(['status', 'category', 'q']))) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600/25 hover:bg-indigo-600/35 text-indigo-300 text-xs font-semibold border border-indigo-500/40 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export PDF</span>
                    </a>

                    @if ($canManageDmi)
                        <button type="button" @click="openCreateModal()"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white text-xs font-bold shadow-lg shadow-rose-600/30 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>+ Input DMI Baru</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Summary DMI Table -->
        <div class="bg-slate-900/95 border border-slate-800 rounded-2xl shadow-xl overflow-hidden print:border-0 print:rounded-none print:shadow-none">
            <div class="overflow-x-auto print:overflow-visible">
                <table class="dmi-print-table w-full text-left text-xs">
                    <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-3">No</th>
                            <th class="py-3 px-3">AC Reg</th>
                            <th class="py-3 px-3">AML Open DMI No</th>
                            <th class="py-3 px-3">DMI No</th>
                            <th class="py-3 px-3 min-w-[220px]">Discrepancies</th>
                            <th class="py-3 px-3">Open Date</th>
                            <th class="py-3 px-3">OTR No (Open)</th>
                            <th class="py-3 px-3">STA Open</th>
                            <th class="py-3 px-3">MEL Reff</th>
                            <th class="py-3 px-3 text-center">Cat</th>
                            <th class="py-3 px-3">Closed Date</th>
                            <th class="py-3 px-3">OTR No (Closed)</th>
                            <th class="py-3 px-3">STA Closed</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3 min-w-[220px]">Rectification / Troubleshooting</th>
                            @if ($canManageDmi)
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
                                    'aml_open_dmi_no' => $item->aml_open_dmi_no ?? '',
                                    'dmi_no' => $item->dmi_no,
                                    'discrepancies' => $item->discrepancies,
                                    'open_date_dmi' => $item->open_date_dmi?->format('Y-m-d') ?? '',
                                    'otr_no_open' => $item->otr_no_open ?? '',
                                    'sta_open_dmi' => $item->sta_open_dmi ?? '',
                                    'mel_reff' => $item->mel_reff ?? '',
                                    'category' => $item->category ?? '',
                                    'closed_date_dmi' => $item->closed_date_dmi?->format('Y-m-d') ?? '',
                                    'otr_no_closed' => $item->otr_no_closed ?? '',
                                    'sta_closed_dmi' => $item->sta_closed_dmi ?? '',
                                    'status' => $item->status,
                                    'rectification_troubleshooting' => $item->rectification_troubleshooting ?? '',
                                    'update_url' => route('mtc.dmi.update', $item->id),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-800/50 transition align-top">
                                <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3 font-mono font-bold text-sky-300 whitespace-nowrap">{{ $item->ac_reg }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->aml_open_dmi_no ?: '-' }}</td>
                                <td class="py-3 px-3 font-mono font-semibold text-white whitespace-nowrap">{{ $item->dmi_no }}</td>
                                <td class="py-3 px-3 text-slate-200 leading-relaxed">{{ $item->discrepancies }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->open_date_dmi?->format('d M Y') ?? '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->otr_no_open ?: '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->sta_open_dmi ?: '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->mel_reff ?: '-' }}</td>
                                <td class="py-3 px-3 text-center font-bold">{{ $item->category ?: '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->closed_date_dmi?->format('d M Y') ?? '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->otr_no_closed ?: '-' }}</td>
                                <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->sta_closed_dmi ?: '-' }}</td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if ($item->status === 'OPEN')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">OPEN</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">CLOSED</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-300 leading-relaxed">{{ $item->rectification_troubleshooting ?: '-' }}</td>
                                @if ($canManageDmi)
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button"
                                                    @click='openEditModal(@json($editPayload))'
                                                    class="px-2.5 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 text-[11px] font-semibold transition">
                                                Edit
                                            </button>
                                            <form action="{{ route('mtc.dmi.destroy', $item->id) }}" method="POST"
                                                  onsubmit="return confirm('Hapus data DMI {{ $item->dmi_no }}?')">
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
                                <td colspan="{{ $canManageDmi ? 16 : 15 }}" class="py-10 text-center text-slate-400">
                                    Belum ada data Summary DMI yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($canManageDmi)
            <!-- MODAL: Input DMI Baru -->
            <div x-show="createModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="createModalOpen = false"></div>

                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">Input Deferred Maintenance Item (DMI) Baru</h3>
                            <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form action="{{ route('mtc.dmi.store') }}" method="POST" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Unit Pesawat (AC Reg) *</label>
                                    <select name="aircraft_id" required
                                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        @foreach ($aircrafts as $ac)
                                            <option value="{{ $ac->id }}" {{ (string) $selectedAircraftId === (string) $ac->id ? 'selected' : '' }}>
                                                {{ $ac->registration_number }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">DMI No *</label>
                                    <input type="text" name="dmi_no" required placeholder="DMI-NYU-26-006"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">AML Open DMI No</label>
                                    <input type="text" name="aml_open_dmi_no" placeholder="AML-NYU-2026-0601"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Discrepancies *</label>
                                <textarea name="discrepancies" rows="2" required placeholder="Uraian temuan kerusakan / deferral..."
                                          class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Open Date DMI</label>
                                    <input type="date" name="open_date_dmi" value="{{ date('Y-m-d') }}"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">OTR No (Open)</label>
                                    <input type="text" name="otr_no_open" placeholder="OTR-CGK-1201"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">STA Open</label>
                                    <input type="text" name="sta_open_dmi" placeholder="CGK"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">MEL Reff</label>
                                    <input type="text" name="mel_reff" placeholder="34-43-01"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Category</label>
                                    <select name="category" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C" selected>C</option>
                                        <option value="D">D</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-800">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status *</label>
                                    <select name="status"
                                            x-model="createStatus"
                                            @change="if (createStatus === 'OPEN') { createClosedDate = ''; createOtrClosed = ''; createStaClosed = ''; }"
                                            required
                                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        <option value="OPEN">OPEN</option>
                                        <option value="CLOSED">CLOSED</option>
                                    </select>
                                </div>
                                <div x-show="createStatus === 'CLOSED'" x-transition style="display: none;">
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Closed Date DMI</label>
                                    <input type="date" name="closed_date_dmi" x-model="createClosedDate"
                                           :disabled="createStatus !== 'CLOSED'"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div x-show="createStatus === 'CLOSED'" x-transition style="display: none;">
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">OTR No (Closed)</label>
                                    <input type="text" name="otr_no_closed" x-model="createOtrClosed"
                                           :disabled="createStatus !== 'CLOSED'"
                                           placeholder="OTR-CGK-1255"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                                <div x-show="createStatus === 'CLOSED'" x-transition style="display: none;">
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">STA Closed</label>
                                    <input type="text" name="sta_closed_dmi" x-model="createStaClosed"
                                           :disabled="createStatus !== 'CLOSED'"
                                           placeholder="CGK"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Rectification / Troubleshooting</label>
                                <textarea name="rectification_troubleshooting" rows="2" placeholder="Catatan tindakan perbaikan atau troubleshooting..."
                                          class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400"></textarea>
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="createModalOpen = false"
                                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold">
                                    Simpan DMI
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL: Edit DMI -->
            <div x-show="editModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="editModalOpen = false"></div>

                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">
                                Edit DMI: <span class="font-mono text-amber-300" x-text="editItem.dmi_no"></span>
                            </h3>
                            <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form :action="editItem.update_url" method="POST" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Unit Pesawat (AC Reg) *</label>
                                    <select name="aircraft_id" x-model="editItem.aircraft_id" required
                                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        @foreach ($aircrafts as $ac)
                                            <option value="{{ $ac->id }}">{{ $ac->registration_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">DMI No *</label>
                                    <input type="text" name="dmi_no" x-model="editItem.dmi_no" required
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">AML Open DMI No</label>
                                    <input type="text" name="aml_open_dmi_no" x-model="editItem.aml_open_dmi_no"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Discrepancies *</label>
                                <textarea name="discrepancies" x-model="editItem.discrepancies" rows="2" required
                                          class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Open Date DMI</label>
                                    <input type="date" name="open_date_dmi" x-model="editItem.open_date_dmi"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">OTR No (Open)</label>
                                    <input type="text" name="otr_no_open" x-model="editItem.otr_no_open"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">STA Open</label>
                                    <input type="text" name="sta_open_dmi" x-model="editItem.sta_open_dmi"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">MEL Reff</label>
                                    <input type="text" name="mel_reff" x-model="editItem.mel_reff"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Category</label>
                                    <select name="category" x-model="editItem.category"
                                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C">C</option>
                                        <option value="D">D</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-800">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status *</label>
                                    <select name="status"
                                            x-model="editItem.status"
                                            @change="if (editItem.status === 'OPEN') { editItem.closed_date_dmi = ''; editItem.otr_no_closed = ''; editItem.sta_closed_dmi = ''; }"
                                            required
                                            class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                        <option value="OPEN">OPEN</option>
                                        <option value="CLOSED">CLOSED</option>
                                    </select>
                                </div>
                                <div x-show="editItem.status === 'CLOSED'" x-transition style="display: none;">
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Closed Date DMI</label>
                                    <input type="date" name="closed_date_dmi" x-model="editItem.closed_date_dmi"
                                           :disabled="editItem.status !== 'CLOSED'"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div x-show="editItem.status === 'CLOSED'" x-transition style="display: none;">
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">OTR No (Closed)</label>
                                    <input type="text" name="otr_no_closed" x-model="editItem.otr_no_closed"
                                           :disabled="editItem.status !== 'CLOSED'"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                                <div x-show="editItem.status === 'CLOSED'" x-transition style="display: none;">
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">STA Closed</label>
                                    <input type="text" name="sta_closed_dmi" x-model="editItem.sta_closed_dmi"
                                           :disabled="editItem.status !== 'CLOSED'"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Rectification / Troubleshooting</label>
                                <textarea name="rectification_troubleshooting" x-model="editItem.rectification_troubleshooting" rows="2"
                                          class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea>
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="editModalOpen = false"
                                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-app-layout>
