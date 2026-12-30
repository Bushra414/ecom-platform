<!-- Document Preview Lightbox Modal -->
<div id="driverDocPreviewModal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 backdrop-blur-sm p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="driverDocPreviewTitle"
     onclick="if (event.target === this) closeDriverDocPreview();">
    <div class="w-full max-w-4xl rounded-2xl bg-[#0E1B2E] border border-[#1e3557] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-[#1e3557] bg-[#132238]">
            <h3 id="driverDocPreviewTitle" class="text-sm font-bold text-white truncate"></h3>
            <div class="flex items-center gap-2">
                <a id="driverDocPreviewExternal"
                   href="#"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#E89725] border border-[#1e3557] transition">
                    {{ app()->getLocale() === 'ar' ? 'فتح في تبويب جديد' : 'Open in New Tab' }}
                </a>
                <button type="button"
                        onclick="closeDriverDocPreview()"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 transition">
                    {{ app()->getLocale() === 'ar' ? 'إغلاق' : 'Close' }}
                </button>
            </div>
        </div>
        <div class="p-4 flex-1 overflow-auto flex items-center justify-center bg-[#091426] min-h-[320px]">
            <img id="driverDocPreviewImg"
                 src=""
                 alt=""
                 class="hidden max-w-full max-h-[75vh] object-contain rounded-xl border border-[#1e3557]">
            <iframe id="driverDocPreviewPdf"
                    src=""
                    class="hidden w-full h-[75vh] rounded-xl border border-[#1e3557] bg-white"></iframe>
        </div>
    </div>
</div>

<script>
    function openDriverDocPreview(url, title, isPdf) {
        const modal = document.getElementById('driverDocPreviewModal');
        const titleEl = document.getElementById('driverDocPreviewTitle');
        const externalEl = document.getElementById('driverDocPreviewExternal');
        const imgEl = document.getElementById('driverDocPreviewImg');
        const pdfEl = document.getElementById('driverDocPreviewPdf');

        titleEl.textContent = title;
        externalEl.href = url;

        if (isPdf) {
            imgEl.classList.add('hidden');
            imgEl.src = '';
            pdfEl.src = url;
            pdfEl.classList.remove('hidden');
        } else {
            pdfEl.classList.add('hidden');
            pdfEl.src = '';
            imgEl.src = url;
            imgEl.alt = title;
            imgEl.classList.remove('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDriverDocPreview() {
        const modal = document.getElementById('driverDocPreviewModal');
        const imgEl = document.getElementById('driverDocPreviewImg');
        const pdfEl = document.getElementById('driverDocPreviewPdf');

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        imgEl.src = '';
        pdfEl.src = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeDriverDocPreview();
        }
    });
</script>
