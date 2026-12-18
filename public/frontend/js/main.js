(function (window) {
    'use strict';

    var modules = window.TeachYou || {};
    var order = [
        'themeSession', 'stories', 'liveTime', 'pdfPreview', 'createPost',
        'feed', 'postActions', 'mediaModal', 'reactions', 'video'
    ];

    order.forEach(function (name) {
        if (modules[name] && typeof modules[name].init === 'function') {
            modules[name].init();
        }
    });
})(window);
