<!-- Global In-Browser PDF Viewer Modal (Built with PDF.js - Prevents IDM Download Interception) -->
<div x-data="eapPdfViewer()"
     @open-pdf-modal.window="openPdf($event.detail)"
     @keydown.escape.window="if(isOpen) closePdf()"
     x-cloak>

    <!-- Modal Backdrop & Dialog -->
    <div x-show="isOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[100] flex items-center justify-center p-2 sm:p-4 bg-slate-950/85 backdrop-blur-md"
         style="display: none;">

        <!-- Modal Container -->
        <div class="relative w-full max-w-6xl h-[92vh] flex flex-col bg-slate-900 border border-slate-700/80 rounded-2xl shadow-2xl overflow-hidden"
             @click.outside="closePdf()">

            <!-- Topbar Header -->
            <div class="h-16 px-4 sm:px-6 bg-slate-900 border-b border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <!-- Left: Doc Icon & Title -->
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm sm:text-base font-bold text-white truncate" x-text="title"></h3>
                            <span class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                In-Browser PDF Viewer
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 truncate">Pratinjau visual langsung tanpa unduhan pihak ketiga</p>
                    </div>
                </div>

                <!-- Center: Pagination & Zoom Controls -->
                <div class="hidden sm:flex items-center gap-2 bg-slate-950/60 px-3 py-1.5 rounded-xl border border-slate-800">
                    <!-- Page Nav -->
                    <div class="flex items-center gap-1 text-xs text-slate-300">
                        <button type="button"
                                @click="prevPage()"
                                :disabled="pageNum <= 1 || pageRendering"
                                class="p-1 rounded hover:bg-slate-800 disabled:opacity-40 disabled:hover:bg-transparent text-slate-300 hover:text-white transition"
                                title="Halaman Sebelumnya (Panah Kiri)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                        <span class="px-2 font-medium">
                            Hal. <span class="font-bold text-white" x-text="pageNum"></span> / <span x-text="numPages || '-'"></span>
                        </span>
                        <button type="button"
                                @click="nextPage()"
                                :disabled="pageNum >= numPages || pageRendering"
                                class="p-1 rounded hover:bg-slate-800 disabled:opacity-40 disabled:hover:bg-transparent text-slate-300 hover:text-white transition"
                                title="Halaman Selanjutnya (Panah Kanan)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>

                    <div class="w-px h-4 bg-slate-800 mx-1"></div>

                    <!-- Zoom Controls -->
                    <div class="flex items-center gap-1">
                        <button type="button"
                                @click="zoomOut()"
                                class="p-1 rounded hover:bg-slate-800 text-slate-300 hover:text-white transition"
                                title="Zoom Out (-)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                            </svg>
                        </button>
                        <span class="text-xs font-semibold text-slate-300 min-w-[42px] text-center" x-text="Math.round(scale * 100) + '%'"></span>
                        <button type="button"
                                @click="zoomIn()"
                                class="p-1 rounded hover:bg-slate-800 text-slate-300 hover:text-white transition"
                                title="Zoom In (+)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                        <button type="button"
                                @click="resetZoom()"
                                class="px-1.5 py-0.5 rounded text-[10px] font-semibold hover:bg-slate-800 text-slate-400 hover:text-white transition"
                                title="Reset 100%">
                            100%
                        </button>
                    </div>
                </div>

                <!-- Right: Action Buttons (Download Asli & Close) -->
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="downloadUrl"
                       download
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-sky-400 hover:text-sky-300 text-xs font-semibold border border-slate-700 transition"
                       title="Download berkas fisik asli">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span class="hidden md:inline">Download</span>
                    </a>

                    <button type="button"
                            @click="closePdf()"
                            class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition"
                            title="Tutup (Esc)">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Sub-Toolbar -->
            <div class="sm:hidden px-4 py-2 bg-slate-950/80 border-b border-slate-800 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <button type="button" @click="prevPage()" :disabled="pageNum <= 1" class="px-2 py-1 rounded bg-slate-800 text-slate-300 disabled:opacity-40">Prev</button>
                    <span class="text-slate-300">Hal. <b class="text-white" x-text="pageNum"></b>/<span x-text="numPages"></span></span>
                    <button type="button" @click="nextPage()" :disabled="pageNum >= numPages" class="px-2 py-1 rounded bg-slate-800 text-slate-300 disabled:opacity-40">Next</button>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" @click="zoomOut()" class="p-1 rounded bg-slate-800 text-slate-300">-</button>
                    <span class="text-slate-300 px-1 text-xs" x-text="Math.round(scale * 100) + '%'"></span>
                    <button type="button" @click="zoomIn()" class="p-1 rounded bg-slate-800 text-slate-300">+</button>
                </div>
            </div>

            <!-- Modal Body (Canvas & Loader) -->
            <div id="eap-pdf-viewer-container" class="flex-1 overflow-auto bg-slate-950/90 p-4 sm:p-6 flex flex-col items-center justify-start relative">

                <!-- Loading State -->
                <div x-show="loading" class="my-auto flex flex-col items-center justify-center p-8 text-center">
                    <div class="w-12 h-12 rounded-full border-4 border-sky-500/20 border-t-sky-500 animate-spin mb-4"></div>
                    <h4 class="text-base font-semibold text-white">Memuat Dokumen PDF...</h4>
                    <p class="text-xs text-slate-400 mt-1" x-text="loadingProgress || 'Mengambil data dari server...'"></p>
                </div>

                <!-- Error State -->
                <div x-show="!loading && errorMessage" class="my-auto max-w-md p-6 rounded-2xl bg-slate-900 border border-rose-500/30 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-rose-500/10 text-rose-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h4 class="text-base font-bold text-white mb-1">Gagal Membuka Dokumen</h4>
                    <p class="text-xs text-slate-400 mb-4" x-text="errorMessage"></p>
                    <div class="flex items-center justify-center gap-2">
                        <a :href="downloadUrl" download class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold transition">
                            Coba Unduh Langsung
                        </a>
                        <button type="button" @click="closePdf()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                            Tutup
                        </button>
                    </div>
                </div>

                <!-- Canvas Viewer -->
                <div x-show="!loading && !errorMessage" class="flex flex-col items-center">
                    <div class="relative shadow-2xl rounded-lg overflow-hidden border border-slate-700/80 bg-white">
                        <canvas id="eap-pdf-canvas" class="block max-w-full"></canvas>
                        
                        <!-- Page Rendering Indicator Overlay -->
                        <div x-show="pageRendering" class="absolute inset-0 bg-slate-900/30 backdrop-blur-[1px] flex items-center justify-center">
                            <div class="w-8 h-8 rounded-full border-2 border-sky-400 border-t-transparent animate-spin"></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer Status -->
            <div class="h-10 px-6 bg-slate-900/90 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400 shrink-0">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                    <span>Format: Portable Document Format (PDF)</span>
                </div>
                <div>
                    Navigasi: <kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 font-mono text-[10px]">←</kbd> / <kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 font-mono text-[10px]">→</kbd> ganti hal, <kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 font-mono text-[10px]">Esc</kbd> tutup
                </div>
            </div>

        </div>
    </div>
