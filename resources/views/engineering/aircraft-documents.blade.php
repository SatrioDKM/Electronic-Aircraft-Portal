<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ auth()->user()->can('view_engineering') ? route('engineering.aircrafts') : route('dashboard') }}"
                   class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 transition"
                   title="Kembali">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-black font-mono tracking-wider text-white">
                            Arsip Dokumen &mdash; {{ $aircraft->registration_number }}
                        </h1>
                        @if ($aircraft->status === 'Serviceable')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                Serviceable
                            </span>
                        @elseif ($aircraft->status === 'Under Maintenance')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                Under Maintenance
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                AOG
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ $aircraft->aircraftType->manufacturer->name ?? '-' }} &bull;
                        <span class="text-slate-200 font-semibold">{{ $aircraft->aircraftType->name ?? '-' }}</span> &bull;
                        MSN: <span class="font-mono text-slate-200">{{ $aircraft->msn }}</span> &bull;
                        Akses Divisi: <span class="text-sky-300 font-semibold">{{ auth()->user()->division ?? auth()->user()->roles->first()?->name }}</span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs">
                    <span class="text-slate-400 block text-[10px] uppercase">Total FH / FC</span>
                    <span class="font-mono font-bold text-sky-300">{{ number_format($aircraft->total_fh, 1) }} FH</span>
                    <span class="text-slate-600 mx-1">/</span>
                    <span class="font-mono font-bold text-purple-300">{{ number_format($aircraft->total_fc) }} FC</span>
                </div>

                <a href="{{ route('engineering.aircrafts.show', $aircraft) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/30 text-sky-300 text-xs font-semibold border border-sky-500/30 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Buka Buku Teknis</span>
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $currentUser = auth()->user();
        $foldersPayload = $visibleFolders->map(function ($folder) use ($aircraft, $currentUser) {
            $cleanName = preg_replace('/^[A-Z0-9]+\s*(?:-\s*[A-Z0-9]+)?\s*[.\-–—:]\s*/i', '', $folder->name);
            $displayName = trim((string) $cleanName) !== '' ? trim((string) $cleanName) : $folder->name;

            return [
                'id' => $folder->id,
                'code' => $folder->code,
                'name' => $folder->name,
                'display_name' => $displayName,
                'owner_division' => $folder->owner_division,
                'is_view_only_for_others' => (bool) $folder->is_view_only_for_others,
                'is_missing' => (bool) $folder->is_missing,
                'can_edit' => $folder->canEdit($currentUser),
                'upload_url' => route('engineering.aircrafts.documents.upload', [$aircraft->id, $folder->id]),
                'documents' => $folder->documents->sortByDesc('id')->values()->map(function ($doc) use ($aircraft, $folder) {
                    return [
                        'id' => $doc->id,
                        'title' => $doc->title,
                        'doc_number' => $doc->doc_number,
                        'file_name' => $doc->file_name,
                        'version' => $doc->version,
                        'uploaded_by' => $doc->uploadedBy->name ?? 'User',
                        'date_formatted' => $doc->created_at ? $doc->created_at->format('d M Y H:i') : '-',
                        'stream_url' => route('documents.stream', $doc->id),
                        'download_url' => route('documents.download', $doc->id),
                        'update_url' => route('engineering.aircrafts.documents.update', [$aircraft->id, $folder->id, $doc->id]),
                        'delete_url' => route('engineering.aircrafts.documents.destroy', [$aircraft->id, $folder->id, $doc->id]),
                    ];
                })->toArray(),
            ];
        })->values();

        $logsPayload = $folderLogs->map(function ($log) {
            return [
                'id' => $log->id,
                'target_id' => $log->target_id,
                'action' => $log->action,
                'description' => $log->description,
                'user' => $log->user->name ?? 'User',
                'created_at' => $log->created_at ? $log->created_at->format('d M Y H:i') : '-',
            ];
        })->values();
    @endphp

    <div x-data="{
        folders: {{ json_encode($foldersPayload) }},
        logs: {{ json_encode($logsPayload) }},
        searchQuery: '',
        statusFilter: 'all',
        selectedFolderId: null,
        uploadModal: false,
        editModal: false,
        editDoc: { id: null, title: '', doc_number: '', version: 1, update_url: '' },

        init() {
            if (this.folders.length > 0) {
                this.selectedFolderId = this.folders[0].id;
            }
        },

        get filteredFolders() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.folders.filter(f => {
                const matchesSearch = !q ||
                    f.code.toLowerCase().includes(q) ||
                    f.display_name.toLowerCase().includes(q) ||
                    f.name.toLowerCase().includes(q) ||
                    f.owner_division.toLowerCase().includes(q);

                let matchesStatus = true;
                if (this.statusFilter === 'active') matchesStatus = !f.is_missing;
                if (this.statusFilter === 'missing') matchesStatus = f.is_missing;
                if (this.statusFilter === 'readonly') matchesStatus = !f.can_edit;

                return matchesSearch && matchesStatus;
            });
        },

        get selectedFolder() {
            return this.folders.find(f => f.id === this.selectedFolderId) || this.filteredFolders[0] || null;
        },

        get selectedFolderLogs() {
            if (!this.selectedFolder) return [];
            return this.logs.filter(l => l.target_id === this.selectedFolder.id);
        },

        selectFolder(id) {
            this.selectedFolderId = id;
        },

        openUploadModal() {
            if (!this.selectedFolder || !this.selectedFolder.can_edit) return;
            this.uploadModal = true;
        },

        openEditModal(doc) {
            if (!this.selectedFolder || !this.selectedFolder.can_edit) return;
            this.editDoc = {
                id: doc.id,
                title: doc.title,
                doc_number: doc.doc_number,
                version: doc.version,
                update_url: doc.update_url,
            };
            this.editModal = true;
        },

        previewPdf(doc) {
            if (window.openEapPdfViewer) {
                window.openEapPdfViewer(doc.stream_url, doc.title + ' (' + doc.doc_number + ')', doc.download_url);
            }
        },

        divisionBadgeClass(div) {
            const map = {
                'Quality': 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                'Engineering': 'bg-sky-500/15 text-sky-300 border-sky-500/30',
                'Planning': 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                'MTC': 'bg-purple-500/15 text-purple-300 border-purple-500/30',
            };
            return map[div] || 'bg-slate-700 text-slate-300 border-slate-600';
        }
    }" class="space-y-6">

        @if (isset($errors) && $errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
                <p class="font-bold">Terjadi kesalahan validasi berkas:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Split-Pane Container -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT PANEL: Daftar Folder Arsip Sesuai Hak Akses Divisi -->
            <div class="lg:col-span-5 xl:col-span-4 bg-slate-900/95 border border-slate-800 rounded-2xl shadow-xl overflow-hidden flex flex-col">
                <div class="p-4 border-b border-slate-800 space-y-3 bg-slate-900">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                            </svg>
                            Folder Arsip ({{ $visibleFolders->count() }})
                        </h2>
                        <span class="text-[11px] font-semibold text-slate-400" x-text="filteredFolders.length + ' tampil'"></span>
                    </div>

                    <!-- Search Box -->
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Cari nama atau kode folder..."
                               class="w-full pl-9 pr-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                    </div>

                    <!-- Filter Pills -->
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="statusFilter = 'all'"
                                :class="statusFilter === 'all' ? 'bg-sky-600 text-white border-sky-500' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition">
                            Semua
                        </button>
                        <button type="button" @click="statusFilter = 'active'"
                                :class="statusFilter === 'active' ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition">
                            Active
                        </button>
                        <button type="button" @click="statusFilter = 'missing'"
                                :class="statusFilter === 'missing' ? 'bg-rose-600 text-white border-rose-500' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition">
                            Missing
                        </button>
                        <button type="button" @click="statusFilter = 'readonly'"
                                :class="statusFilter === 'readonly' ? 'bg-amber-600 text-white border-amber-500' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition">
                            View Only
                        </button>
                    </div>
                </div>

                <!-- Scrollable Folder List -->
                <div class="max-h-[68vh] overflow-y-auto divide-y divide-slate-800/70">
                    <template x-for="folder in filteredFolders" :key="folder.id">
                        <button type="button"
                                @click="selectFolder(folder.id)"
                                :class="selectedFolder && selectedFolder.id === folder.id ? 'bg-sky-600/15 border-l-4 border-l-sky-400' : 'hover:bg-slate-800/60 border-l-4 border-l-transparent'"
                                class="w-full text-left p-3.5 transition flex flex-col gap-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-100 leading-snug" x-text="folder.display_name"></span>
                                <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 text-slate-300 border border-slate-700"
                                      x-text="folder.documents.length + ' PDF'"></span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold border"
                                      :class="divisionBadgeClass(folder.owner_division)"
                                      x-text="folder.owner_division"></span>

                                <template x-if="folder.is_missing">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30">
                                        Missing
                                    </span>
                                </template>
                                <template x-if="!folder.is_missing">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                        Active
                                    </span>
                                </template>

                                <template x-if="!folder.can_edit">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                        View Only
                                    </span>
                                </template>
                            </div>
                        </button>
                    </template>

                    <template x-if="filteredFolders.length === 0">
                        <div class="p-8 text-center text-xs text-slate-400">
                            Tidak ada folder arsip yang cocok dengan pencarian atau hak akses divisi Anda.
                        </div>
                    </template>
                </div>
            </div>

            <!-- RIGHT PANEL: Detail Sub-Folder, Upload/Update PDF, File List & Audit Log -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-6">
                <template x-if="selectedFolder">
                    <div class="space-y-6">

                        <!-- Folder Header Card -->
                        <div class="bg-slate-900/95 border border-slate-800 rounded-2xl p-6 shadow-xl">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold border"
                                              :class="divisionBadgeClass(selectedFolder.owner_division)"
                                              x-text="'Pemilik: ' + selectedFolder.owner_division"></span>

                                        <template x-if="selectedFolder.can_edit">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                                Full Access
                                            </span>
                                        </template>
                                        <template x-if="!selectedFolder.can_edit">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                                View Only
                                            </span>
                                        </template>

                                        <template x-if="selectedFolder.is_missing">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30">
                                                Status: Missing
                                            </span>
                                        </template>
                                        <template x-if="!selectedFolder.is_missing">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                                Status: Active
                                            </span>
                                        </template>
                                    </div>

                                    <h2 class="text-lg sm:text-xl font-bold text-white leading-snug" x-text="selectedFolder.display_name"></h2>
                                </div>

                                <!-- Upload Button (Only for owner division / Super Admin) -->
                                <template x-if="selectedFolder.can_edit">
                                    <button type="button"
                                            @click="openUploadModal()"
                                            class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold shadow-lg shadow-emerald-600/25 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                        </svg>
                                        <span>+ Upload Multi-PDF</span>
                                    </button>
                                </template>
                            </div>

                            <!-- Missing Slot Info Banner -->
                            <template x-if="selectedFolder.is_missing">
                                <div class="mt-4 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-2.5">
                                        <svg class="w-4 h-4 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <div>
                                            <p class="font-bold text-rose-300">Slot Folder Berstatus Missing</p>
                                            <p class="text-rose-200/80 mt-0.5">Berkas fisik/scan untuk kode ini belum ditemukan saat audit awal. Slot folder tetap disediakan agar mudah di-upload saat dokumen ditemukan.</p>
                                        </div>
                                    </div>
                                    <template x-if="selectedFolder.can_edit">
                                        <button type="button" @click="openUploadModal()"
                                                class="shrink-0 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-semibold transition">
                                            Lengkapi Berkas
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <!-- View-Only Info Banner for Non-Owner -->
                            <template x-if="!selectedFolder.can_edit">
                                <div class="mt-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs flex items-center gap-2.5">
                                    <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Mode <strong>View Only</strong>: Anda dapat melihat, melakukan preview, dan mengunduh PDF. Hanya divisi <strong x-text="selectedFolder.owner_division"></strong> atau <strong>Super Admin</strong> yang dapat mengunggah atau mengubah dokumen di folder ini.</span>
                                </div>
                            </template>
                        </div>

                        <!-- Stored PDF Files Card -->
                        <div class="bg-slate-900/95 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                    <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Daftar File PDF Tersimpan
                                </h3>
                                <span class="text-xs font-semibold text-slate-400" x-text="selectedFolder.documents.length + ' Dokumen'"></span>
                            </div>

                            <div class="space-y-3">
                                <template x-for="doc in selectedFolder.documents" :key="doc.id">
                                    <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 hover:border-slate-700 transition flex flex-col md:flex-row md:items-center justify-between gap-4">
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded bg-sky-500/15 text-sky-300 border border-sky-500/30 font-mono text-[10px] font-bold"
                                                      x-text="doc.doc_number"></span>
                                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 text-[10px] font-semibold"
                                                      x-text="'v' + doc.version"></span>
                                            </div>
                                            <h4 class="text-sm font-bold text-white truncate" x-text="doc.title"></h4>
                                            <p class="text-[11px] text-slate-400">
                                                File: <span class="text-slate-300 font-mono" x-text="doc.file_name"></span>
                                                &bull; Diunggah oleh <span class="text-slate-300" x-text="doc.uploaded_by"></span>
                                                (<span x-text="doc.date_formatted"></span>)
                                            </p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            <button type="button"
                                                    @click="previewPdf(doc)"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-sky-600/20 hover:bg-sky-600/30 text-sky-300 border border-sky-500/30 text-xs font-semibold transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                Preview PDF
                                            </button>

                                            <a :href="doc.download_url"
                                               download
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                </svg>
                                                Download
                                            </a>

                                            <template x-if="selectedFolder.can_edit">
                                                <div class="flex items-center gap-2">
                                                    <button type="button"
                                                            @click="openEditModal(doc)"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 text-xs font-semibold transition">
                                                        Revisi
                                                    </button>

                                                    <form :action="doc.delete_url" method="POST"
                                                          onsubmit="return confirm('Hapus berkas PDF ini secara permanen dari arsip?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 text-xs font-semibold transition">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="selectedFolder.documents.length === 0">
                                    <div class="py-10 text-center rounded-xl border border-dashed border-slate-800 bg-slate-950/40">
                                        <p class="text-xs text-slate-400">Belum ada file PDF yang diunggah pada folder ini.</p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Folder Audit Log Card -->
                        <div class="bg-slate-900/95 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                    <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Riwayat Audit Log Folder
                                </h3>
                                <span class="text-xs text-slate-400" x-text="selectedFolderLogs.length + ' Catatan'"></span>
                            </div>

                            <div class="space-y-2.5">
                                <template x-for="log in selectedFolderLogs" :key="log.id">
                                    <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 text-xs space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300 border border-purple-500/30 font-mono text-[10px] font-bold"
                                                  x-text="log.action"></span>
                                            <span class="text-[11px] text-slate-400" x-text="log.user + ' • ' + log.created_at"></span>
                                        </div>
                                        <p class="text-slate-200 leading-relaxed" x-text="log.description"></p>
                                    </div>
                                </template>

                                <template x-if="selectedFolderLogs.length === 0">
                                    <p class="text-xs text-slate-500 italic py-4 text-center">Belum ada riwayat aktivitas audit untuk folder ini.</p>
                                </template>
                            </div>
                        </div>

                    </div>
                </template>
            </div>
        </div>

        <!-- MODAL: Upload Multi-PDF -->
        <div x-show="uploadModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="uploadModal = false"></div>

                <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-white">Upload Dokumen Arsip PDF</h3>
                            <p class="text-xs text-slate-400 mt-0.5" x-text="selectedFolder ? selectedFolder.display_name : ''"></p>
                        </div>
                        <button type="button" @click="uploadModal = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form :action="selectedFolder ? selectedFolder.upload_url : '#'" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Judul Dokumen (Opsional)</label>
                            <input type="text" name="title" placeholder="Kosongkan untuk menggunakan nama file asli..."
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Nomor Dokumen / Referensi (Opsional)</label>
                            <input type="text" name="doc_number" placeholder="Contoh: PK-NYU-A001-2026"
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-emerald-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Pilih File PDF (Bisa Multi-File, Maks 10MB/file) *</label>
                            <input type="file" name="pdf_files[]" multiple accept="application/pdf,.pdf" required
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-200 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500">
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                            <button type="button" @click="uploadModal = false"
                                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                                Upload &amp; Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Revisi / Update Dokumen -->
        <div x-show="editModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm" @click="editModal = false"></div>

                <div class="relative bg-slate-900 border border-slate-700 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-white">Revisi / Update Dokumen Arsip</h3>
                            <p class="text-xs text-slate-400 mt-0.5" x-text="'Versi saat ini: v' + editDoc.version"></p>
                        </div>
                        <button type="button" @click="editModal = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form :action="editDoc.update_url" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Judul Dokumen *</label>
                            <input type="text" name="title" x-model="editDoc.title" required
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-amber-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Nomor Dokumen *</label>
                            <input type="text" name="doc_number" x-model="editDoc.doc_number" required
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-amber-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Ganti File PDF (Opsional, menaikkan versi +1)</label>
                            <input type="file" name="pdf_file" accept="application/pdf,.pdf"
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-slate-950 border border-slate-700 text-slate-200 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-500">
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-800">
                            <button type="button" @click="editModal = false"
                                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold transition">
                                Simpan Revisi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
