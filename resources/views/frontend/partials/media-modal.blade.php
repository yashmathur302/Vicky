<div class="modal fade app-modal media-viewer-modal" id="feedMediaModal" tabindex="-1" aria-label="Post media preview" aria-hidden="true">
    
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-centered">
        <div class="modal-content border-0 overflow-hidden">
            
            <div class="row g-0 h-100">
                
                <div class="col-lg-8 media-viewer-stage">
                            
                    <button  type="button" class="btn-close btn-close-white shadow-none  media-viewer-close-button"
                               data-bs-dismiss="modal" aria-label="Close"></button>

                    <span id="feedMediaCounter" class="badge rounded-pill bg-dark bg-opacity-75 text-white px-3 py-1 media-viewer-counter" hidden></span>

                    <!--Previous Button -->
                    <button type="button" id="feedMediaPrev" class="btn btn-light rounded-circle shadow-sm media-viewer-nav-button media-viewer-prev-button" hidden
                             aria-label="Previous media" title="Previous">
                        <i class="fas fa-chevron-left"></i>
                        
                    </button>
                    
                     <!--next buttom -->
                    <button type="button" id="feedMediaNext"
                            class="btn btn-light rounded-circle shadow-sm media-viewer-nav-button media-viewer-next-button" hidden aria-label="Next media" title="Next">
                        <i class="fas fa-chevron-right"></i>
                        
                    </button>

                    <div id="feedMediaContainer" class="w-100 h-100 d-flex align-items-center justify-content-center p-2"></div>
                    
                </div>

                <div class="col-lg-4 h-100 d-flex flex-column" id="feedMediaSidebar">
                    <div id="feedMediaDetails" class="p-3 overflow-auto h-100 feed-post"></div>
                    
                </div>
                
            </div>
        </div>
        
    </div>
    
</div>
