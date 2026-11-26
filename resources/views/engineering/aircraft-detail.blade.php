<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('engineering.aircrafts') }}" 
                   class="p-2 rounded-lg bg-slate-800 border border-slate-700 text-slate-300 hover:text-white hover:bg-slate-700 transition shadow-sm"
                   title="Kembali ke Master Pesawat">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="font-black text-2xl text-white tracking-wider font-mono">
                            {{ $aircraft->registration_number }}
                        </h2>
                        <!-- Status Badge -->
                        @if ($aircraft->status === 'Serviceable')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/40">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span>
                                Serviceable
                            </span>
                        @elseif ($aircraft->status === 'Under Maintenance')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/20 text-amber-400 border border-amber-500/40">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                                Under Maintenance
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/20 text-rose-400 border border-rose-500/40">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-400 mr-1.5"></span>
                                AOG
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300 mt-0.5">
                        {{ $aircraft->aircraftType->manufacturer->name ?? 'Manufacturer' }} {{ $aircraft->aircraftType->name ?? 'Aircraft Type' }} &bull; MSN: <span class="font-mono font-bold text-sky-400">{{ $aircraft->msn }}</span>
                    </p>
                </div>
            </div>

            <!-- Aircraft Operational Metric Header Badges -->
            <div class="flex items-center gap-3">
                <div class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 shadow-sm text-right">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Total Flight Hours</span>
                    <span class="text-base font-black font-mono text-sky-400">{{ number_format($aircraft->total_fh, 2) }} <span class="text-xs font-sans text-slate-500 font-normal">FH</span></span>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 shadow-sm text-right">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Total Flight Cycles</span>
                    <span class="text-base font-black font-mono text-purple-400">{{ number_format($aircraft->total_fc) }} <span class="text-xs font-sans text-slate-500 font-normal">FC</span></span>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 shadow-sm text-right">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Total Komponen</span>
                    <span class="text-base font-black font-mono text-slate-100">{{ $parts->count() }} <span class="text-xs font-sans text-slate-500 font-normal">Items</span></span>
                </div>
            </div>
        </div>
    </x-slot>

    @php
        // Persiapan data JSON untuk interaksi live Alpine.js
        $chaptersJson = $parentChapters->map(function($parent) {
            return [
                'id' => $parent->id,
                'chapter_code' => $parent->chapter_code,
                'title' => $parent->title,
                'description' => $parent->description,
                'parts_count' => $parent->parts_count,
                'children' => $parent->children->map(function($child) {
                    return [
                        'id' => $child->id,
                        'parent_id' => $child->parent_id,
                        'chapter_code' => $child->chapter_code,
                        'title' => $child->title,
                        'description' => $child->description,
                        'parts_count' => $child->parts_count,
                    ];
                }),
            ];
        });

        // Flatten all sub-chapters for modal selection
        $allSubChapters = [];
        foreach ($parentChapters as $parent) {
            foreach ($parent->children as $child) {
                $allSubChapters[] = [
                    'id' => $child->id,
                    'code' => $child->chapter_code,
                    'title' => $child->title,
                    'parent_code' => $parent->chapter_code,
                ];
            }
        }

        $partsJson = $parts->map(function($part) {
            $isOverdue = false;
            $isWarning = false;
            $remFh = $part->limit_fh ? ($part->limit_fh - $part->tso_fh) : null;
            $remFc = $part->limit_fc ? ($part->limit_fc - $part->cso_fc) : null;
            $remDays = $part->expiry_date ? now()->diffInDays($part->expiry_date, false) : null;

            if (($remFh !== null && $remFh <= 10) || ($remFc !== null && $remFc <= 5) || ($remDays !== null && $remDays <= 7)) {
                $statusCondition = 'Critical';
            } elseif (($remFh !== null && $remFh <= 50) || ($remFc !== null && $remFc <= 20) || ($remDays !== null && $remDays <= 30)) {
                $statusCondition = 'Warning';
            } else {
                $statusCondition = 'Normal';
            }

            $certDoc = $part->technicalDocuments->first();

            return [
                'id' => $part->id,
                'aircraft_id' => $part->aircraft_id,
                'ata_chapter_id' => $part->ata_chapter_id,
                'chapter_code' => $part->ataChapter->chapter_code ?? '',
                'chapter_title' => $part->ataChapter->title ?? '',
                'parent_chapter_id' => $part->ataChapter->parent_id ?? $part->ata_chapter_id,
                'part_number' => $part->part_number,
                'serial_number' => $part->serial_number,
                'name' => $part->name,
                'status' => $part->status,
                'tsn_fh' => (float)$part->tsn_fh,
                'csn_fc' => (int)$part->csn_fc,
                'tso_fh' => (float)$part->tso_fh,
                'cso_fc' => (int)$part->cso_fc,
                'limit_fh' => $part->limit_fh ? (float)$part->limit_fh : null,
                'limit_fc' => $part->limit_fc ? (int)$part->limit_fc : null,
                'rem_fh' => $remFh,
                'rem_fc' => $remFc,
                'expiry_date' => $part->expiry_date ? $part->expiry_date->format('Y-m-d') : null,
                'rem_days' => $remDays,
                'condition' => $statusCondition,
                'cert_url' => $certDoc ? route('documents.stream', $certDoc->id) : null,
                'cert_download_url' => $certDoc ? route('documents.download', $certDoc->id) : null,
                'cert_name' => $certDoc ? $certDoc->file_name : null,
            ];
        });

        $historiesJson = $histories->map(function($h) {
            return [
                'id' => $h->id,
                'part_id' => $h->part_id,
                'part_name' => $h->part->name ?? 'Part',
                'part_number' => $h->part->part_number ?? '-',
                'serial_number' => $h->part->serial_number ?? '-',
                'ata_chapter_id' => $h->part->ata_chapter_id ?? null,
                'action' => $h->action,
                'fh_at_event' => (float)$h->fh_at_event,
                'fc_at_event' => (int)$h->fc_at_event,
                'remarks' => $h->remarks,
                'event_date' => $h->event_date ? $h->event_date->format('Y-m-d') : '-',
                'recorded_by' => $h->recordedBy->name ?? 'Technician',
            ];
        });

        $chapterDocsJson = $chapterDocs->map(function($d) {
            return [
                'id' => $d->id,
                'title' => $d->title,
                'doc_number' => $d->doc_number,
                'category' => $d->category,
                'ata_chapter_id' => $d->ata_chapter_id,
                'chapter_code' => $d->ataChapter->chapter_code ?? '',
                'chapter_title' => $d->ataChapter->title ?? '',
                'file_path' => $d->file_path,
                'file_name' => $d->file_name,
                'file_url' => $d->file_path ? route('documents.stream', $d->id) : null,
                'stream_url' => $d->file_path ? route('documents.stream', $d->id) : null,
                'download_url' => $d->file_path ? route('documents.download', $d->id) : null,
                'uploaded_by' => $d->uploadedBy->name ?? 'User',
                'created_at' => $d->created_at ? $d->created_at->format('Y-m-d H:i') : '-',
                'date_formatted' => $d->created_at ? $d->created_at->format('d M Y') : '-',
            ];
        });

        $chapterLogsJson = $chapterLogs->map(function($l) {
            return [
                'id' => $l->id,
                'target_id' => $l->target_id,
                'action' => $l->action,
                'description' => $l->description,
                'user' => $l->user->name ?? 'Technician',
                'created_at' => $l->created_at ? $l->created_at->format('Y-m-d H:i') : '-',
            ];
        });
    @endphp

    <div class="py-6" x-data="{
        chapters: {{ json_encode($chaptersJson) }},
        allSubChapters: {{ json_encode($allSubChapters) }},
        parts: {{ json_encode($partsJson) }},
        histories: {{ json_encode($historiesJson) }},
        chapterDocs: {{ json_encode($chapterDocsJson) }},
        chapterLogs: {{ json_encode($chapterLogsJson) }},
        searchQuery: '',
        selectedChapterId: 'all', // 'all', or specific chapter_id
        selectedChapterType: 'all', // 'parent' or 'child'
        openAccordions: {},
        
        // Modal states
        updateModal: false,
        chapterUpdateModal: false,
        previewModal: false,
        previewUrl: '',
        previewTitle: '',
        
        // Part Update Form Data
        currentPart: null,
        formStatus: 'Installed',
        formAction: 'Inspection Update',
        formEventDate: '{{ date('Y-m-d') }}',
        formRemarks: '',

        // Sub-Chapter Update Form Data
        targetChapterId: '',
        cuWorkType: 'Routine Inspection',
        cuDocNumber: '',
        cuFh: '{{ $aircraft->total_fh }}',
        cuFc: '{{ $aircraft->total_fc }}',
        cuEventDate: '{{ date('Y-m-d') }}',
        cuRemarks: '',

        init() {
            // Buka semua accordion chapter secara default
            this.chapters.forEach(c => {
                this.openAccordions[c.id] = true;
            });
        },

        toggleAccordion(id) {
            this.openAccordions[id] = !this.openAccordions[id];
        },

        selectScope(id, type) {
            this.selectedChapterId = id;
            this.selectedChapterType = type;
            if (type === 'child') {
                this.targetChapterId = id;
            }
        },

        openUpdatePartModal(part) {
            this.currentPart = part;
            this.formStatus = part.status;
            this.formAction = 'Inspection Update';
            this.formRemarks = '';
            this.formEventDate = '{{ date('Y-m-d') }}';
            this.updateModal = true;
        },

        openChapterUpdateModal() {
            // Tentukan target sub-chapter
            if (this.selectedChapterType === 'child') {
                this.targetChapterId = this.selectedChapterId;
            } else if (this.allSubChapters.length > 0 && !this.targetChapterId) {
                this.targetChapterId = this.allSubChapters[0].id;
            }
            this.cuDocNumber = 'AML-' + (new Date().getFullYear()) + '-' + Math.floor(1000 + Math.random() * 9000);
            this.cuRemarks = '';
            this.cuFh = '{{ $aircraft->total_fh }}';
            this.cuFc = '{{ $aircraft->total_fc }}';
            this.chapterUpdateModal = true;
        },

        openPdfPreview(url, title, downloadUrl) {
            if (window.openEapPdfViewer) {
                window.openEapPdfViewer(url, title, downloadUrl || url);
            } else {
                this.previewUrl = url;
                this.previewTitle = title;
                this.previewModal = true;
            }
        },

        matchesSearch(item) {
            if (!this.searchQuery.trim()) return true;
            const q = this.searchQuery.toLowerCase();
            return item.chapter_code.toLowerCase().includes(q) || item.title.toLowerCase().includes(q);
        },

        get filteredChapters() {
            if (!this.searchQuery.trim()) return this.chapters;
            const q = this.searchQuery.toLowerCase();
            return this.chapters.filter(parent => {
                const matchParent = parent.chapter_code.toLowerCase().includes(q) || parent.title.toLowerCase().includes(q);
                const matchChild = parent.children.some(c => c.chapter_code.toLowerCase().includes(q) || c.title.toLowerCase().includes(q));
                return matchParent || matchChild;
            });
        },

        get activeScopeLabel() {
            if (this.selectedChapterId === 'all') {
                return {
                    code: 'ALL',
                    title: 'Seluruh ATA Chapter Unit Pesawat',
                    desc: 'Menampilkan semua komponen, rekam kerja, dan arsip PDF teknis pada pesawat {{ $aircraft->registration_number }}.',
                    isChild: false
                };
            }
            if (this.selectedChapterType === 'parent') {
                const parent = this.chapters.find(c => c.id === this.selectedChapterId);
                return parent ? {
                    code: 'ATA ' + parent.chapter_code,
                    title: parent.title,
                    desc: parent.description || 'Sistem utama pesawat.',
                    isChild: false
                } : {};
            } else {
                for (let p of this.chapters) {
                    const child = p.children.find(c => c.id === this.selectedChapterId);
                    if (child) {
                        return {
                            id: child.id,
                            code: 'ATA ' + child.chapter_code,
                            title: child.title,
                            desc: child.description || ('Sub-sistem di bawah ATA ' + p.chapter_code + ' ' + p.title),
                            isChild: true
                        };
                    }
                }
            }
            return { code: '-', title: '-', desc: '', isChild: false };
        },

        get filteredParts() {
            if (this.selectedChapterId === 'all') {
                return this.parts;
            }
            if (this.selectedChapterType === 'parent') {
                const parent = this.chapters.find(c => c.id === this.selectedChapterId);
                const childIds = parent ? parent.children.map(c => c.id) : [];
                return this.parts.filter(p => p.ata_chapter_id === this.selectedChapterId || childIds.includes(p.ata_chapter_id));
            } else {
                return this.parts.filter(p => p.ata_chapter_id === this.selectedChapterId);
            }
        },

        get filteredHistories() {
            if (this.selectedChapterId === 'all') {
                return this.histories;
            }
            const currentPartIds = this.filteredParts.map(p => p.id);
            return this.histories.filter(h => currentPartIds.includes(h.part_id));
        },

        get filteredChapterDocs() {
            if (this.selectedChapterId === 'all') {
                return this.chapterDocs;
            }
            if (this.selectedChapterType === 'parent') {
                const parent = this.chapters.find(c => c.id === this.selectedChapterId);
                const childIds = parent ? parent.children.map(c => c.id) : [];
                return this.chapterDocs.filter(d => d.ata_chapter_id === this.selectedChapterId || childIds.includes(d.ata_chapter_id));
            } else {
                return this.chapterDocs.filter(d => d.ata_chapter_id === this.selectedChapterId);
            }
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Session Alerts -->
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 text-sm rounded shadow-sm flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- SPLIT-PANE CONTAINER -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- ================= LEFT PANEL: ATA CHAPTER & SUB-CHAPTER NAVIGATION ================= -->
                <div class="lg:col-span-4 bg-slate-900/95 rounded-2xl border border-slate-800 shadow-xl overflow-hidden lg:sticky lg:top-6">
                    <div class="p-4 border-b border-slate-800 bg-slate-900">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                                </svg>
                                Indeks ATA Chapter
                            </h3>
                            <button type="button" @click="selectScope('all', 'all')" 
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-lg transition border"
                                    :class="selectedChapterId === 'all' ? 'bg-sky-600 text-white border-sky-500' : 'text-sky-400 border-sky-500/30 hover:bg-sky-500/15'">
                                Semua Chapter
                            </button>
                        </div>

                        <!-- Live Search Input -->
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" x-model="searchQuery" placeholder="Filter kode/nama chapter..." 
                                   class="w-full pl-8 pr-3 py-2 text-xs border border-slate-700 rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 bg-slate-950 text-slate-100 placeholder:text-slate-400 font-medium">
                        </div>
                    </div>

                    <!-- Chapter Tree List -->
                    <div class="max-h-[calc(100vh-280px)] overflow-y-auto divide-y divide-slate-800/70 p-2 space-y-1">
                        <template x-for="parent in filteredChapters" :key="parent.id">
                            <div class="rounded-xl border border-transparent transition"
                                 :class="selectedChapterId === parent.id && selectedChapterType === 'parent' ? 'bg-sky-600/15 border-sky-500/30' : ''">
                                
                                <!-- Parent Chapter Header -->
                                <div class="flex items-center justify-between p-2 hover:bg-slate-800/70 rounded-lg cursor-pointer select-none">
                                    <div class="flex items-center gap-2 flex-1" @click="selectScope(parent.id, 'parent')">
                                        <span class="font-mono font-bold text-xs px-2 py-0.5 rounded bg-slate-800 text-sky-300 border border-slate-700"
                                              x-text="'ATA ' + parent.chapter_code"></span>
                                        <span class="text-xs font-semibold text-slate-100 leading-tight" x-text="parent.title"></span>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full"
                                              :class="parent.parts_count > 0 ? 'bg-sky-500/20 text-sky-300 border border-sky-500/30' : 'bg-slate-800 text-slate-500'"
                                              x-text="parent.parts_count + ' items'"></span>
                                        
                                        <!-- Accordion Toggle Arrow -->
                                        <template x-if="parent.children && parent.children.length > 0">
                                            <button type="button" @click.stop="toggleAccordion(parent.id)" 
                                                    class="p-1 text-slate-400 hover:text-white rounded transition">
                                                <svg class="w-3.5 h-3.5 transform transition-transform" 
                                                     :class="openAccordions[parent.id] ? 'rotate-180' : ''" 
                                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Sub-Chapter Children Accordion Content -->
                                <template x-if="parent.children && parent.children.length > 0">
                                    <div x-show="openAccordions[parent.id]" x-collapse class="pl-5 pr-2 pb-2 pt-1 space-y-1">
                                        <template x-for="child in parent.children" :key="child.id">
                                            <div @click="selectScope(child.id, 'child')"
                                                 class="flex items-center justify-between p-1.5 rounded-lg cursor-pointer transition text-xs"
                                                 :class="selectedChapterId === child.id && selectedChapterType === 'child' ? 'bg-sky-600 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-slate-800'">
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <span class="font-mono text-[11px]" :class="selectedChapterId === child.id && selectedChapterType === 'child' ? 'text-sky-100' : 'text-slate-400'" x-text="child.chapter_code"></span>
                                                    <span class="truncate" x-text="child.title"></span>
                                                </div>
                                                <span class="text-[9px] px-1.5 py-0.5 rounded font-semibold ml-1 shrink-0"
                                                      :class="selectedChapterId === child.id && selectedChapterType === 'child' ? 'bg-sky-700 text-white' : (child.parts_count > 0 ? 'bg-slate-800 text-slate-200 border border-slate-700' : 'text-slate-500')"
                                                      x-text="child.parts_count"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- ================= RIGHT PANEL: ITEMS, CONDITION, UPDATE ACTION, & HISTORY ================= -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- Scope Header Banner + Primary Action Button -->
                    <div class="bg-slate-900/95 p-5 rounded-2xl border border-slate-800 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg text-xs font-mono font-black bg-sky-500/20 text-sky-300 border border-sky-500/30" x-text="activeScopeLabel.code"></span>
                                <h3 class="font-black text-lg text-white tracking-tight" x-text="activeScopeLabel.title"></h3>
                            </div>
                            <p class="text-xs text-slate-400" x-text="activeScopeLabel.desc"></p>
                        </div>
                        
                        <div class="shrink-0 flex items-center gap-2">
                            <!-- TOMBOL UTAMA: + Update Sub-Chapter & Upload PDF -->
                            @if(auth()->user()->can('manage_engineering') || auth()->user()->can('manage_planning') || auth()->user()->can('manage_mtc') || auth()->user()->hasRole('Super Admin'))
                            <button type="button" @click="openChapterUpdateModal()"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-xs rounded-xl shadow-lg shadow-emerald-600/25 transition">
                                <svg class="w-4 h-4 text-emerald-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                <span>+ Update Sub-Chapter & Upload PDF</span>
                            </button>
                            @endif
                        </div>
                    </div>

                    <!-- Component / Parts List -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-white text-sm flex items-center gap-2">
                                <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                Komponen & Status Part Terpasang
                            </h4>
                            <span class="text-xs text-slate-400 font-mono" x-text="filteredParts.length + ' Item Terdaftar'"></span>
                        </div>

                        <template x-for="part in filteredParts" :key="part.id">
                            <div class="bg-slate-900/95 rounded-2xl border border-slate-800 shadow-xl hover:border-slate-700 transition p-5 overflow-hidden relative">
                                
                                <!-- Top Strip Status -->
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 pb-3 border-b border-slate-800">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-800 text-sky-300 border border-slate-700"
                                                  x-text="part.chapter_code"></span>
                                            <h4 class="font-bold text-white text-base" x-text="part.name"></h4>
                                            
                                            <!-- Condition Badge -->
                                            <template x-if="part.condition === 'Critical'">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30 animate-pulse">
                                                    Critical Airworthiness
                                                </span>
                                            </template>
                                            <template x-if="part.condition === 'Warning'">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                                    Due Maintenance Warning
                                                </span>
                                            </template>
                                            <template x-if="part.condition === 'Normal'">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                                    Serviceable Normal
                                                </span>
                                            </template>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-400 font-mono pt-0.5">
                                            <span>P/N: <strong class="text-slate-200 font-bold" x-text="part.part_number"></strong></span>
                                            <span>&bull;</span>
                                            <span>S/N: <strong class="text-slate-200 font-bold" x-text="part.serial_number"></strong></span>
                                            <span>&bull;</span>
                                            <span>Status: 
                                                <strong class="font-bold"
                                                        :class="part.status === 'Installed' ? 'text-emerald-400' : (part.status === 'Spare' ? 'text-sky-400' : 'text-rose-400')"
                                                        x-text="part.status"></strong>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="flex items-center gap-2 shrink-0">
                                        <!-- Preview Certificate PDF if available -->
                                        <template x-if="part.cert_url">
                                            <button type="button" @click="openPdfPreview(part.cert_url, 'Sertifikat: ' + part.name, part.cert_download_url)"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-lg transition border border-slate-700">
                                                <svg class="w-3.5 h-3.5 text-rose-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>
                                                Lihat Sertifikat
                                            </button>
                                        </template>

                                        @if(auth()->user()->can('manage_engineering') || auth()->user()->can('manage_planning') || auth()->user()->can('manage_mtc') || auth()->user()->hasRole('Super Admin'))
                                        <button type="button" @click="openUpdatePartModal(part)"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-lg shadow-sm transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            Update Part
                                        </button>
                                        @endif
                                    </div>
                                </div>

                                <!-- Technical Hours & Cycles Metrics Grid -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4 pt-1 text-xs">
                                    <div class="bg-slate-950/75 p-2.5 rounded-xl border border-slate-800">
                                        <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">TSN (Time Since New)</span>
                                        <p class="text-sm font-black font-mono text-white mt-0.5">
                                            <span x-text="part.tsn_fh.toFixed(1)"></span> <span class="text-[10px] font-sans text-slate-400 font-normal">FH</span>
                                        </p>
                                        <p class="text-[11px] font-mono text-slate-400">
                                            <span x-text="part.csn_fc"></span> <span class="text-[10px] font-sans text-slate-500 font-normal">FC</span>
                                        </p>
                                    </div>

                                    <div class="bg-slate-950/75 p-2.5 rounded-xl border border-slate-800">
                                        <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">TSO (Since Overhaul)</span>
                                        <p class="text-sm font-black font-mono text-white mt-0.5">
                                            <span x-text="part.tso_fh.toFixed(1)"></span> <span class="text-[10px] font-sans text-slate-400 font-normal">FH</span>
                                        </p>
                                        <p class="text-[11px] font-mono text-slate-400">
                                            <span x-text="part.cso_fc"></span> <span class="text-[10px] font-sans text-slate-500 font-normal">FC</span>
                                        </p>
                                    </div>

                                    <div class="bg-slate-950/75 p-2.5 rounded-xl border border-slate-800">
                                        <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Limit Operasi</span>
                                        <p class="text-sm font-black font-mono text-white mt-0.5">
                                            <span x-text="part.limit_fh ? part.limit_fh.toFixed(1) + ' FH' : 'On Condition'"></span>
                                        </p>
                                        <p class="text-[11px] font-mono text-slate-400">
                                            <span x-text="part.limit_fc ? part.limit_fc + ' FC' : '-'"></span>
                                        </p>
                                    </div>

                                    <div class="p-2.5 rounded-xl border"
                                         :class="part.condition === 'Critical' ? 'bg-rose-500/10 border-rose-500/30' : (part.condition === 'Warning' ? 'bg-amber-500/10 border-amber-500/30' : 'bg-slate-950/75 border-slate-800')">
                                        <span class="text-[10px] uppercase font-bold block tracking-wider"
                                              :class="part.condition === 'Critical' ? 'text-rose-400' : (part.condition === 'Warning' ? 'text-amber-400' : 'text-slate-400')">
                                            Sisa Umur (Remaining)
                                        </span>
                                        <p class="text-sm font-black font-mono mt-0.5"
                                           :class="part.condition === 'Critical' ? 'text-rose-300' : (part.condition === 'Warning' ? 'text-amber-300' : 'text-emerald-400')">
                                            <span x-text="part.rem_fh !== null ? part.rem_fh.toFixed(1) + ' FH' : (part.expiry_date ? part.rem_days + ' Hari' : 'Unlimited')"></span>
                                        </p>
                                        <p class="text-[11px] font-mono text-slate-400">
                                            <span x-text="part.rem_fc !== null ? part.rem_fc + ' FC' : (part.expiry_date ? 'Exp: ' + part.expiry_date : '')"></span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="filteredParts.length === 0">
                            <div class="p-8 text-center bg-slate-900/95 rounded-2xl border border-slate-800 shadow-xl">
                                <svg class="w-10 h-10 text-slate-600 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                </svg>
                                <h4 class="font-bold text-slate-200 text-xs">Belum ada komponen serial tersendiri pada chapter ini</h4>
                                <p class="text-[11px] text-slate-400 mt-0.5">Gunakan tombol "+ Update Sub-Chapter & Upload PDF" di atas untuk mencatat log inspeksi atau dokumen pekerjaan.</p>
                            </div>
                        </template>
                    </div>

                    <!-- ================= RIWAYAT & ARSIP DOKUMEN SUB-CHAPTER (PDF VAULT) ================= -->
                    <div class="bg-slate-900/95 rounded-2xl border border-slate-800 shadow-xl p-6 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <div>
                                <h3 class="font-bold text-white text-base flex items-center gap-2">
                                    <svg class="w-5 h-5 text-rose-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>
                                    Riwayat & Arsip Dokumen Sub-Chapter (Scan Hardcopy / AML / JC)
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">Koleksi berkas digital hasil scan pekerjaan teknis, release to service, dan logbook per chapter.</p>
                            </div>
                            <span class="text-xs font-mono font-bold text-slate-300 bg-slate-800 border border-slate-700 px-2.5 py-1 rounded-lg" 
                                  x-text="filteredChapterDocs.length + ' Arsip'"></span>
                        </div>

                        <!-- Documents Cards Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <template x-for="doc in filteredChapterDocs" :key="doc.id">
                                <div class="bg-slate-950/75 hover:bg-slate-950 p-4 rounded-xl border border-slate-800 transition flex flex-col justify-between space-y-3">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <div class="w-8 h-8 rounded-lg bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>
                                                </div>
                                                <div>
                                                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-sky-500/15 text-sky-300 border border-sky-500/30" x-text="doc.chapter_code"></span>
                                                    <h5 class="font-bold text-white text-xs mt-0.5 line-clamp-1" x-text="doc.title"></h5>
                                                </div>
                                            </div>
                                            <span class="text-[10px] font-mono text-slate-400 shrink-0" x-text="doc.date_formatted"></span>
                                        </div>

                                        <div class="mt-2 text-[11px] text-slate-400 space-y-0.5">
                                            <p>No. Ref: <strong class="font-mono text-slate-200" x-text="doc.doc_number"></strong></p>
                                            <template x-if="doc.file_name">
                                                <p class="truncate">Berkas: <span class="font-mono text-slate-300" x-text="doc.file_name"></span></p>
                                            </template>
                                            <p class="text-[10px] text-slate-500">Uploaded by: <span x-text="doc.uploaded_by"></span></p>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-800 flex items-center justify-end gap-2">
                                        <template x-if="doc.file_url">
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="openPdfPreview(doc.stream_url || doc.file_url, doc.title + ' (' + doc.doc_number + ')', doc.download_url)"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-600/20 hover:bg-sky-600/30 text-sky-300 text-xs font-semibold rounded-lg border border-sky-500/30 transition">
                                                    <svg class="w-3.5 h-3.5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    Preview
                                                </button>
                                                <a :href="doc.download_url || doc.file_url" target="_blank" download
                                                   class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-lg border border-slate-700 transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                    Download
                                                </a>
                                            </div>
                                        </template>
                                        <template x-if="!doc.file_url">
                                            <span class="text-[10px] text-slate-500 italic">Hanya Catatan Teks</span>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <template x-if="filteredChapterDocs.length === 0">
                                <div class="col-span-full py-6 text-center text-xs text-slate-400 bg-slate-950/50 rounded-xl border border-dashed border-slate-800">
                                    Belum ada arsip scan dokumen PDF yang diunggah untuk chapter ini.
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- ================= PART HISTORY TIMELINE ================= -->
                    <div class="bg-slate-900/95 rounded-2xl border border-slate-800 shadow-xl p-6 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <div>
                                <h3 class="font-bold text-white text-base flex items-center gap-2">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Kronologi Riwayat Perawatan Komponen (Component Timeline)
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">Catatan teknis resmi tindakan overhaul, inspeksi, dan pergantian komponen pada lingkup chapter ini.</p>
                            </div>
                            <span class="text-xs font-mono font-bold text-slate-300 bg-slate-800 border border-slate-700 px-2.5 py-1 rounded-lg" x-text="filteredHistories.length + ' Catatan'"></span>
                        </div>

                        <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-800">
                            <template x-for="item in filteredHistories" :key="item.id">
                                <div class="relative group">
                                    <div class="absolute -left-6 top-1.5 w-3.5 h-3.5 rounded-full border-2 border-slate-900 shadow-sm"
                                         :class="item.action === 'Overhauled' ? 'bg-purple-500' : (item.action === 'Replaced' ? 'bg-rose-500' : 'bg-sky-500')"></div>

                                    <div class="bg-slate-950/75 hover:bg-slate-950 p-4 rounded-xl border border-slate-800 transition space-y-1.5">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                                      :class="item.action === 'Overhauled' ? 'bg-purple-500/15 text-purple-300 border border-purple-500/30' : (item.action === 'Replaced' ? 'bg-rose-500/15 text-rose-300 border border-rose-500/30' : 'bg-sky-500/15 text-sky-300 border border-sky-500/30')"
                                                      x-text="item.action"></span>
                                                <span class="font-bold text-white" x-text="item.part_name"></span>
                                                <span class="font-mono text-slate-400 text-[11px]" x-text="'(P/N: ' + item.part_number + ' | S/N: ' + item.serial_number + ')'"></span>
                                            </div>
                                            <div class="text-[11px] text-slate-400 font-mono">
                                                <span x-text="item.event_date"></span> &bull; Recorded by: <strong class="text-slate-200" x-text="item.recorded_by"></strong>
                                            </div>
                                        </div>

                                        <p class="text-xs text-slate-300 leading-relaxed font-sans" x-text="item.remarks"></p>

                                        <div class="text-[11px] font-mono text-slate-400 pt-1">
                                            <span>Aircraft Flight Hours at Event: <strong class="text-sky-300" x-text="item.fh_at_event.toFixed(1) + ' FH'"></strong></span>
                                            <span class="mx-1">&bull;</span>
                                            <span>Cycles: <strong class="text-purple-300" x-text="item.fc_at_event + ' FC'"></strong></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="filteredHistories.length === 0">
                                <div class="py-6 text-center text-xs text-slate-400">
                                    Belum ada rekam jejak riwayat perawatan yang tercatat pada cakupan ini.
                                </div>
                            </template>
                        </div>
                    </div>

                </div>

            </div>

        </div>

        <!-- ================= MODAL UPDATE SUB-CHAPTER & UPLOAD SCAN PDF ================= -->
        <div x-show="chapterUpdateModal" style="display: none;" 
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="chapterUpdateModal" x-transition.opacity class="fixed inset-0 bg-slate-900 bg-opacity-60 backdrop-blur-sm transition-opacity" @click="chapterUpdateModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="chapterUpdateModal" x-transition class="inline-block align-bottom bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-700">
                    <form :action="'{{ url('/engineering/aircrafts/' . $aircraft->id . '/chapters') }}/' + targetChapterId" 
                          method="POST" 
                          enctype="multipart/form-data">
                        @csrf
                        
                        <div class="p-6">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-white text-base">Update Sub-Chapter & Upload Berkas PDF</h3>
                                        <p class="text-xs text-slate-400">Pencatatan hasil inspeksi, perbaikan, dan arsip scan hardcopy AML/JC.</p>
                                    </div>
                                </div>
                                <button type="button" @click="chapterUpdateModal = false" class="text-slate-400 hover:text-white">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            <div class="mt-4 space-y-4">
                                <!-- Pilih Sub-Chapter -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1">Target ATA Sub-Chapter *</label>
                                    <select name="target_chapter" x-model="targetChapterId" required 
                                            class="w-full text-xs font-semibold text-slate-100 border border-slate-700 rounded-xl px-3 py-2 bg-slate-950 focus:ring-2 focus:ring-emerald-500">
                                        <template x-for="sub in allSubChapters" :key="sub.id">
                                            <option :value="sub.id" class="text-slate-100 bg-slate-900" x-text="'ATA ' + sub.code + ' - ' + sub.title"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <!-- Jenis Pekerjaan / Update -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">Jenis Pekerjaan / Update *</label>
                                        <select name="work_type" x-model="cuWorkType" required 
                                                class="w-full text-xs font-semibold text-slate-100 border border-slate-700 rounded-xl px-3 py-2 bg-slate-950 focus:ring-2 focus:ring-emerald-500">
                                            <option value="Routine Inspection" class="text-slate-100 bg-slate-900">Routine Inspection</option>
                                            <option value="Defect Rectification" class="text-slate-100 bg-slate-900">Defect Rectification</option>
                                            <option value="Component Replacement" class="text-slate-100 bg-slate-900">Component Replacement</option>
                                            <option value="Overhaul" class="text-slate-100 bg-slate-900">Overhaul</option>
                                            <option value="AD/SB Compliance" class="text-slate-100 bg-slate-900">AD/SB Compliance</option>
                                        </select>
                                    </div>

                                    <!-- Nomor Referensi Dokumen / AML / JC -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">No. Referensi AML / Job Card *</label>
                                        <input type="text" name="doc_number" x-model="cuDocNumber" required placeholder="Contoh: AML-2026-0891"
                                               class="w-full text-xs font-bold font-mono text-slate-100 border border-slate-700 rounded-xl px-3 py-2 uppercase focus:ring-2 focus:ring-emerald-500 placeholder:text-slate-400 bg-slate-950">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">Jam Terbang (FH) *</label>
                                        <input type="number" step="0.01" name="fh_at_event" x-model="cuFh" required 
                                               class="w-full text-xs font-bold font-mono text-slate-100 border border-slate-700 rounded-xl px-3 py-2 focus:ring-2 focus:ring-emerald-500 bg-slate-950">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">Siklus Terbang (FC) *</label>
                                        <input type="number" name="fc_at_event" x-model="cuFc" required 
                                               class="w-full text-xs font-bold font-mono text-slate-100 border border-slate-700 rounded-xl px-3 py-2 focus:ring-2 focus:ring-emerald-500 bg-slate-950">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">Tanggal Kegiatan *</label>
                                        <input type="date" name="event_date" x-model="cuEventDate" required 
                                               class="w-full text-xs font-bold text-slate-100 border border-slate-700 rounded-xl px-3 py-2 focus:ring-2 focus:ring-emerald-500 bg-slate-950">
                                    </div>
                                </div>

                                <!-- Keterangan / Catatan Pekerjaan -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1">Keterangan / Catatan Hasil Pekerjaan di Lapangan *</label>
                                    <textarea name="remarks" x-model="cuRemarks" rows="3" required placeholder="Jelaskan tindakan perawatan, inspeksi visual, pembersihan, atau penggantian seal..."
                                              class="w-full text-xs font-medium text-slate-100 border border-slate-700 rounded-xl p-2.5 focus:ring-2 focus:ring-emerald-500 placeholder:text-slate-400 bg-slate-950"></textarea>
                                </div>

                                <!-- Upload File Scan PDF (Bisa Multiple) -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1">Upload Berkas Scan PDF (Dapat Pilih Lebih Dari 1 File)</label>
                                    <input type="file" name="pdf_files[]" multiple accept=".pdf"
                                           class="w-full text-xs font-medium text-slate-200 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500 border border-slate-700 rounded-xl p-1.5 bg-slate-950">
                                    <p class="text-[10px] text-slate-400 mt-1">Format: PDF (Maks. 10MB per file). Seluruh file scan akan langsung diarsipkan ke vault dokumen teknis sub-chapter ini.</p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-950/80 px-6 py-3 flex items-center justify-end gap-2 border-t border-slate-800">
                            <button type="button" @click="chapterUpdateModal = false" class="px-4 py-2 text-xs font-medium text-slate-300 hover:bg-slate-800 rounded-xl transition">Batal</button>
                            <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-500 rounded-xl transition shadow-sm">
                                Simpan Update & Arsipkan PDF
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ================= MODAL UPDATE KONDISI KOMPONEN ================= -->
        <div x-show="updateModal" style="display: none;" 
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="updateModal" x-transition.opacity class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity" @click="updateModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="updateModal" x-transition class="inline-block align-bottom bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-700">
                    <form :action="'{{ url('/engineering/aircrafts/' . $aircraft->id . '/parts') }}/' + (currentPart ? currentPart.id : '')" 
                          method="POST" 
                          enctype="multipart/form-data">
                        @csrf
                        
                        <div class="p-6">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-sky-500/15 border border-sky-500/30 text-sky-400 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-white text-base">Update Kondisi Komponen</h3>
                                        <p class="text-xs text-slate-400 font-mono" x-text="currentPart ? currentPart.name + ' (' + currentPart.serial_number + ')' : ''"></p>
                                    </div>
                                </div>
                                <button type="button" @click="updateModal = false" class="text-slate-400 hover:text-white">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">Status Komponen *</label>
                                        <select name="status" x-model="formStatus" required 
                                                class="w-full text-xs font-semibold text-slate-100 border border-slate-700 rounded-xl px-3 py-2 bg-slate-950 focus:ring-2 focus:ring-sky-500">
                                            <option value="Installed" class="text-slate-100 bg-slate-900">Installed (Terpasang)</option>
                                            <option value="Spare" class="text-slate-100 bg-slate-900">Spare (Cadangan Gudang)</option>
                                            <option value="Unserviceable" class="text-slate-100 bg-slate-900">Unserviceable (Rusak/AOG)</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-300 mb-1">Aksi Perawatan *</label>
                                        <select name="action" x-model="formAction" required 
                                                class="w-full text-xs font-semibold text-slate-100 border border-slate-700 rounded-xl px-3 py-2 bg-slate-950 focus:ring-2 focus:ring-sky-500">
                                            <option value="Inspection Update" class="text-slate-100 bg-slate-900">Inspection Update</option>
                                            <option value="Overhauled" class="text-slate-100 bg-slate-900">Overhauled (Reset TSO/CSO)</option>
                                            <option value="Replaced" class="text-slate-100 bg-slate-900">Replaced / Pemasangan Baru</option>
                                        </select>
                                    </div>
                                </div>

                                <template x-if="formAction === 'Overhauled'">
                                    <div class="p-3 bg-purple-500/10 border border-purple-500/30 rounded-xl text-xs text-purple-200 flex items-start gap-2">
                                        <svg class="w-4 h-4 text-purple-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span><strong>Pemberitahuan Overhaul:</strong> Memilih aksi Overhauled akan otomatis mereset jam terbang sejak overhaul (TSO FH & CSO FC) menjadi <strong>0.00</strong>.</span>
                                    </div>
                                </template>

                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1">Tanggal Kegiatan *</label>
                                    <input type="date" name="event_date" x-model="formEventDate" required 
                                           class="w-full text-xs font-bold text-slate-100 border border-slate-700 rounded-xl px-3 py-2 focus:ring-2 focus:ring-sky-500 bg-slate-950">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1">Keterangan / Temuan Teknisi *</label>
                                    <textarea name="remarks" x-model="formRemarks" rows="3" required placeholder="Catatan hasil inspeksi, NDT test, overhaul workshop, dll..."
                                              class="w-full text-xs font-medium text-slate-100 border border-slate-700 rounded-xl p-2.5 focus:ring-2 focus:ring-sky-500 placeholder:text-slate-400 bg-slate-950"></textarea>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1">Upload Berkas PDF Sertifikat / Laporan (Opsional)</label>
                                    <input type="file" name="pdf_file" accept=".pdf" 
                                           class="w-full text-xs font-medium text-slate-200 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-600 file:text-white hover:file:bg-sky-500 border border-slate-700 rounded-xl p-1.5 bg-slate-950">
                                    <p class="text-[10px] text-slate-400 mt-0.5">Format: PDF (Maks. 10MB). Akan tersimpan otomatis di vault dokumen teknis.</p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-950/80 px-6 py-3 flex items-center justify-end gap-2 border-t border-slate-800">
                            <button type="button" @click="updateModal = false" class="px-4 py-2 text-xs font-medium text-slate-300 hover:bg-slate-800 rounded-xl transition">Batal</button>
                            <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500 rounded-xl transition shadow-sm">
                                Simpan Update Komponen
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ================= MODAL PREVIEW PDF IFRAME ================= -->
        <div x-show="previewModal" style="display: none;" 
             class="fixed inset-0 z-50 overflow-y-auto" 
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="previewModal" x-transition.opacity class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity" @click="previewModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="previewModal" x-transition class="inline-block align-bottom bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-slate-700">
                    <div class="p-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-rose-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>
                            <h3 class="font-bold text-sm tracking-wide" x-text="previewTitle"></h3>
                        </div>
                        <div class="flex items-center gap-3">
                            <a :href="previewUrl" target="_blank" download class="text-xs text-sky-400 hover:underline">Download File</a>
                            <button type="button" @click="previewModal = false" class="text-slate-400 hover:text-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="h-[75vh] w-full bg-slate-950">
                        <iframe :src="previewUrl" class="w-full h-full border-0"></iframe>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
