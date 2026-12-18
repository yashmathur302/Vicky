(function (window) {
    'use strict';

function initPDFPreviews() {
        if (typeof pdfjsLib === 'undefined') return;
        
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        var viewers = document.querySelectorAll('.feed-post-document-preview:not([data-rendered="true"])');

        viewers.forEach(function (viewer) {
            viewer.dataset.rendered = "true";
            var url = viewer.dataset.pdfUrl;
            var canvas = viewer.querySelector('.feed-post-document-preview-canvas');
            var loader = viewer.querySelector('.feed-post-document-preview-loading');
            var totalEl = viewer.querySelector('.feed-post-document-page-total');
            var currentEl = viewer.querySelector('.feed-post-document-page-current');
        
            var btnPrev = viewer.querySelector('.feed-post-document-preview-prev');
            var btnNext = viewer.querySelector('.feed-post-document-preview-next');

            var pdfDoc = null;
            var pageNum = 1;
            var pageRendering = false;
            var pageNumPending = null;

            // Render specific page
            function renderPage(num) {
                pageRendering = true;
                
                pdfDoc.getPage(num).then(function(page) {
                    var viewport = page.getViewport({scale: 1.5}); // Scale up for clarity
                    var context = canvas.getContext('2d');
                    canvas.height = viewport.height;
                    canvas.width = viewport.width;

                    var renderContext = { canvasContext: context, viewport: viewport };
                    var renderTask = page.render(renderContext);

                    renderTask.promise.then(function() {
                        pageRendering = false;
                        if (pageNumPending !== null) {
                            renderPage(pageNumPending);
                            pageNumPending = null;
                        }
                    });
                });

                currentEl.textContent = num;
            }

            function queueRenderPage(num) {
                if (pageRendering) {
                    pageNumPending = num;
                } else {
                    renderPage(num);
                }
            }

            // Pagination Button Listeners
            btnPrev.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation(); // Modal open hone se rokna
                if (pageNum <= 1) return;
                pageNum--;
                queueRenderPage(pageNum);
            });

            btnNext.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation(); // Modal open hone se rokna
                if (pageNum >= pdfDoc.numPages) return;
                pageNum++;
                queueRenderPage(pageNum);
            });

            // Load PDF
            var loadingTask = pdfjsLib.getDocument(url);
            loadingTask.promise.then(function(pdf) {
                pdfDoc = pdf;
                totalEl.textContent = pdf.numPages;
                
                // Pura PDF load ho gaya, ab pehla page dikhao aur loader hatao
                loader.style.display = 'none';
                canvas.style.display = 'block';
                
                renderPage(pageNum);
            }).catch(function(err) {
                loader.className = 'text-muted small';
                loader.textContent = 'Preview not available';
            });
        });
    }
    
    /* ======================================================================
       EDIT POST & ANYTIME PRIVACY SWITCHER (Feed + Media Modal Sync)
       ====================================================================== */
    

    window.initPDFPreviews = initPDFPreviews;
    window.TeachYou = window.TeachYou || {};
    window.TeachYou['pdfPreview'] = { init: initPDFPreviews };
})(window);
