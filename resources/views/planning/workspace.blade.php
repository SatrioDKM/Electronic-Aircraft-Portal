@php
    $tabMeta = [
        'ad_sb' => ['label' => '1. AD / SB', 'count' => $adSbs->count()],
        'component_list' => ['label' => '2. Component List', 'count' => $componentLists->count()],
        'component_status' => ['label' => '3. Component Status (OC/CM)', 'count' => $componentStatuses->count()],
        'part_time' => ['label' => '4. Part Time Component', 'count' => $partTimeComponents->count()],
        'cpcp' => ['label' => '5. Last Due & Next Due (CPCP)', 'count' => $cpcpItems->count()],
        'llp' => ['label' => '6. Life Limit Part (LLP)', 'count' => $llpComponents->count()],
    ];

    $scopeSummaryLabel = match ($scopeFilter) {
        'all' => 'Semua Scope (1-2-1-3)',
        'aircraft' => 'Pesawat (1)',
        'engine' => 'Engine (2)',
        'apu' => 'APU (1)',
        'landing_gear' => 'Landing Gear (3)',
        default => $scopes->firstWhere('id', (int) $scopeFilter)?->name ?? 'Filtered Scope',
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('engineering.aircrafts') }}"
               class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 transition shrink-0"
               title="Kembali ke Master Pesawat">
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-base sm:text-xl font-black tracking-wide text-white truncate">
                        Workspace Planning &mdash; <span class="font-mono text-amber-300">{{ $aircraft->registration_number }}</span>
                    </h1>
                    <span class="hidden sm:inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30 shrink-0">
                        Scope 1-2-1-3
                    </span>
                </div>
                <p class="text-[11px] sm:text-xs text-slate-400 truncate">
                    {{ $aircraft->aircraftType->manufacturer->name ?? '-' }} {{ $aircraft->aircraftType->name ?? '-' }} &bull;
                    MSN: <span class="font-mono text-slate-200">{{ $aircraft->msn }}</span>
                </p>
            </div>
        </div>
    </x-slot>

    <style>
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            body { background: #ffffff !important; color: #000000 !important; font-size: 9px !important; }
            main { padding: 0 !important; background: #ffffff !important; overflow: visible !important; }
            .plan-print-table { width: 100% !important; border-collapse: collapse !important; background: #ffffff !important; color: #000000 !important; }
            .plan-print-table th, .plan-print-table td {
                border: 1px solid #334155 !important; padding: 4px 5px !important; color: #000000 !important;
                background: #ffffff !important; font-size: 8px !important; white-space: normal !important;
            }
            .plan-print-table thead th { background: #e2e8f0 !important; font-weight: 700 !important; }
        }
    </style>

    <div x-data="{
        activeTab: '{{ $activeTab }}',
        createModalOpen: false,
        editModalOpen: false,
        overhaulModalOpen: false,
        overhaulItem: { id: null, part_no: '', serial_no: '', tso: 0, cso: 0, url: '' },
        editRecord: {},
        adSbType: 'AD',
        editAdSbType: 'AD',
        openCreate() {
            this.adSbType = 'AD';
            this.createModalOpen = true;
        },
        openEdit(record) {
            this.editRecord = { ...record };
            if (record.record_type) this.editAdSbType = record.record_type;
            this.editModalOpen = true;
        },
        openOverhaul(item) {
            this.overhaulItem = item;
            this.overhaulModalOpen = true;
        },
        previewEvidence(streamUrl, title, downloadUrl, isPdf) {
            if (window.openEapEvidencePreview) {
                window.openEapEvidencePreview(streamUrl, title, downloadUrl, isPdf);
            }
        }
    }" class="space-y-5">

        @if (isset($errors) && $errors->any())
            <div class="print:hidden p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
                <p class="font-bold">Terjadi kesalahan validasi:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Print-Only Header (Always includes AC Reg, Current TSN, Current CSN, Print Timestamp) -->
        <div class="hidden print:block mb-3 border-b-2 border-slate-800 pb-2">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-base font-bold text-black uppercase">{{ $tabMeta[$activeTab]['label'] }} &mdash; {{ $aircraft->registration_number }}</h1>
                    <p class="text-[10px] text-slate-700">
                        {{ $aircraft->aircraftType->manufacturer->name ?? '' }} {{ $aircraft->aircraftType->name ?? '' }}
                        &bull; MSN: {{ $aircraft->msn }} &bull; Scope: {{ $scopeSummaryLabel }}
                    </p>
                </div>
                <div class="text-right text-[9px] text-slate-700">
                    <div><strong>TSN:</strong> {{ number_format($aircraft->total_fh, 2) }} FH &nbsp;|&nbsp; <strong>CSN:</strong> {{ number_format($aircraft->total_fc) }} FC</div>
                    <div><strong>Tanggal &amp; Waktu Cetak:</strong> {{ now()->format('d M Y H:i:s') }} UTC</div>
                </div>
            </div>
        </div>

        <!-- 0. Aircraft Context & TSN/CSN Summary Bar (Responsive Desktop & Mobile) -->
        <div class="print:hidden bg-slate-900/95 border border-slate-800 rounded-2xl p-4 shadow-xl">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-3 flex-1">
                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Current TSN (Hours)</span>
                        <span class="text-sm sm:text-base font-black font-mono text-sky-300">{{ number_format($aircraft->total_fh, 2) }} FH</span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Current CSN (Cycles)</span>
                        <span class="text-sm sm:text-base font-black font-mono text-purple-300">{{ number_format($aircraft->total_fc) }} FC</span>
                    </div>
                    <div class="col-span-2 sm:col-span-1 px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Active Scope Filter</span>
                        <span class="text-xs sm:text-sm font-bold text-amber-300">{{ $scopeSummaryLabel }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <label class="text-[11px] font-semibold text-slate-400 whitespace-nowrap">Ganti Unit:</label>
                    <select onchange="if(this.value) window.location.href=this.value"
                            class="w-full md:w-auto px-3 py-2 text-xs font-semibold rounded-xl bg-slate-950 border border-slate-700 text-slate-100 focus:ring-2 focus:ring-amber-500">
                        @foreach ($allAircrafts as $ac)
                            <option value="{{ route('engineering.aircrafts.planning', ['aircraft' => $ac->id, 'tab' => $activeTab]) }}"
                                    {{ $ac->id === $aircraft->id ? 'selected' : '' }}>
                                {{ $ac->registration_number }} ({{ $ac->aircraftType->name ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- 1. Asset Scope Selector (1 - 2 - 1 - 3) -->
        <div class="print:hidden bg-slate-900/95 border border-slate-800 rounded-2xl p-4 shadow-xl space-y-3">
            <div class="flex flex-col gap-2.5">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0 sm:flex-wrap">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mr-1 shrink-0">Scope (1-2-1-3):</span>

                    @php
                        $scopeGroups = [
                            'all' => 'Semua (' . $scopes->count() . ')',
                            'aircraft' => 'Pesawat (1)',
                            'engine' => 'Engine (2)',
                            'apu' => 'APU (1)',
                            'landing_gear' => 'Landing Gear (3)',
                        ];
                    @endphp
                    @foreach ($scopeGroups as $key => $label)
                        <a href="{{ route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => $activeTab, 'scope' => $key, 'q' => $search]) }}"
                           class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $scopeFilter === $key ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' : 'bg-slate-950 text-slate-300 border-slate-800 hover:bg-slate-800' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <!-- Individual Sub-Scope Chips -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 sm:flex-wrap">
                    @foreach ($scopes as $sc)
                        <a href="{{ route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => $activeTab, 'scope' => $sc->id, 'q' => $search]) }}"
                           class="shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-lg text-[11px] font-medium border transition {{ (string) $scopeFilter === (string) $sc->id ? 'bg-sky-600/25 text-sky-300 border-sky-500/40' : 'bg-slate-950/70 text-slate-400 border-slate-800 hover:text-slate-200' }}">
                            {{ $sc->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 2. 6-Tab Navigation + Search + Print/Export/Add Toolbar -->
        <div class="print:hidden bg-slate-900/95 border border-slate-800 rounded-2xl p-4 shadow-xl space-y-4">
            <div class="flex items-center gap-2 overflow-x-auto border-b border-slate-800 pb-3 sm:flex-wrap">
                @foreach ($tabMeta as $key => $meta)
                    <a href="{{ route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => $key, 'scope' => $scopeFilter, 'q' => $search]) }}"
                       class="shrink-0 whitespace-nowrap inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ $activeTab === $key ? 'bg-sky-600 text-white border-sky-500 shadow-lg shadow-sky-600/25' : 'bg-slate-950/80 text-slate-300 border-slate-800 hover:bg-slate-800' }}">
                        <span>{{ $meta['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono {{ $activeTab === $key ? 'bg-white/20 text-white' : 'bg-slate-800 text-slate-400' }}">
                            {{ $meta['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <form action="{{ route('engineering.aircrafts.planning', $aircraft) }}" method="GET" class="flex items-center gap-2 flex-1">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <input type="hidden" name="scope" value="{{ $scopeFilter }}">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari Part No, AD/SB No, Reference, Description..."
                           class="flex-1 min-w-0 px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition shrink-0">
                        Cari
                    </button>
                </form>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition">
                        Print Out
                    </button>
                    <a href="{{ route('engineering.aircrafts.planning.export_pdf', ['aircraft' => $aircraft->id, 'tab' => $activeTab, 'scope' => $scopeFilter]) }}"
                       class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600/25 hover:bg-indigo-600/35 text-indigo-300 text-xs font-semibold border border-indigo-500/40 transition">
                        Export PDF
                    </a>
                    @if ($canManage)
                        <button type="button" @click="openCreate()"
                                class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-xs font-bold shadow-lg shadow-amber-600/25 transition">
                            + Input Data Baru
                        </button>
                    @endif
                </div>
            </div>

            <p class="sm:hidden text-[11px] text-slate-400 italic">
                Tip: Geser tabel secara horizontal ke kanan/kiri untuk melihat seluruh kolom.
            </p>
        </div>

        <!-- 3. Active Tab Data Table -->
        <div class="bg-slate-900/95 border border-slate-800 rounded-2xl shadow-xl overflow-hidden print:border-0 print:rounded-none print:shadow-none">
            <div class="overflow-x-auto print:overflow-visible">
                @if ($activeTab === 'ad_sb')
                    <table class="plan-print-table w-full text-left text-xs">
                        <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3">No</th>
                                <th class="py-3 px-3">Scope Aset</th>
                                <th class="py-3 px-3">Tipe</th>
                                <th class="py-3 px-3">AD / SB No</th>
                                <th class="py-3 px-3">ATA</th>
                                <th class="py-3 px-3">DAAO / Ref</th>
                                <th class="py-3 px-3">Effective</th>
                                <th class="py-3 px-3 min-w-[180px]">Description</th>
                                <th class="py-3 px-3">Last Compliance</th>
                                <th class="py-3 px-3">Repeat / Next Due</th>
                                <th class="py-3 px-3">Remaining</th>
                                <th class="py-3 px-3 text-center">Status</th>
                                <th class="py-3 px-3">Jobcard</th>
                                <th class="print:hidden py-3 px-3 text-center">Evidence</th>
                                @if ($canManage)<th class="print:hidden py-3 px-3 text-center">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80 text-slate-200">
                            @forelse ($adSbs as $idx => $item)
                                @php
                                    $payload = [
                                        'id' => $item->id,
                                        'planning_asset_scope_id' => (string) $item->planning_asset_scope_id,
                                        'record_type' => $item->record_type,
                                        'ad_no' => $item->ad_no ?? '',
                                        'sb_no' => $item->sb_no ?? '',
                                        'related_ad_no' => $item->related_ad_no ?? '',
                                        'asb_sb_ref' => $item->asb_sb_ref ?? '',
                                        'ata' => $item->ata ?? '',
                                        'daao' => $item->daao ?? '',
                                        'effective_date' => $item->effective_date?->format('Y-m-d') ?? '',
                                        'description' => $item->description,
                                        'embodied_doc' => $item->embodied_doc ?? '',
                                        'last_compliance_hrs' => $item->last_compliance_hrs ?? '',
                                        'last_compliance_cyc' => $item->last_compliance_cyc ?? '',
                                        'last_compliance_date' => $item->last_compliance_date?->format('Y-m-d') ?? '',
                                        'repeat_interval' => $item->repeat_interval ?? '',
                                        'next_due' => $item->next_due ?? '',
                                        'remaining' => $item->remaining ?? '',
                                        'status' => $item->status,
                                        'remarks' => $item->remarks ?? '',
                                        'jobcard_id' => $item->jobcard_id ? (string) $item->jobcard_id : '',
                                        'evidence_name' => $item->evidence_name ?? '',
                                        'update_url' => route('engineering.aircrafts.planning.update', [$aircraft->id, 'ad_sb', $item->id]),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-800/40 align-top">
                                    <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-3 whitespace-nowrap font-semibold text-amber-300">{{ $item->assetScope?->name ?? '-' }}</td>
                                    <td class="py-3 px-3"><span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] font-bold">{{ $item->record_type }}</span></td>
                                    <td class="py-3 px-3 font-mono font-bold text-white whitespace-nowrap">{{ $item->record_type === 'AD' ? ($item->ad_no ?: '-') : ($item->sb_no ?: '-') }}</td>
                                    <td class="py-3 px-3 font-mono">{{ $item->ata ?: '-' }}</td>
                                    <td class="py-3 px-3 text-[11px]">
                                        <div>{{ $item->daao ?: ($item->related_ad_no ?: '-') }}</div>
                                        @if ($item->asb_sb_ref)<div class="text-slate-400 font-mono">Ref: {{ $item->asb_sb_ref }}</div>@endif
                                        @if ($item->embodied_doc)<div class="text-slate-400 font-mono">Doc: {{ $item->embodied_doc }}</div>@endif
                                    </td>
                                    <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->effective_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="py-3 px-3">{{ $item->description }}</td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        @if ($item->last_compliance_hrs || $item->last_compliance_cyc || $item->last_compliance_date)
                                            <div>{{ $item->last_compliance_hrs ? $item->last_compliance_hrs . ' FH' : '' }} {{ $item->last_compliance_cyc ? '/ ' . $item->last_compliance_cyc . ' FC' : '' }}</div>
                                            <div class="text-slate-400">{{ $item->last_compliance_date?->format('d M Y') ?? '' }}</div>
                                        @else - @endif
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px]">
                                        <div>{{ $item->repeat_interval ?: '-' }}</div>
                                        <div class="text-sky-300">{{ $item->next_due ?: '' }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->remaining ?: '-' }}</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ strtoupper($item->status) === 'CLOSED' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300' }}">{{ $item->status }}</span>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        @if ($item->jobCard)
                                            <a href="{{ route('mtc.routine', ['wp_id' => $item->jobCard->work_package_id]) }}#jc-{{ $item->jobCard->id }}"
                                               class="px-2 py-0.5 rounded bg-sky-500/15 text-sky-300 border border-sky-500/30 font-mono text-[10px] font-bold">{{ $item->jobCard->jc_number }}</a>
                                        @else - @endif
                                    </td>
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        @if ($item->evidence_path)
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click="previewEvidence('{{ route('engineering.aircrafts.planning.evidence.stream', [$aircraft->id, 'ad_sb', $item->id]) }}', 'Evidence AD/SB', '{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'ad_sb', $item->id]) }}', {{ $item->isPdfEvidence() ? 'true' : 'false' }})"
                                                        class="px-2 py-1 rounded bg-sky-600/20 text-sky-300 text-[11px] font-semibold">Preview</button>
                                                <a href="{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'ad_sb', $item->id]) }}" download
                                                   class="px-2 py-1 rounded bg-slate-800 text-slate-200 text-[11px] font-semibold">Download</a>
                                            </div>
                                        @else <span class="text-slate-500">-</span> @endif
                                    </td>
                                    @if ($canManage)
                                        <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click='openEdit(@json($payload))' class="px-2 py-1 rounded bg-amber-500/15 text-amber-300 text-[11px] font-semibold">Edit</button>
                                                <form action="{{ route('engineering.aircrafts.planning.destroy', [$aircraft->id, 'ad_sb', $item->id]) }}" method="POST" onsubmit="return confirm('Hapus item ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 text-rose-300 text-[11px] font-semibold">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="15" class="py-8 text-center text-slate-400">Belum ada data AD/SB pada scope ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif ($activeTab === 'component_list' || $activeTab === 'component_status')
                    @php
                        $rows = $activeTab === 'component_list' ? $componentLists : $componentStatuses;
                    @endphp
                    <table class="plan-print-table w-full text-left text-xs">
                        <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3">No</th>
                                <th class="py-3 px-3">Scope Aset</th>
                                <th class="py-3 px-3">ATA</th>
                                <th class="py-3 px-3">Part No</th>
                                <th class="py-3 px-3">Serial No</th>
                                <th class="py-3 px-3 min-w-[200px]">Description</th>
                                <th class="py-3 px-3">Position</th>
                                <th class="py-3 px-3">Date Installed</th>
                                <th class="print:hidden py-3 px-3 text-center">Evidence</th>
                                @if ($canManage)<th class="print:hidden py-3 px-3 text-center">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80 text-slate-200">
                            @forelse ($rows as $idx => $item)
                                @php
                                    $payload = [
                                        'id' => $item->id,
                                        'planning_asset_scope_id' => (string) $item->planning_asset_scope_id,
                                        'ata' => $item->ata,
                                        'part_no' => $item->part_no,
                                        'serial_no' => $item->serial_no ?? '',
                                        'description' => $item->description,
                                        'position' => $item->position ?? '',
                                        'date_installed' => $item->date_installed?->format('Y-m-d') ?? '',
                                        'evidence_name' => $item->evidence_name ?? '',
                                        'update_url' => route('engineering.aircrafts.planning.update', [$aircraft->id, $activeTab, $item->id]),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-800/40 align-top">
                                    <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-3 whitespace-nowrap font-semibold text-amber-300">{{ $item->assetScope?->name ?? '-' }}</td>
                                    <td class="py-3 px-3 font-mono">{{ $item->ata }}</td>
                                    <td class="py-3 px-3 font-mono font-bold text-white">{{ $item->part_no }}</td>
                                    <td class="py-3 px-3 font-mono">{{ $item->serial_no ?: '-' }}</td>
                                    <td class="py-3 px-3">{{ $item->description }}</td>
                                    <td class="py-3 px-3">{{ $item->position ?: '-' }}</td>
                                    <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->date_installed?->format('d M Y') ?? '-' }}</td>
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        @if ($item->evidence_path)
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click="previewEvidence('{{ route('engineering.aircrafts.planning.evidence.stream', [$aircraft->id, $activeTab, $item->id]) }}', 'Evidence {{ addslashes($item->part_no) }}', '{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, $activeTab, $item->id]) }}', {{ $item->isPdfEvidence() ? 'true' : 'false' }})"
                                                        class="px-2 py-1 rounded bg-sky-600/20 text-sky-300 text-[11px] font-semibold">Preview</button>
                                                <a href="{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, $activeTab, $item->id]) }}" download
                                                   class="px-2 py-1 rounded bg-slate-800 text-slate-200 text-[11px] font-semibold">Download</a>
                                            </div>
                                        @else <span class="text-slate-500">-</span> @endif
                                    </td>
                                    @if ($canManage)
                                        <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click='openEdit(@json($payload))' class="px-2 py-1 rounded bg-amber-500/15 text-amber-300 text-[11px] font-semibold">Edit</button>
                                                <form action="{{ route('engineering.aircrafts.planning.destroy', [$aircraft->id, $activeTab, $item->id]) }}" method="POST" onsubmit="return confirm('Hapus item ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 text-rose-300 text-[11px] font-semibold">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="10" class="py-8 text-center text-slate-400">Belum ada data komponen pada scope ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif ($activeTab === 'part_time')
                    <table class="plan-print-table w-full text-left text-xs">
                        <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3">No</th>
                                <th class="py-3 px-3">Scope Aset</th>
                                <th class="py-3 px-3">ATA / Part &amp; Serial</th>
                                <th class="py-3 px-3 min-w-[160px]">Description / Pos</th>
                                <th class="py-3 px-3">Spec Limit &amp; Basis</th>
                                <th class="py-3 px-3">Installed / Last Work</th>
                                <th class="py-3 px-3">Running (TSN/TSO)</th>
                                <th class="py-3 px-3">Remaining</th>
                                <th class="py-3 px-3">Expired / Forecast</th>
                                <th class="py-3 px-3">Overhaul</th>
                                <th class="print:hidden py-3 px-3 text-center">Evidence</th>
                                @if ($canManage)<th class="print:hidden py-3 px-3 text-center">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80 text-slate-200">
                            @forelse ($partTimeComponents as $idx => $item)
                                @php
                                    $payload = [
                                        'id' => $item->id,
                                        'planning_asset_scope_id' => (string) $item->planning_asset_scope_id,
                                        'ata' => $item->ata,
                                        'part_no' => $item->part_no,
                                        'serial_no' => $item->serial_no ?? '',
                                        'description' => $item->description,
                                        'position' => $item->position ?? '',
                                        'spec_limit_fh' => $item->spec_limit_fh,
                                        'spec_limit_fc' => $item->spec_limit_fc,
                                        'spec_limit_days' => $item->spec_limit_days,
                                        'spec_limit_label' => $item->spec_limit_label ?? '',
                                        'tracking_basis' => $item->tracking_basis,
                                        'installed_date' => $item->installed_date?->format('Y-m-d') ?? '',
                                        'last_work_done_date' => $item->last_work_done_date?->format('Y-m-d') ?? '',
                                        'running_hours' => $item->running_hours,
                                        'running_cycles' => $item->running_cycles,
                                        'running_days' => $item->running_days,
                                        'tso_hours' => $item->tso_hours,
                                        'cso_cycles' => $item->cso_cycles,
                                        'expired_date' => $item->expired_date?->format('Y-m-d') ?? '',
                                        'forecast_date' => $item->forecast_date?->format('Y-m-d') ?? '',
                                        'evidence_name' => $item->evidence_name ?? '',
                                        'update_url' => route('engineering.aircrafts.planning.update', [$aircraft->id, 'part_time', $item->id]),
                                    ];
                                    $overhaulPayload = [
                                        'id' => $item->id,
                                        'part_no' => $item->part_no,
                                        'serial_no' => $item->serial_no ?? '-',
                                        'tso' => (float) $item->tso_hours,
                                        'cso' => (int) $item->cso_cycles,
                                        'url' => route('engineering.aircrafts.planning.overhaul', [$aircraft->id, $item->id]),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-800/40 align-top">
                                    <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-3 whitespace-nowrap font-semibold text-amber-300">{{ $item->assetScope?->name ?? '-' }}</td>
                                    <td class="py-3 px-3 font-mono">
                                        <div class="text-slate-400">ATA {{ $item->ata }}</div>
                                        <div class="font-bold text-white">{{ $item->part_no }}</div>
                                        <div class="text-[11px] text-slate-400">S/N: {{ $item->serial_no ?: '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-medium text-white">{{ $item->description }}</div>
                                        @if ($item->position)<div class="text-[11px] text-slate-400">Pos: {{ $item->position }}</div>@endif
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px]">
                                        <div>{{ $item->spec_limit_label ?: (($item->spec_limit_fh ? $item->spec_limit_fh.' FH ' : '') . ($item->spec_limit_fc ? $item->spec_limit_fc.' FC' : '')) }}</div>
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-sky-500/15 text-sky-300 text-[10px]">Basis: {{ $item->tracking_basis }}</span>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        <div>Inst: {{ $item->installed_date?->format('d M Y') ?? '-' }}</div>
                                        <div class="text-slate-400">Work: {{ $item->last_work_done_date?->format('d M Y') ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        <div>Run: {{ number_format($item->running_hours, 1) }} FH / {{ $item->running_cycles }} FC</div>
                                        <div class="text-emerald-300">TSO: {{ number_format($item->tso_hours, 1) }} / CSO: {{ $item->cso_cycles }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap font-bold text-sky-300">
                                        @if ($item->remaining_hours !== null)<div>{{ number_format($item->remaining_hours, 1) }} FH</div>@endif
                                        @if ($item->remaining_cycles !== null)<div>{{ number_format($item->remaining_cycles) }} FC</div>@endif
                                        @if ($item->remaining_days !== null)<div>{{ $item->remaining_days }} Days</div>@endif
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        <div>Exp: {{ $item->expired_date?->format('d M Y') ?? '-' }}</div>
                                        <div class="text-amber-300">Fcst: {{ $item->forecast_date?->format('d M Y') ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-[11px] whitespace-nowrap">
                                        <div>{{ $item->overhaul_count }}x OH</div>
                                        @if ($item->last_overhaul_date)<div class="text-slate-400">{{ $item->last_overhaul_date->format('d M Y') }}</div>@endif
                                    </td>
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        @if ($item->evidence_path)
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click="previewEvidence('{{ route('engineering.aircrafts.planning.evidence.stream', [$aircraft->id, 'part_time', $item->id]) }}', 'Evidence {{ addslashes($item->part_no) }}', '{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'part_time', $item->id]) }}', {{ $item->isPdfEvidence() ? 'true' : 'false' }})"
                                                        class="px-2 py-1 rounded bg-sky-600/20 text-sky-300 text-[11px] font-semibold">Preview</button>
                                                <a href="{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'part_time', $item->id]) }}" download
                                                   class="px-2 py-1 rounded bg-slate-800 text-slate-200 text-[11px] font-semibold">Download</a>
                                            </div>
                                        @else <span class="text-slate-500">-</span> @endif
                                    </td>
                                    @if ($canManage)
                                        <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click='openOverhaul(@json($overhaulPayload))'
                                                        class="px-2 py-1 rounded bg-emerald-500/15 text-emerald-300 text-[11px] font-semibold">Overhaul</button>
                                                <button type="button" @click='openEdit(@json($payload))' class="px-2 py-1 rounded bg-amber-500/15 text-amber-300 text-[11px] font-semibold">Edit</button>
                                                <form action="{{ route('engineering.aircrafts.planning.destroy', [$aircraft->id, 'part_time', $item->id]) }}" method="POST" onsubmit="return confirm('Hapus item ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 text-rose-300 text-[11px] font-semibold">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="12" class="py-8 text-center text-slate-400">Belum ada data Part Time Component pada scope ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif ($activeTab === 'cpcp')
                    <table class="plan-print-table w-full text-left text-xs">
                        <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3">No</th>
                                <th class="py-3 px-3">Scope Aset</th>
                                <th class="py-3 px-3">MFG Reference</th>
                                <th class="py-3 px-3 min-w-[200px]">Description</th>
                                <th class="py-3 px-3">Task / MH</th>
                                <th class="py-3 px-3">Interval</th>
                                <th class="py-3 px-3">Last Done</th>
                                <th class="py-3 px-3">Next Due</th>
                                <th class="py-3 px-3">Remaining</th>
                                <th class="py-3 px-3">Forecast</th>
                                <th class="py-3 px-3 text-center">CPCP / Status</th>
                                <th class="print:hidden py-3 px-3 text-center">Evidence</th>
                                @if ($canManage)<th class="print:hidden py-3 px-3 text-center">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80 text-slate-200">
                            @forelse ($cpcpItems as $idx => $item)
                                @php
                                    $payload = [
                                        'id' => $item->id,
                                        'planning_asset_scope_id' => (string) $item->planning_asset_scope_id,
                                        'mfg_reference' => $item->mfg_reference,
                                        'description' => $item->description,
                                        'task_man_hours' => $item->task_man_hours ?? '',
                                        'interval_repeat' => $item->interval_repeat ?? '',
                                        'last_done_date' => $item->last_done_date?->format('Y-m-d') ?? '',
                                        'last_done_hours' => $item->last_done_hours,
                                        'last_done_cycles' => $item->last_done_cycles,
                                        'next_due_date' => $item->next_due_date?->format('Y-m-d') ?? '',
                                        'next_due_hours' => $item->next_due_hours,
                                        'next_due_cycles' => $item->next_due_cycles,
                                        'forecast_date' => $item->forecast_date?->format('Y-m-d') ?? '',
                                        'forecast_note' => $item->forecast_note ?? '',
                                        'is_cpcp' => (bool) $item->is_cpcp,
                                        'status' => $item->status,
                                        'evidence_name' => $item->evidence_name ?? '',
                                        'update_url' => route('engineering.aircrafts.planning.update', [$aircraft->id, 'cpcp', $item->id]),
                                    ];
                                @endphp
                                <tr class="hover:bg-slate-800/40 align-top">
                                    <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-3 whitespace-nowrap font-semibold text-amber-300">{{ $item->assetScope?->name ?? '-' }}</td>
                                    <td class="py-3 px-3 font-mono font-bold text-white whitespace-nowrap">{{ $item->mfg_reference }}</td>
                                    <td class="py-3 px-3">{{ $item->description }}</td>
                                    <td class="py-3 px-3 font-mono">{{ $item->task_man_hours ?: '-' }}</td>
                                    <td class="py-3 px-3 font-mono">{{ $item->interval_repeat ?: '-' }}</td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        <div>{{ $item->last_done_date?->format('d M Y') ?? '-' }}</div>
                                        <div class="text-slate-400">{{ $item->last_done_hours !== null ? number_format($item->last_done_hours, 1) . ' FH' : '' }} {{ $item->last_done_cycles !== null ? '/ ' . $item->last_done_cycles . ' FC' : '' }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        <div>{{ $item->next_due_date?->format('d M Y') ?? '-' }}</div>
                                        <div class="text-sky-300">{{ $item->next_due_hours !== null ? number_format($item->next_due_hours, 1) . ' FH' : '' }} {{ $item->next_due_cycles !== null ? '/ ' . $item->next_due_cycles . ' FC' : '' }}</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono font-bold text-emerald-300 text-[11px]">{{ $item->remaining_summary ?: '-' }}</td>
                                    <td class="py-3 px-3 text-[11px]">
                                        <div class="font-mono">{{ $item->forecast_date?->format('d M Y') ?? '-' }}</div>
                                        @if ($item->forecast_note)<div class="text-slate-400">{{ $item->forecast_note }}</div>@endif
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        @if ($item->is_cpcp)<span class="px-1.5 py-0.5 rounded bg-purple-500/15 text-purple-300 text-[10px] font-bold mr-1">CPCP</span>@endif
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-300">{{ $item->status }}</span>
                                    </td>
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        @if ($item->evidence_path)
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click="previewEvidence('{{ route('engineering.aircrafts.planning.evidence.stream', [$aircraft->id, 'cpcp', $item->id]) }}', 'Evidence {{ addslashes($item->mfg_reference) }}', '{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'cpcp', $item->id]) }}', {{ $item->isPdfEvidence() ? 'true' : 'false' }})"
                                                        class="px-2 py-1 rounded bg-sky-600/20 text-sky-300 text-[11px] font-semibold">Preview</button>
                                                <a href="{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'cpcp', $item->id]) }}" download
                                                   class="px-2 py-1 rounded bg-slate-800 text-slate-200 text-[11px] font-semibold">Download</a>
                                            </div>
                                        @else <span class="text-slate-500">-</span> @endif
                                    </td>
                                    @if ($canManage)
                                        <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click='openEdit(@json($payload))' class="px-2 py-1 rounded bg-amber-500/15 text-amber-300 text-[11px] font-semibold">Edit</button>
                                                <form action="{{ route('engineering.aircrafts.planning.destroy', [$aircraft->id, 'cpcp', $item->id]) }}" method="POST" onsubmit="return confirm('Hapus item ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 text-rose-300 text-[11px] font-semibold">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="13" class="py-8 text-center text-slate-400">Belum ada data CPCP / Last Due &amp; Next Due pada scope ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif ($activeTab === 'llp')
                    <table class="plan-print-table w-full text-left text-xs">
                        <thead class="bg-slate-950/90 text-slate-300 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3">No</th>
                                <th class="py-3 px-3">Scope Aset</th>
                                <th class="py-3 px-3">ATA / Part &amp; Serial</th>
                                <th class="py-3 px-3 min-w-[180px]">Description / Pos</th>
                                <th class="py-3 px-3">Installed</th>
                                <th class="py-3 px-3">Life Limit</th>
                                <th class="py-3 px-3">Current TSN / CSN</th>
                                <th class="py-3 px-3">Remaining</th>
                                <th class="py-3 px-3">Expired / Status</th>
                                <th class="print:hidden py-3 px-3 text-center">Evidence</th>
                                @if ($canManage)<th class="print:hidden py-3 px-3 text-center">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80 text-slate-200">
                            @forelse ($llpComponents as $idx => $item)
                                @php
                                    $payload = [
                                        'id' => $item->id,
                                        'planning_asset_scope_id' => (string) $item->planning_asset_scope_id,
                                        'ata' => $item->ata,
                                        'part_no' => $item->part_no,
                                        'serial_no' => $item->serial_no ?? '',
                                        'description' => $item->description,
                                        'position' => $item->position ?? '',
                                        'installed_date' => $item->installed_date?->format('Y-m-d') ?? '',
                                        'life_limit_hours' => $item->life_limit_hours,
                                        'life_limit_cycles' => $item->life_limit_cycles,
                                        'life_limit_days' => $item->life_limit_days,
                                        'life_limit_label' => $item->life_limit_label ?? '',
                                        'current_tsn' => $item->current_tsn,
                                        'current_csn' => $item->current_csn,
                                        'expired_date' => $item->expired_date?->format('Y-m-d') ?? '',
                                        'evidence_name' => $item->evidence_name ?? '',
                                        'update_url' => route('engineering.aircrafts.planning.update', [$aircraft->id, 'llp', $item->id]),
                                    ];
                                    $critical = $item->isCritical();
                                @endphp
                                <tr class="hover:bg-slate-800/40 align-top {{ $critical ? 'bg-rose-500/5' : '' }}">
                                    <td class="py-3 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-3 whitespace-nowrap font-semibold text-amber-300">{{ $item->assetScope?->name ?? '-' }}</td>
                                    <td class="py-3 px-3 font-mono">
                                        <div class="text-slate-400">ATA {{ $item->ata }}</div>
                                        <div class="font-bold text-white">{{ $item->part_no }}</div>
                                        <div class="text-[11px] text-slate-400">S/N: {{ $item->serial_no ?: '-' }}</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-medium text-white">{{ $item->description }}</div>
                                        @if ($item->position)<div class="text-[11px] text-slate-400">Pos: {{ $item->position }}</div>@endif
                                    </td>
                                    <td class="py-3 px-3 font-mono whitespace-nowrap">{{ $item->installed_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="py-3 px-3 font-mono text-[11px]">
                                        {{ $item->life_limit_label ?: (($item->life_limit_hours ? number_format($item->life_limit_hours, 1).' FH ' : '') . ($item->life_limit_cycles ? number_format($item->life_limit_cycles).' FC' : '')) }}
                                    </td>
                                    <td class="py-3 px-3 font-mono text-[11px] whitespace-nowrap">
                                        <div>TSN: {{ number_format($item->current_tsn, 2) }} FH</div>
                                        <div>CSN: {{ number_format($item->current_csn) }} FC</div>
                                    </td>
                                    <td class="py-3 px-3 font-mono font-bold text-[11px] whitespace-nowrap {{ $critical ? 'text-rose-400' : 'text-emerald-300' }}">
                                        @if ($item->remaining_hours !== null)<div>{{ number_format($item->remaining_hours, 2) }} FH</div>@endif
                                        @if ($item->remaining_cycles !== null)<div>{{ number_format($item->remaining_cycles) }} FC</div>@endif
                                        @if ($item->remaining_days !== null)<div>{{ $item->remaining_days }} Days</div>@endif
                                    </td>
                                    <td class="py-3 px-3 text-[11px] whitespace-nowrap">
                                        <div class="font-mono">{{ $item->expired_date?->format('d M Y') ?? '-' }}</div>
                                        @if ($critical)
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/40">CRITICAL</span>
                                        @else
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-300">NORMAL</span>
                                        @endif
                                    </td>
                                    <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                        @if ($item->evidence_path)
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click="previewEvidence('{{ route('engineering.aircrafts.planning.evidence.stream', [$aircraft->id, 'llp', $item->id]) }}', 'Evidence LLP {{ addslashes($item->part_no) }}', '{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'llp', $item->id]) }}', {{ $item->isPdfEvidence() ? 'true' : 'false' }})"
                                                        class="px-2 py-1 rounded bg-sky-600/20 text-sky-300 text-[11px] font-semibold">Preview</button>
                                                <a href="{{ route('engineering.aircrafts.planning.evidence.download', [$aircraft->id, 'llp', $item->id]) }}" download
                                                   class="px-2 py-1 rounded bg-slate-800 text-slate-200 text-[11px] font-semibold">Download</a>
                                            </div>
                                        @else <span class="text-slate-500">-</span> @endif
                                    </td>
                                    @if ($canManage)
                                        <td class="print:hidden py-3 px-3 text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1">
                                                <button type="button" @click='openEdit(@json($payload))' class="px-2 py-1 rounded bg-amber-500/15 text-amber-300 text-[11px] font-semibold">Edit</button>
                                                <form action="{{ route('engineering.aircrafts.planning.destroy', [$aircraft->id, 'llp', $item->id]) }}" method="POST" onsubmit="return confirm('Hapus LLP ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded bg-rose-500/15 text-rose-300 text-[11px] font-semibold">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="11" class="py-8 text-center text-slate-400">Belum ada data Life Limit Part (LLP) pada scope ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        @if ($canManage)
            <!-- MODAL: Create Item for Active Tab -->
            <div x-show="createModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="createModalOpen = false"></div>
                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">Input Data Baru &mdash; {{ $tabMeta[$activeTab]['label'] }}</h3>
                            <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-white">&times;</button>
                        </div>

                        <form action="{{ route('engineering.aircrafts.planning.store', [$aircraft->id, $activeTab]) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="redirect_scope" value="{{ $scopeFilter }}">

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Scope Aset (1-2-1-3) *</label>
                                <select name="planning_asset_scope_id" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    @foreach ($scopes as $sc)
                                        <option value="{{ $sc->id }}" {{ (string) $scopeFilter === (string) $sc->id ? 'selected' : '' }}>
                                            [{{ $sc->scopeLabel() }}] {{ $sc->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($activeTab === 'ad_sb')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Tipe *</label>
                                        <select name="record_type" x-model="adSbType" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                            <option value="AD">AD</option>
                                            <option value="SB">SB</option>
                                        </select>
                                    </div>
                                    <div x-show="adSbType === 'AD'">
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">AD No</label>
                                        <input type="text" name="ad_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                    <div x-show="adSbType === 'SB'" style="display: none;">
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">SB No</label>
                                        <input type="text" name="sb_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">ATA</label>
                                        <input type="text" name="ata" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">DAAO / Related AD</label>
                                        <input type="text" name="daao" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">ASB/SB / Embodied Doc</label>
                                        <input type="text" name="asb_sb_ref" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Effective Date</label>
                                        <input type="date" name="effective_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label>
                                    <textarea name="description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Comp. HRS</label><input type="text" name="last_compliance_hrs" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Comp. CYC</label><input type="text" name="last_compliance_cyc" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Comp. Date</label><input type="date" name="last_compliance_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Status *</label><select name="status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"><option value="OPEN">OPEN</option><option value="CLOSED">CLOSED</option><option value="N/A">N/A</option></select></div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Repeat</label><input type="text" name="repeat_interval" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due</label><input type="text" name="next_due" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Remaining</label><input type="text" name="remaining" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Jobcard</label>
                                        <select name="jobcard_id" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                            <option value="">-- Opsional --</option>
                                            @foreach ($jobCards as $jc)<option value="{{ $jc->id }}">{{ $jc->jc_number }}</option>@endforeach
                                        </select>
                                    </div>
                                </div>
                            @elseif ($activeTab === 'component_list' || $activeTab === 'component_status')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label><input type="text" name="ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Part No *</label><input type="text" name="part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Serial No</label><input type="text" name="serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><textarea name="description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea></div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Position</label><input type="text" name="position" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Date Installed</label><input type="date" name="date_installed" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @elseif ($activeTab === 'part_time')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label><input type="text" name="ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Part No *</label><input type="text" name="part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Serial No</label><input type="text" name="serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><input type="text" name="description" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Position</label><input type="text" name="position" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Spec Limit FH</label><input type="number" step="0.01" name="spec_limit_fh" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Spec Limit FC</label><input type="number" name="spec_limit_fc" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Spec Limit Days</label><input type="number" name="spec_limit_days" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Tracking Basis *</label>
                                        <select name="tracking_basis" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                            <option value="TSN/CSN">TSN / CSN</option>
                                            <option value="TSO/CSO">TSO / CSO (Overhaul)</option>
                                            <option value="TSN">TSN (Flight Hours)</option>
                                            <option value="CSN">CSN (Flight Cycles)</option>
                                            <option value="TSO">TSO (Hours Since Overhaul)</option>
                                            <option value="CSO">CSO (Cycles Since Overhaul)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Running Hours</label><input type="number" step="0.01" name="running_hours" value="0" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Running Cycles</label><input type="number" name="running_cycles" value="0" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">TSO Hours</label><input type="number" step="0.01" name="tso_hours" value="0" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">CSO Cycles</label><input type="number" name="cso_cycles" value="0" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Installed Date</label><input type="date" name="installed_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Work Date</label><input type="date" name="last_work_done_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Expired Date</label><input type="date" name="expired_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Forecast Date</label><input type="date" name="forecast_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @elseif ($activeTab === 'cpcp')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">MFG Reference *</label><input type="text" name="mfg_reference" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Task / Man-Hours</label><input type="text" name="task_man_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Interval / Repeat</label><input type="text" name="interval_repeat" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><textarea name="description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea></div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Done Date</label><input type="date" name="last_done_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Done Hours</label><input type="number" step="0.01" name="last_done_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Last Done Cycles</label><input type="number" name="last_done_cycles" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due Date</label><input type="date" name="next_due_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due Hours</label><input type="number" step="0.01" name="next_due_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due Cycles</label><input type="number" name="next_due_cycles" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Forecast Date</label><input type="date" name="forecast_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Status *</label><select name="status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"><option value="OPEN">OPEN</option><option value="CLOSED">CLOSED</option></select></div>
                                    <div class="pt-4"><label class="inline-flex items-center gap-2 text-xs text-slate-300"><input type="checkbox" name="is_cpcp" value="1" checked class="rounded bg-slate-950 border-slate-700"> Task CPCP</label></div>
                                </div>
                            @elseif ($activeTab === 'llp')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label><input type="text" name="ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Part No *</label><input type="text" name="part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Serial No</label><input type="text" name="serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><input type="text" name="description" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Position</label><input type="text" name="position" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Life Limit FH</label><input type="number" step="0.01" name="life_limit_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Life Limit FC</label><input type="number" name="life_limit_cycles" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Current TSN</label><input type="number" step="0.01" name="current_tsn" value="{{ $aircraft->total_fh }}" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Current CSN</label><input type="number" name="current_csn" value="{{ $aircraft->total_fc }}" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Installed Date</label><input type="date" name="installed_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Expired Date</label><input type="date" name="expired_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @endif

                            <!-- Mandatory Evidence Upload in Every Form -->
                            <div class="pt-2 border-t border-slate-800">
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Upload Evidence (PDF / Gambar, Opsional)</label>
                                <input type="file" name="evidence_file" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                       class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-200 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white">
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold">Simpan Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL: Edit Item for Active Tab -->
            <div x-show="editModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="editModalOpen = false"></div>
                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-3xl w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">Edit Data &mdash; {{ $tabMeta[$activeTab]['label'] }}</h3>
                            <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white">&times;</button>
                        </div>

                        <form :action="editRecord.update_url" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="redirect_scope" value="{{ $scopeFilter }}">

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Scope Aset (1-2-1-3) *</label>
                                <select name="planning_asset_scope_id" x-model="editRecord.planning_asset_scope_id" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    @foreach ($scopes as $sc)
                                        <option value="{{ $sc->id }}">[{{ $sc->scopeLabel() }}] {{ $sc->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($activeTab === 'ad_sb')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Tipe *</label>
                                        <select name="record_type" x-model="editAdSbType" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                            <option value="AD">AD</option>
                                            <option value="SB">SB</option>
                                        </select>
                                    </div>
                                    <div x-show="editAdSbType === 'AD'">
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">AD No</label>
                                        <input type="text" name="ad_no" x-model="editRecord.ad_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                    <div x-show="editAdSbType === 'SB'" style="display: none;">
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">SB No</label>
                                        <input type="text" name="sb_no" x-model="editRecord.sb_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-300 mb-1">ATA</label>
                                        <input type="text" name="ata" x-model="editRecord.ata" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                                    </div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><textarea name="description" x-model="editRecord.description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea></div>
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Repeat</label><input type="text" name="repeat_interval" x-model="editRecord.repeat_interval" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due</label><input type="text" name="next_due" x-model="editRecord.next_due" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Status *</label><select name="status" x-model="editRecord.status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"><option value="OPEN">OPEN</option><option value="CLOSED">CLOSED</option><option value="N/A">N/A</option></select></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Jobcard</label><select name="jobcard_id" x-model="editRecord.jobcard_id" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"><option value="">-- Opsional --</option>@foreach ($jobCards as $jc)<option value="{{ $jc->id }}">{{ $jc->jc_number }}</option>@endforeach</select></div>
                                </div>
                            @elseif ($activeTab === 'component_list' || $activeTab === 'component_status')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label><input type="text" name="ata" x-model="editRecord.ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Part No *</label><input type="text" name="part_no" x-model="editRecord.part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Serial No</label><input type="text" name="serial_no" x-model="editRecord.serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><textarea name="description" x-model="editRecord.description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea></div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Position</label><input type="text" name="position" x-model="editRecord.position" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Date Installed</label><input type="date" name="date_installed" x-model="editRecord.date_installed" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @elseif ($activeTab === 'part_time')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label><input type="text" name="ata" x-model="editRecord.ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Part No *</label><input type="text" name="part_no" x-model="editRecord.part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Serial No</label><input type="text" name="serial_no" x-model="editRecord.serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><input type="text" name="description" x-model="editRecord.description" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Spec Limit FH</label><input type="number" step="0.01" name="spec_limit_fh" x-model="editRecord.spec_limit_fh" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Spec Limit FC</label><input type="number" name="spec_limit_fc" x-model="editRecord.spec_limit_fc" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">TSO Hours</label><input type="number" step="0.01" name="tso_hours" x-model="editRecord.tso_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Tracking Basis *</label><select name="tracking_basis" x-model="editRecord.tracking_basis" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"><option value="TSN/CSN">TSN / CSN</option><option value="TSO/CSO">TSO / CSO</option><option value="TSN">TSN</option><option value="CSN">CSN</option><option value="TSO">TSO</option><option value="CSO">CSO</option></select></div>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Running Hours</label><input type="number" step="0.01" name="running_hours" x-model="editRecord.running_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Running Cycles</label><input type="number" name="running_cycles" x-model="editRecord.running_cycles" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @elseif ($activeTab === 'cpcp')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">MFG Reference *</label><input type="text" name="mfg_reference" x-model="editRecord.mfg_reference" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Task / MH</label><input type="text" name="task_man_hours" x-model="editRecord.task_man_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Status *</label><select name="status" x-model="editRecord.status" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"><option value="OPEN">OPEN</option><option value="CLOSED">CLOSED</option></select></div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><textarea name="description" x-model="editRecord.description" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></textarea></div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due Date</label><input type="date" name="next_due_date" x-model="editRecord.next_due_date" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due Hours</label><input type="number" step="0.01" name="next_due_hours" x-model="editRecord.next_due_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Next Due Cycles</label><input type="number" name="next_due_cycles" x-model="editRecord.next_due_cycles" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @elseif ($activeTab === 'llp')
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">ATA *</label><input type="text" name="ata" x-model="editRecord.ata" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Part No *</label><input type="text" name="part_no" x-model="editRecord.part_no" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Serial No</label><input type="text" name="serial_no" x-model="editRecord.serial_no" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                                <div><label class="block text-xs font-semibold text-slate-300 mb-1">Description *</label><input type="text" name="description" x-model="editRecord.description" required class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Life Limit FH</label><input type="number" step="0.01" name="life_limit_hours" x-model="editRecord.life_limit_hours" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Life Limit FC</label><input type="number" name="life_limit_cycles" x-model="editRecord.life_limit_cycles" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Current TSN</label><input type="number" step="0.01" name="current_tsn" x-model="editRecord.current_tsn" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                    <div><label class="block text-xs font-semibold text-slate-300 mb-1">Current CSN</label><input type="number" name="current_csn" x-model="editRecord.current_csn" class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100"></div>
                                </div>
                            @endif

                            <div class="pt-2 border-t border-slate-800">
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Ganti Evidence (PDF / Gambar, Opsional)</label>
                                <input type="file" name="evidence_file" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                       class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-200 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white">
                                <p class="text-[11px] text-slate-400 mt-1" x-show="editRecord.evidence_name" x-text="'Saat ini: ' + editRecord.evidence_name"></p>
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL: Record Overhaul (Part Time Component) -->
            <div x-show="overhaulModalOpen" style="display: none;" class="print:hidden fixed inset-0 z-50 overflow-y-auto">
                <div class="min-h-screen px-4 flex items-center justify-center py-8">
                    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="overhaulModalOpen = false"></div>
                    <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl z-10">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <h3 class="text-base font-bold text-white">Catat Overhaul (Reset TSO/CSO)</h3>
                            <button type="button" @click="overhaulModalOpen = false" class="text-slate-400 hover:text-white">&times;</button>
                        </div>

                        <form :action="overhaulItem.url" method="POST" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="redirect_scope" value="{{ $scopeFilter }}">
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                                <div>Part No: <strong class="font-mono text-white" x-text="overhaulItem.part_no"></strong></div>
                                <div>Serial No: <strong class="font-mono text-slate-300" x-text="overhaulItem.serial_no"></strong></div>
                                <div class="text-emerald-300 mt-1">TSO/CSO saat ini (<span x-text="overhaulItem.tso"></span> FH / <span x-text="overhaulItem.cso"></span> FC) akan di-reset ke <strong>0</strong>.</div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Tanggal Overhaul *</label>
                                <input type="date" name="overhaul_date" value="{{ date('Y-m-d') }}" required
                                       class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-300 mb-1">Catatan Overhaul</label>
                                <textarea name="remarks" rows="2" placeholder="Contoh: Overhaul shop visit completed at GMF..."
                                          class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400"></textarea>
                            </div>

                            <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                                <button type="button" @click="overhaulModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">Catat Overhaul &amp; Reset</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-app-layout>
