
<div class="feed-post-document-preview border rounded mt-2 overflow-hidden position-relative"
        data-pdf-url="{{ $document['url'] }}">
    
    <div class="feed-post-document-preview-header feed-post-document-preview-overlay">
        <span class="text-truncate me-2 fw-semibold">
            <i  class="fas fa-file-pdf text-danger me-2"></i>
            {{ $document['name'] }}
        </span>
        
        <span class="text-nowrap text-white-50 small fw-bold">
            <span class="feed-post-document-page-current">1</span> / <span class="feed-post-document-page-total">...</span>
             
        </span>
    </div>
                                                 
    <div class="feed-post-document-preview-stage bg-light">
        <div class="spinner-border text-secondary feed-post-document-preview-loading position-absolute" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
        <button type="button" class="feed-post-document-preview-prev feed-post-document-preview-overlay btn btn-dark rounded-circle shadow border-0"  aria-label="Previous page"> <i class="fas fa-chevron-left"></i></button>
        <button type="button"  class="feed-post-document-preview-next feed-post-document-preview-overlay btn btn-dark rounded-circle shadow border-0" aria-label="Next page"><i class="fas fa-chevron-right"></i></button>
        <button type="button" class="feed-post-document-preview-expand feed-post-document-preview-overlay btn btn-dark btn-sm rounded shadow border-0"
              title="Expand" aria-label="Open full document" data-bs-toggle="modal"   data-bs-target="#pdfModal-{{ $postId }}">
                  
            <i class="fas fa-expand fs-icon" ></i>
            
        </button>

        <div  class="feed-post-document-preview-canvas-wrap" data-bs-toggle="modal" data-bs-target="#pdfModal-{{ $postId }}">
                <canvas class="feed-post-document-preview-canvas shadow-sm" hidden></canvas>
        </div>
        
        
    </div>
    
</div>



<div class="modal fade feed-post-document-reader" id="pdfModal-{{ $postId }}"   tabindex="-1" aria-label="{{ $document['name'] }}"  aria-hidden="true">
<div class="modal-dialog modal-xl modal-dialog-centered">
<div class="modal-content bg-dark border-0">
<div class="modal-header border-bottom-0 py-2 bg-black">
<h6 class="modal-title text-white text-truncate mb-0"> <i class="fas fa-file-pdf text-danger me-2"></i>{{ $document['name'] }} </h6>
<button  type="button" class="btn-close btn-close-white"  data-bs-dismiss="modal" aria-label="Close"></button>
</div>
    
<div class="modal-body p-0">
    <iframe src="{{ $document['url'] }}"  title="{{ $document['name'] }}" width="100%" height="100%"></iframe>
    
</div>
    
    
</div>
</div>
    
</div>

