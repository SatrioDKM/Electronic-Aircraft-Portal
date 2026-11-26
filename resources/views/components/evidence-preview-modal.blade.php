<!-- Global Evidence Preview Modal (Supports both PDF via PDF.js and Image inline preview) -->
<div x-data="{
    isOpen: false,
    title: '',
    streamUrl: '',
    downloadUrl: '',
    openImage(data) {
        this.title = data.title || 'Preview Evidence';
        this.streamUrl = data.streamUrl || '';
        this.downloadUrl = data.downloadUrl || data.streamUrl || '#';
        this.isOpen = true;
    },
    close() {
        this.isOpen = false;
        this.streamUrl = '';
    }
}"
@open-image-evidence-modal.window="openImage($event.detail)"
@keydown.escape.window="if (isOpen) close()"
x-cloak>
    <div x-show="isOpen"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md"
         style="display: none;">
        <div class="relative w-full max-w-4xl max-h-[90vh] flex flex-col bg-slate-900 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden"
             @click.outside="close()">
            <div class="h-14 px-5 bg-slate-900 border-b border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <h3 class="text-sm font-bold text-white truncate" x-text="title"></h3>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="downloadUrl" download
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-sky-400 text-xs font-semibold border border-slate-700 transition">
                        Download
                    </a>
                    <button type="button" @click="close()" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="flex-1 overflow-auto bg-slate-950 p-4 flex items-center justify-center">
                <img :src="streamUrl" :alt="title" class="max-w-full max-h-[75vh] rounded-lg shadow-xl border border-slate-800 object-contain">
            </div>
        </div>
    </div>
</div>

<script>
window.openEapEvidencePreview = function(streamUrl, title, downloadUrl, isPdf) {
    if (isPdf && window.openEapPdfViewer) {
        window.openEapPdfViewer(streamUrl, title, downloadUrl || streamUrl);
    } else {
        window.dispatchEvent(new CustomEvent('open-image-evidence-modal', {
            detail: {
                streamUrl: streamUrl,
                title: title || 'Preview Evidence',
                downloadUrl: downloadUrl || streamUrl
            }
        }));
    }
};
</script>
