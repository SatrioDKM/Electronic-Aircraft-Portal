@props(['documents', 'aircrafts', 'category', 'categoryKey', 'pageTitle', 'badgeColor' => 'sky'])

<div x-data="{
    uploadModal: false,
    editModal: false,
    previewModal: false,
    previewUrl: '',
    previewTitle: '',
    activeDoc: { id: null, title: '', doc_number: '', aircraft_id: '', expiry_date: '', version: 1 },
    openPreview(url, title, downloadUrl) {
        if (window.openEapPdfViewer) {
            window.openEapPdfViewer(url, title, downloadUrl || url);
        } else {
            this.previewUrl = url;
            this.previewTitle = title;
            this.previewModal = true;
        }
    },
    openEdit(doc) {
        this.activeDoc = {
            id: doc.id,
            title: doc.title,
            doc_number: doc.doc_number,
            aircraft_id: doc.aircraft_id || '',
            expiry_date: doc.expiry_date ? doc.expiry_date.substring(0, 10) : '',
            version: doc.version
        };
        this.editModal = true;
    }
}" class="space-y-6">

    <!-- Search & Filter Bar + Action -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-xl">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Search Form -->
            <form method="GET" action="{{ url()->current() }}" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Search Query -->
                <div>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul atau no. dokumen..."
                           class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                </div>

                <!-- Aircraft Filter -->
                <div>
                    <select name="aircraft_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        <option value="">Semua Pesawat / Fleet-Wide</option>
                        <option value="fleet_wide" {{ request('aircraft_id') === 'fleet_wide' ? 'selected' : '' }}>-- Fleet Wide (Tanpa Pesawat Spesifik) --</option>
                        @foreach ($aircrafts as $ac)
                            <option value="{{ $ac->id }}" {{ request('aircraft_id') == $ac->id ? 'selected' : '' }}>
                                {{ $ac->registration_number }} ({{ $ac->aircraftType->name ?? '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit & Reset -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold border border-slate-700 transition flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['q', 'aircraft_id', 'compliance_status']))
                        <a href="{{ url()->current() }}" class="px-3 py-2 bg-slate-950 hover:bg-slate-800 text-slate-400 hover:text-slate-200 rounded-xl text-xs border border-slate-800 transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Upload Button -->
            <button type="button"
                    @click="uploadModal = true"
                    class="px-4 py-2 bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-500 hover:to-blue-500 text-white text-xs font-semibold rounded-xl shadow-lg shadow-sky-600/30 transition flex items-center justify-center gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Upload Dokumen PDF Baru</span>
            </button>
        </div>
    </div>

    <!-- Documents Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800 flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200 flex items-center gap-2">
                <span>Daftar Dokumen {{ $category }}</span>
                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-slate-800 text-sky-400">
                    {{ $documents->count() }} Files
                </span>
            </h2>
            <span class="text-xs text-slate-400">Format: PDF Max 10MB</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                    <tr>
                        <th class="py-3 px-4">Doc Number & Version</th>
                        <th class="py-3 px-4">Title & Description</th>
                        <th class="py-3 px-4">Applicable Aircraft</th>
                        <th class="py-3 px-4">Compliance Status</th>
                        <th class="py-3 px-4">Expiry Date</th>
                        <th class="py-3 px-4">Uploaded / Approved By</th>
                        <th class="py-3 px-4 text-center">Aksi Dokumen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($documents as $doc)
                        <tr class="hover:bg-slate-800/50 transition">
                            <!-- Doc Number & Version -->
                            <td class="py-3 px-4 font-mono whitespace-nowrap">
                                <span class="font-bold text-sky-400 block">{{ $doc->doc_number }}</span>
                                <span class="text-[10px] text-slate-400 bg-slate-800 px-1.5 py-0.2 rounded font-sans">v{{ $doc->version }}</span>
                            </td>

                            <!-- Title -->
                            <td class="py-3 px-4">
                                <div class="text-slate-100 font-semibold">{{ $doc->title }}</div>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $doc->file_name }}</div>
                            </td>

                            <!-- Applicable Aircraft -->
                            <td class="py-3 px-4 whitespace-nowrap font-mono">
                                @if ($doc->aircraft)
                                    <span class="px-2 py-0.5 rounded bg-sky-500/10 text-sky-300 border border-sky-500/20 font-bold">
                                        {{ $doc->aircraft->registration_number }}
                                    </span>
                                @else
                                    <span class="text-slate-500 italic">Fleet Wide</span>
                                @endif
                            </td>

                            <!-- Compliance Status -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold
                                    @if($doc->compliance_status === 'Approved' || $doc->compliance_status === 'Complied') bg-emerald-500/15 text-emerald-400 border border-emerald-500/30
                                    @elseif($doc->compliance_status === 'In Progress') bg-amber-500/15 text-amber-400 border border-amber-500/30
                                    @else bg-slate-800 text-slate-400 border border-slate-700 @endif">
                                    {{ $doc->compliance_status }}
                                </span>
                            </td>

                            <!-- Expiry Date -->
                            <td class="py-3 px-4 font-mono whitespace-nowrap text-slate-300">
                                {{ $doc->expiry_date ? $doc->expiry_date->format('d M Y') : '-' }}
                            </td>

                            <!-- Users -->
                            <td class="py-3 px-4 text-xs whitespace-nowrap">
                                <div class="text-slate-300">{{ $doc->uploadedBy->name ?? 'System' }}</div>
                                @if ($doc->approvedBy)
                                    <div class="text-[10px] text-emerald-400 flex items-center gap-1 mt-0.5">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ $doc->approvedBy->name }}</span>
                                    </div>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Preview PDF Button -->
                                    <button type="button"
                                            @click="openPreview('{{ route('documents.stream', $doc->id) }}', '{{ addslashes($doc->title) }} ({{ $doc->doc_number }})', '{{ route('documents.download', $doc->id) }}')"
                                            class="px-2 py-1 bg-sky-600/20 text-sky-300 hover:bg-sky-600/30 border border-sky-500/30 rounded-lg text-xs font-semibold flex items-center gap-1 transition"
                                            title="Pratinjau PDF">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Preview</span>
                                    </button>

                                    <!-- Download Button -->
                                    <a href="{{ route('documents.download', $doc->id) }}" download
                                       class="p-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition"
                                       title="Download File">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                    </a>

                                    <!-- Edit / Revise Button -->
                                    <button type="button"
                                            @click="openEdit({{ json_encode($doc) }})"
                                            class="p-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-400 hover:text-amber-300 transition"
                                            title="Edit Metadata / Upload Revisi (v+1)">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    <!-- Approve Button (Requires approve_documents permission) -->
                                    @can('approve_documents')
                                        @if ($doc->compliance_status !== 'Approved')
                                            <form method="POST" action="{{ route('documents.approve', $doc) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        onclick="return confirm('Sahkan dokumen {{ $doc->doc_number }} sebagai Approved?')"
                                                        class="px-2 py-1 bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600/30 border border-emerald-500/30 rounded-lg text-xs font-semibold transition"
                                                        title="Approve / Sahkan Dokumen">
                                                    Approve
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    <!-- Delete Button -->
                                    <form method="POST" action="{{ route('documents.destroy', $doc) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                onclick="return confirm('Hapus permanen dokumen {{ $doc->doc_number }} beserta filenya?')"
                                                class="p-1 rounded-lg bg-slate-800 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 transition"
                                                title="Hapus Dokumen">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada dokumen ditemukan pada kategori {{ $category }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: Upload Dokumen Baru -->
    <div x-show="uploadModal"
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        <div class="min-h-screen px-4 flex items-center justify-center py-6">
            <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                 @click="uploadModal = false"></div>

            <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Upload Dokumen {{ $category }} Baru
                    </h3>
                    <button @click="uploadModal = false" class="text-slate-400 hover:text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="category" value="{{ $category }}" />

                    <!-- Title -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            Judul Dokumen
                        </label>
                        <input type="text" name="title" required placeholder="misal: Annual Quality Audit Report"
                               class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                    </div>

                    <!-- Doc Number -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            Nomor Dokumen
                        </label>
                        <input type="text" name="doc_number" required placeholder="misal: QA-2026-AUDIT-01"
                               class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Aircraft (Optional) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Pesawat (Opsional)
                            </label>
                            <select name="aircraft_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                                <option value="">-- Fleet Wide / Tidak Terikat --</option>
                                @foreach ($aircrafts as $ac)
                                    <option value="{{ $ac->id }}">{{ $ac->registration_number }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Expiry Date (Optional) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Tanggal Berlaku / Expiry
                            </label>
                            <input type="date" name="expiry_date"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none" />
                        </div>
                    </div>

                    <!-- PDF File Upload -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            File PDF Dokumen (Maks. 10MB)
                        </label>
                        <input type="file" name="pdf_file" accept="application/pdf" required
                               class="w-full text-xs text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-600 file:text-white hover:file:bg-sky-500 cursor-pointer bg-slate-950 border border-slate-700 rounded-xl p-1" />
                    </div>

                    <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="uploadModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-sky-600 hover:bg-sky-500 shadow-lg shadow-sky-600/30">
                            Upload Dokumen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: Edit / Revisi Dokumen (Auto Version Increment) -->
    <div x-show="editModal"
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        <div class="min-h-screen px-4 flex items-center justify-center py-6">
            <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                 @click="editModal = false"></div>

            <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 shadow-2xl z-10">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit & Revisi Dokumen
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Jika file PDF baru diunggah, versi akan otomatis naik ke <strong class="text-amber-400" x-text="'v' + (parseInt(activeDoc.version) + 1)"></strong>.
                        </p>
                    </div>
                    <button @click="editModal = false" class="text-slate-400 hover:text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form :action="'{{ url('/documents') }}/' + activeDoc.id" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <!-- Title -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            Judul Dokumen
                        </label>
                        <input type="text" name="title" x-model="activeDoc.title" required
                               class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                    </div>

                    <!-- Doc Number -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            Nomor Dokumen
                        </label>
                        <input type="text" name="doc_number" x-model="activeDoc.doc_number" required
                               class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Aircraft (Optional) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Pesawat (Opsional)
                            </label>
                            <select name="aircraft_id" x-model="activeDoc.aircraft_id" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                <option value="">-- Fleet Wide / Tidak Terikat --</option>
                                @foreach ($aircrafts as $ac)
                                    <option value="{{ $ac->id }}">{{ $ac->registration_number }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Expiry Date (Optional) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                Tanggal Berlaku / Expiry
                            </label>
                            <input type="date" name="expiry_date" x-model="activeDoc.expiry_date"
                                   class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-100 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none" />
                        </div>
                    </div>

                    <!-- PDF File Upload (Optional for revision) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                            Unggah Revisi File PDF Baru (Opsional)
                        </label>
                        <input type="file" name="pdf_file" accept="application/pdf"
                               class="w-full text-xs text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-500 cursor-pointer bg-slate-950 border border-slate-700 rounded-xl p-1" />
                        <span class="text-[10px] text-slate-500 mt-0.5 block">Kosongkan jika hanya memperbarui data teks/metadata tanpa mengganti berkas PDF.</span>
                    </div>

                    <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-500 shadow-lg shadow-amber-600/30">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: Preview PDF Modal -->
    <div x-show="previewModal"
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">
        <div class="min-h-screen px-4 flex items-center justify-center py-6">
            <div class="fixed inset-0 bg-slate-950/90 backdrop-blur-md"
                 @click="previewModal = false"></div>

            <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-4xl w-full p-6 shadow-2xl z-10 flex flex-col h-[85vh]">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800 shrink-0">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <h3 class="text-base font-bold text-white truncate" x-text="previewTitle"></h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <a :href="previewUrl" download class="px-3 py-1 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-sky-400 transition flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Download</span>
                        </a>
                        <button @click="previewModal = false" class="text-slate-400 hover:text-white">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex-1 bg-slate-950 rounded-xl overflow-hidden mt-4 border border-slate-800">
                    <iframe :src="previewUrl" class="w-full h-full border-0"></iframe>
                </div>
            </div>
        </div>
    </div>

</div>
