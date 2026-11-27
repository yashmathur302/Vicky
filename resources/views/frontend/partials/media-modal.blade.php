<div class="modal fade tc-modal tc-media-modal" id="feedMediaModal" tabindex="-1" aria-label="Post media preview" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-centered">
        <div class="modal-content border-0 overflow-hidden">
            <div class="row g-0 h-100">
                <div class="col-lg-8 tc-media-modal__stage position-relative d-flex align-items-center justify-content-center h-100">
                    <button type="button" class="btn-close btn-close-white position-absolute shadow-none tc-media-modal__close"
                            data-bs-dismiss="modal" aria-label="Close"></button>

                    <span id="feedMediaCounter" class="badge rounded-pill bg-dark bg-opacity-75 text-white px-3 py-1 position-absolute tc-media-modal__counter"></span>

                    <button type="button" id="feedMediaExpandBtn"
                            class="btn btn-link text-white position-absolute shadow-none text-decoration-none tc-media-modal__expand"
                            aria-label="Toggle fullscreen view">
                        <i class="fas fa-expand-alt fs-5"></i>
                    </button>

                    <button type="button" id="feedMediaPrev"
                            class="btn btn-light position-absolute rounded-circle shadow-sm tc-media-modal__nav tc-media-modal__nav--prev"
                            aria-label="Previous media">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" id="feedMediaNext"
                            class="btn btn-light position-absolute rounded-circle shadow-sm tc-media-modal__nav tc-media-modal__nav--next"
                            aria-label="Next media">
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <div id="feedMediaContainer" class="w-100 h-100 d-flex align-items-center justify-content-center p-2"></div>
                </div>

                <div class="col-lg-4 h-100 d-flex flex-column border-start" id="feedMediaSidebar">
                    <div id="feedMediaDetails" class="p-3 overflow-auto h-100 feed-post"></div>
                </div>
            </div>
        </div>
    </div>
</div>