</div>

<script>
// Keep PDF.js document and task instances outside Alpine's reactive state
// (Alpine Proxies break modern JS classes that use private fields like #d)
let _eapActivePdfDoc = null;
let _eapCurrentRenderTask = null;

function eapPdfViewer() {
    return {
        isOpen: false,
        title: '',
        streamUrl: '',
        downloadUrl: '',
        loading: false,
        loadingProgress: '',
        errorMessage: '',
        pageNum: 1,
        numPages: 0,
        pageRendering: false,
        pageNumPending: null,
        scale: 1.25,

        openPdf(data) {
            this.title = data.title || 'Dokumen Teknis';
            this.streamUrl = data.streamUrl || '';
            this.downloadUrl = data.downloadUrl || data.streamUrl || '#';
            this.isOpen = true;
            this.loading = true;
            this.loadingProgress = 'Menghubungkan ke server...';
            this.errorMessage = '';
            this.pageNum = 1;
            this.numPages = 0;
            this.scale = 1.25;

            if (_eapActivePdfDoc) {
                try { _eapActivePdfDoc.destroy(); } catch(e) {}
                _eapActivePdfDoc = null;
            }

            // Fetch the PDF as ArrayBuffer to bypass any IDM / external download manager interception
            fetch(this.streamUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/pdf, */*'
                }
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error(`Gagal memuat dokumen (Server HTTP ${res.status}: ${res.statusText})`);
                }
                this.loadingProgress = 'Memproses data berkas...';
                return res.arrayBuffer();
            })
            .then(arrayBuffer => {
                if (!window.pdfjsLib) {
                    throw new Error('Pustaka PDF.js belum siap di browser.');
                }
                this.loadingProgress = 'Merender halaman...';
                const loadingTask = window.pdfjsLib.getDocument({
                    data: arrayBuffer,
                    cMapPacked: true
                });

                return loadingTask.promise;
            })
            .then(pdf => {
                // DO NOT store on this.pdfDoc - Alpine Proxy breaks ES class private fields (#d)
                _eapActivePdfDoc = pdf;
                this.numPages = pdf.numPages;
                this.loading = false;
                this.renderPage(this.pageNum);
            })
            .catch(err => {
                console.error('[EAP PDF Viewer Error]', err);
                this.loading = false;
                this.errorMessage = err.message || 'Terjadi kesalahan saat memuat berkas PDF.';
            });
        },

        renderPage(num) {
            if (!_eapActivePdfDoc) return;
            this.pageRendering = true;

            // Cancel any active render task before starting a new one
            if (_eapCurrentRenderTask) {
                try {
                    _eapCurrentRenderTask.cancel();
                } catch(e) {}
                _eapCurrentRenderTask = null;
            }

            _eapActivePdfDoc.getPage(num).then(page => {
                const canvas = document.getElementById('eap-pdf-canvas');
                if (!canvas) {
                    this.pageRendering = false;
                    return;
                }

                const ctx = canvas.getContext('2d');
                const dpr = window.devicePixelRatio || 1;
                const viewport = page.getViewport({ scale: this.scale });

                canvas.width = Math.floor(viewport.width * dpr);
                canvas.height = Math.floor(viewport.height * dpr);
                canvas.style.width = Math.floor(viewport.width) + 'px';
                canvas.style.height = Math.floor(viewport.height) + 'px';

                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport,
                    transform: [dpr, 0, 0, dpr, 0, 0]
                };

                _eapCurrentRenderTask = page.render(renderContext);

                _eapCurrentRenderTask.promise.then(() => {
                    this.pageRendering = false;
                    _eapCurrentRenderTask = null;
                    if (this.pageNumPending !== null) {
                        this.renderPage(this.pageNumPending);
                        this.pageNumPending = null;
                    }
                }).catch(err => {
                    if (err && err.name !== 'RenderingCancelledException') {
                        console.error('[PDF Render Page Error]', err);
                    }
                    this.pageRendering = false;
                });
            }).catch(err => {
                console.error('[PDF Get Page Error]', err);
                this.pageRendering = false;
            });
        },

        queueRenderPage(num) {
            if (this.pageRendering) {
                this.pageNumPending = num;
            } else {
                this.renderPage(num);
            }
        },

        prevPage() {
            if (this.pageNum <= 1) return;
            this.pageNum--;
            this.queueRenderPage(this.pageNum);
        },

        nextPage() {
            if (!_eapActivePdfDoc || this.pageNum >= this.numPages) return;
            this.pageNum++;
            this.queueRenderPage(this.pageNum);
        },

        zoomIn() {
            if (this.scale >= 3.0) return;
            this.scale = Math.round((this.scale + 0.2) * 10) / 10;
            this.queueRenderPage(this.pageNum);
        },

        zoomOut() {
            if (this.scale <= 0.6) return;
            this.scale = Math.round((this.scale - 0.2) * 10) / 10;
            this.queueRenderPage(this.pageNum);
        },

        resetZoom() {
            this.scale = 1.0;
            this.queueRenderPage(this.pageNum);
        },

        closePdf() {
            this.isOpen = false;
            if (_eapCurrentRenderTask) {
                try { _eapCurrentRenderTask.cancel(); } catch(e) {}
                _eapCurrentRenderTask = null;
            }
            if (_eapActivePdfDoc) {
                try { _eapActivePdfDoc.destroy(); } catch(e) {}
                _eapActivePdfDoc = null;
            }
            this.errorMessage = '';
            const canvas = document.getElementById('eap-pdf-canvas');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
        }
    };
}

// Global JS Helper to open PDF from anywhere in the app
window.openEapPdfViewer = function(streamUrl, title, downloadUrl) {
    window.dispatchEvent(new CustomEvent('open-pdf-modal', {
        detail: {
            streamUrl: streamUrl,
            title: title || 'Dokumen Teknis',
            downloadUrl: downloadUrl || streamUrl
        }
    }));
};
</script>
