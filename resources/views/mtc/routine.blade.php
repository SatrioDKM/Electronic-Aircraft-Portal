<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z" />
                    </svg>
                    MTC Rutin Execution & Job Cards
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Eksekusi Tugas Lapangan Teknisi, Digital Sign-off, Upload PDF Dokumen, dan Verifikasi Mutu</p>
            </div>

            <!-- Work Package Selector -->
            @if ($workPackages->count() > 1)
                <div class="flex items-center gap-2">
                    <label class="text-xs text-slate-400 font-medium">Work Package:</label>
                    <select onchange="window.location.href = '{{ route('mtc.routine') }}?wp_id=' + this.value"
                            class="px-3 py-1.5 bg-slate-900 border border-slate-700 rounded-xl text-xs text-slate-200 font-mono focus:ring-2 focus:ring-rose-500 focus:outline-none">
                        @foreach ($workPackages as $wp)
                            <option value="{{ $wp->id }}" {{ $activeWorkPackage && $activeWorkPackage->id == $wp->id ? 'selected' : '' }}>
                                {{ $wp->wp_number }} ({{ $wp->aircraft->registration_number ?? '-' }}) - {{ $wp->progress_percentage }}%
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </x-slot>

    <div x-data="{
        previewModal: false,
        previewUrl: '',
        previewTitle: '',
        uploadModal: false,
        activeJcId: null,
        activeJcNumber: '',
        openPreview(url, title, downloadUrl) {
            if (window.openEapPdfViewer) {
                window.openEapPdfViewer(url, title, downloadUrl || url);
            } else {
                this.previewUrl = url;
                this.previewTitle = title;
                this.previewModal = true;
            }
        },
        openUpload(jcId, jcNum) {
            this.activeJcId = jcId;
            this.activeJcNumber = jcNum;
            this.uploadModal = true;
        }
    }" class="space-y-6">

        @if ($activeWorkPackage)
            <!-- Big Progress Bar & Work Package Banner -->
            <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden">
                <div class="absolute -top-24 -right-24 w-72 h-72 bg-rose-500/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5 mb-2">
                            <span class="px-3 py-1 rounded-xl text-xs font-mono font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                {{ $activeWorkPackage->wp_number }}
                            </span>
                            <span class="px-2.5 py-1 rounded-xl text-xs font-mono font-bold bg-sky-500/15 text-sky-300 border border-sky-500/30">
                                {{ $activeWorkPackage->aircraft->registration_number ?? 'Aircraft' }}
                            </span>
                            <span class="text-xs text-slate-400">
                                {{ $activeWorkPackage->aircraft->aircraftType->manufacturer->name ?? '' }} {{ $activeWorkPackage->aircraft->aircraftType->name ?? '' }} (MSN: {{ $activeWorkPackage->aircraft->msn ?? '-' }})
                            </span>
                        </div>

                        <h2 class="text-2xl font-black text-white tracking-tight">
                            {{ $activeWorkPackage->title }}
                        </h2>
                        <p class="text-xs text-slate-400 mt-1">
                            Periode Pelaksanaan: <span class="font-mono text-slate-200">{{ $activeWorkPackage->planned_start->format('d M Y') }} &mdash; {{ $activeWorkPackage->planned_end->format('d M Y') }}</span>
                            &bull; Status WP: <strong class="text-amber-400">{{ $activeWorkPackage->status }}</strong>
                        </p>
                    </div>

                    <!-- Large Completion Indicator -->
                    <div class="flex items-center gap-6 bg-slate-950/70 border border-slate-800/80 rounded-2xl p-4 sm:p-5">
                        <div class="text-right">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Overall Completion</span>
                            <span class="text-4xl sm:text-5xl font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-400 via-rose-400 to-emerald-400 font-mono">
                                {{ $activeWorkPackage->progress_percentage }}%
                            </span>
                        </div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-rose-600 to-amber-600 flex items-center justify-center text-white font-black text-lg shadow-lg shadow-rose-600/30">
                            {{ count($activeWorkPackage->jobCards->whereIn('status', ['Completed', 'Inspected'])) }}/{{ $activeWorkPackage->jobCards->count() }}
                        </div>
                    </div>
                </div>

                <!-- Prominent Progress Bar 0% - 100% -->
                <div class="mt-6 relative z-10">
                    <div class="flex items-center justify-between text-xs font-mono text-slate-400 mb-1.5">
                        <span>0% DRAFT</span>
                        <span>50% IN PROGRESS</span>
                        <span>100% READY FOR RELEASE</span>
                    </div>
                    <div class="w-full h-4 rounded-full bg-slate-950 border border-slate-800 p-0.5 overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r from-amber-500 via-orange-500 to-emerald-500 transition-all duration-500 shadow-md shadow-emerald-500/20"
                             style="width: {{ $activeWorkPackage->progress_percentage }}%;"></div>
                    </div>
                </div>
            </div>

            <!-- Job Cards Execution Table -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="p-5 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-200 flex items-center gap-2">
                            <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            Tabel Pelaksanaan Job Cards ({{ $activeWorkPackage->jobCards->count() }} Tasks)
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Ubah status langsung, upload bukti tanda tangan Job Card, atau verifikasi Quality</p>
                    </div>

                    <span class="text-xs text-slate-400 font-mono">
                        Target: <strong class="text-sky-400">{{ $activeWorkPackage->aircraft->registration_number ?? '-' }}</strong>
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/80 text-slate-400 uppercase tracking-wider border-b border-slate-800 text-[10px]">
                            <tr>
                                <th class="py-3 px-4">JC Number</th>
                                <th class="py-3 px-4">ATA</th>
                                <th class="py-3 px-4">Task Description</th>
                                <th class="py-3 px-4">Status & Action</th>
                                <th class="py-3 px-4">PDF Job Card</th>
                                <th class="py-3 px-4">Completed By</th>
                                <th class="py-3 px-4">Inspected By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($activeWorkPackage->jobCards as $jc)
                                <tr id="jc-{{ $jc->id }}" class="hover:bg-slate-800/50 transition">
                                    <!-- JC Number -->
                                    <td class="py-3.5 px-4 font-mono font-bold text-sky-400 whitespace-nowrap">
                                        {{ $jc->jc_number }}
                                    </td>

                                    <!-- ATA -->
                                    <td class="py-3.5 px-4 whitespace-nowrap font-mono">
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300">
                                            ATA {{ $jc->ataChapter->chapter_code ?? '-' }}
                                        </span>
                                    </td>

                                    <!-- Task Description -->
                                    <td class="py-3.5 px-4">
                                        <div class="text-slate-200 font-semibold max-w-xs">{{ $jc->task_title }}</div>
                                    </td>

                                    <!-- Status & Quick Action Form -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <form method="POST" action="{{ route('mtc.routine.job_cards.status', $jc) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')

                                            <select name="status" onchange="this.form.submit()"
                                                    class="text-xs px-2.5 py-1 rounded-lg border font-semibold focus:outline-none focus:ring-1 focus:ring-sky-500
                                                    @if($jc->status === 'Inspected') bg-emerald-500/15 text-emerald-400 border-emerald-500/30
                                                    @elseif($jc->status === 'Completed') bg-teal-500/15 text-teal-400 border-teal-500/30
                                                    @elseif($jc->status === 'In Progress') bg-sky-500/15 text-sky-400 border-sky-500/30
                                                    @else bg-slate-800 text-slate-300 border-slate-700 @endif">
                                                <option value="Pending" {{ $jc->status === 'Pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="In Progress" {{ $jc->status === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                                                <option value="Completed" {{ $jc->status === 'Completed' ? 'selected' : '' }}>Completed (Done)</option>
                                                @can('approve_documents')
                                                    <option value="Inspected" {{ $jc->status === 'Inspected' ? 'selected' : '' }}>Inspected (QA Sign-off)</option>
                                                @endcan
                                            </select>
                                        </form>
                                    </td>

                                    <!-- PDF Job Card Column -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($jc->technicalDocument)
                                            <div class="flex items-center gap-2">
                                                <button type="button"
                                                        @click="openPreview('{{ route('documents.stream', $jc->technicalDocument->id) }}', 'Job Card {{ $jc->jc_number }}', '{{ route('documents.download', $jc->technicalDocument->id) }}')"
                                                        class="px-2.5 py-1 rounded-lg bg-sky-600/20 text-sky-300 hover:bg-sky-600/30 border border-sky-500/30 text-xs font-semibold flex items-center gap-1 transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                    <span>Preview PDF (v{{ $jc->technicalDocument->version }})</span>
                                                </button>

                                                <button type="button"
                                                        @click="openUpload({{ $jc->id }}, '{{ $jc->jc_number }}')"
                                                        title="Ganti / Revisi PDF"
                                                        class="p-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                    </svg>
                                                </button>
                                            </div>
                                        @else
                                            <button type="button"
                                                    @click="openUpload({{ $jc->id }}, '{{ $jc->jc_number }}')"
                                                    class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold border border-slate-700 flex items-center gap-1.5 transition">
                                                <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                </svg>
                                                <span>Upload PDF</span>
                                            </button>
                                        @endif
                                    </td>

                                    <!-- Completed By -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($jc->completedBy)
                                            <div class="text-slate-200 font-semibold">{{ $jc->completedBy->name }}</div>
                                            <div class="text-[10px] text-slate-500 font-mono">{{ $jc->completed_at ? $jc->completed_at->format('d M H:i') : '' }}</div>
                                        @else
                                            <span class="text-slate-500 italic">&minus;</span>
                                        @endif
                                    </td>

                                    <!-- Inspected By -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        @if ($jc->inspectedBy)
                                            <span class="inline-flex items-center gap-1 text-emerald-400 font-semibold">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                {{ $jc->inspectedBy->name }}
                                            </span>
                                        @else
                                            <span class="text-slate-500 italic">Pending QA</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                        Tidak ada Job Card pada Work Package ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="p-8 rounded-2xl bg-slate-900 border border-slate-800 text-center text-slate-400 text-sm">
                Belum ada Work Package yang dipilih. Silakan buat Work Package di menu <a href="{{ route('planning.work_packages') }}" class="text-sky-400 underline">Planning</a>.
            </div>
        @endif

        <!-- MODAL: Upload PDF Job Card -->
        <div x-show="uploadModal"
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div class="min-h-screen px-4 flex items-center justify-center">
                <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     @click="uploadModal = false"></div>

                <div class="relative bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl z-10">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            Upload Dokumen PDF Job Card
                        </h3>
                        <button @click="uploadModal = false" class="text-slate-400 hover:text-white">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form :action="'{{ url('/mtc/routine/job-cards') }}/' + activeJcId + '/pdf'" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf

                        <p class="text-xs text-slate-400">
                            Unggah berkas lembar kerja Job Card yang telah ditandatangani untuk <span class="font-mono font-bold text-sky-400" x-text="activeJcNumber"></span>.
                        </p>

                        <div>
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1">
                                File PDF (Maks. 10MB)
                            </label>
                            <input type="file" name="pdf_file" accept="application/pdf" required
                                   class="w-full text-xs text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-rose-600 file:text-white hover:file:bg-rose-500 cursor-pointer bg-slate-950 border border-slate-700 rounded-xl p-1" />
                        </div>

                        <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="uploadModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-500 shadow-lg shadow-rose-600/30">
                                Upload & Simpan PDF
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
</x-app-layout>
