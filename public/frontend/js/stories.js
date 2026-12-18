(function (window) {
    'use strict';

function initStories() {
        var track = document.getElementById('storiesTrack');
        var prev  = document.getElementById('storiesPrev');
        var next  = document.getElementById('storiesNext');
        if (!track || !prev || !next) { return; }

        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function update() {
            var maxScroll = track.scrollWidth - track.clientWidth;
            prev.hidden = track.scrollLeft <= 1;
            next.hidden = track.scrollLeft >= maxScroll - 1;
        }

        function page(direction) {
            track.scrollBy({
                left: direction * track.clientWidth * 0.8,
                behavior: reduceMotion ? 'auto' : 'smooth'
            });
        }

        prev.addEventListener('click', function () { page(-1); });
        next.addEventListener('click', function () { page(1); });
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    }

    /* ======================================================================
       5. CREATE POST (modal, attachments, preview lightbox, discard confirm)
       Browser side checks sirf UX ke liye hain. Asli validation server par.
       ====================================================================== */
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['stories'] = { init: initStories };
})(window);
