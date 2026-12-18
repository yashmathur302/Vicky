(function (window) {
    'use strict';

function initVideo() {
        var MIN_VISIBLE = 0.5;

        function isFullscreen(video) {
            return document.fullscreenElement === video || video.webkitDisplayingFullscreen;
        }

        function pauseVideos(keepPlaying) {
            document.querySelectorAll('video').forEach(function (video) {
                if (video !== keepPlaying && !video.paused) { video.pause(); }
            });
        }

        var visibility = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var video = entry.target;
                if (entry.intersectionRatio < MIN_VISIBLE && !video.paused && !isFullscreen(video)) {
                    video.pause();
                }
            });
        }, { threshold: [0, MIN_VISIBLE] });

        // "play" and "pause" do not bubble, so listen in the capture phase.
        document.addEventListener('play', function (e) {
            if (e.target.tagName !== 'VIDEO') { return; }
            pauseVideos(e.target);
            visibility.observe(e.target);
        }, true);

        document.addEventListener('pause', function (e) {
            if (e.target.tagName === 'VIDEO') { visibility.unobserve(e.target); }
        }, true);

        // Opening another modal (create post, likes, edit...) means the user moved on.
        document.addEventListener('show.bs.modal', function (e) {
            document.querySelectorAll('video').forEach(function (video) {
                if (!video.paused && !e.target.contains(video)) { video.pause(); }
            });
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) { pauseVideos(null); }
        });
    }

    // live relative on Post
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['video'] = { init: initVideo };
})(window);
