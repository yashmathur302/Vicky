/* ==========================================================================
   TeachYou: main.js
   Loaded on BOTH layouts (guest + main). Har module apne elements na milne
   par kuch nahi karta, isliye login page par sirf "Common" chalta hai.

   1. Common      : CSRF, toast, confirm dialog   (login + app, auth.js bhi use karta hai)
   2. Theme       : night-mode toggle             (app)
   3. Session     : auto-logout + heartbeat       (app)
   4. Stories     : slider arrows                 (home)
   5. Create post : modal, files, lightbox        (home)
   6. Feed        : infinite scroll, post actions (home)
   ========================================================================== */
(function () {
    'use strict';

    var body = document.body;

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }
    
    
    var POST_MAX_CHARS = 3000;

    function getUnicodeCharCount(str) {
        if (!str) { return 0; }
        return Array.from(str.replace(/\r\n?/g, '\n')).length;
    }

    function autoResizeTextarea(el, maxHeight) {
            if (!el) { return; }
            var limit = maxHeight || 320;
            var winX = window.scrollX;
            var winY = window.scrollY;
            var boxScrollTop = el.scrollTop;
            var modalBody = el.closest('.modal-body');
            var modalScrollTop = modalBody ? modalBody.scrollTop : 0;
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, limit) + 'px';
            el.style.overflowY = el.scrollHeight > limit ? 'auto' : 'hidden';
            el.scrollTop = boxScrollTop;
            if (modalBody) {
                modalBody.scrollTop = modalScrollTop;
            }
            if (window.scrollY !== winY || window.scrollX !== winX) {
                window.scrollTo(winX, winY);
            }
    }

    //  GLOBAL CHARACTER COUNTER & LIMIT VALIDATOR
    window.initCharCounter = function (field, options) {
        if (!field) { return null; }
        if (field._charCounterApi) {
            field._charCounterApi.update();
            return field._charCounterApi;
        }

        var opts = options || {};
        var max = parseInt(opts.max || field.getAttribute('data-char-limit'), 10) || POST_MAX_CHARS;
        var manageError = opts.manageError !== false;
        var counterEl = opts.counterEl || null;
        var errorEl = opts.errorEl || null;
        var submitBtn = opts.submitBtn || null;

        if (field.hasAttribute('maxlength')) {
            field.removeAttribute('maxlength');
        }

        if (!counterEl) {
            var metaRow = document.createElement('div');
            metaRow.className = 'd-flex align-items-center justify-content-between mt-1 gap-2 post-character-meta';

            if (manageError && !errorEl) {
                errorEl = document.createElement('small');
                errorEl.className = 'text-danger post-character-error';
                errorEl.hidden = true;
                metaRow.appendChild(errorEl);
            }

            counterEl = document.createElement('small');
            counterEl.className = 'post-character-count text-muted ms-auto';
            metaRow.appendChild(counterEl);

            var anchor = field.closest('.position-relative, .input-group') || field;
            anchor.insertAdjacentElement('afterend', metaRow);
        }

        var currentState = { count: 0, max: max, excess: 0, overLimit: false, message: '' };

        function computeState() {
            var count = getUnicodeCharCount(field.value);
            var excess = Math.max(0, count - max);
            var overLimit = count > max;
            var msg = overLimit
                ? 'Maximum ' + max + ' characters allowed. Please remove ' + excess + ' character' + (excess === 1 ? '' : 's') + '.'
                : '';

            currentState = {
                count: count,
                max: max,
                excess: excess,
                overLimit: overLimit,
                message: msg
            };
            return currentState;
        }

        function update() {
            var st = computeState();

            if (counterEl) {
                counterEl.textContent = st.count + ' / ' + st.max;
                counterEl.classList.toggle('text-danger', st.overLimit);
                counterEl.classList.toggle('fw-semibold', st.overLimit);
                counterEl.classList.toggle('text-muted', !st.overLimit);
            }
            field.classList.toggle('is-invalid', st.overLimit);
            if (manageError && errorEl) {
                errorEl.textContent = st.message;
                errorEl.hidden = !st.overLimit;
            }
            if (submitBtn) { submitBtn.disabled = st.overLimit; }
            if (typeof opts.onChange === 'function') { opts.onChange(st, api); }
            return st;
        }

        var api = {
            update: update,
            getState: function () { return currentState; },
            isOverLimit: function () { return currentState.overLimit; },
            getOverLimitMessage: function () { return currentState.message; }
        };

        field.addEventListener('input', update);

        if (manageError && field.form && opts.bindFormSubmit !== false) {
            field.form.addEventListener('submit', function (e) {
                if (update().overLimit) {
                    e.preventDefault();
                    field.focus();
                }
            });
        }

        field._charCounterApi = api;
        update();
        return api;
    };

    function initAutoCharCounters() {
        document.querySelectorAll('[data-char-limit]').forEach(function (el) {
            var form = el.form;
            var btn = form ? form.querySelector('button[type="submit"], input[type="submit"]') : null;
            window.initCharCounter(el, { submitBtn: btn });
        });
    }
    
    

    // Apply "See More" to long text posts
    window.applySeeMoreToPosts = function(container) {
        var elements = container ? container.querySelectorAll('.feed-post-text:not([data-checked])') : document.querySelectorAll('.feed-post-text:not([data-checked])');
        elements.forEach(function(text) {
            text.dataset.checked = '1';
            if (text.scrollHeight > text.clientHeight + 1) {
                var moreBtn = text.parentNode.querySelector('.feed-post-more');
                if (moreBtn) { 
                    moreBtn.hidden = false; 
                }
            }
        });
    };

    /* ======================================================================
       1. COMMON
       ====================================================================== */
    function initCommon() {
        // jQuery AJAX ke har request me CSRF token
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': csrfToken() } });

        var Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true,
            didOpen: function (toast) {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        });

        window.Toast = Toast;

        window.showToastMessage = function (type, message) {
            Toast.fire({ icon: type, title: message });
        };

        window.confirmGlobalDecision = function (options, onConfirm, onDeny, onCancel) {
            Swal.fire({
                title: options.title || 'Are you sure?',
                text: options.text || '',
                icon: options.icon || 'question',
                showDenyButton: options.showDeny !== false,
                showCancelButton: options.showCancel !== false,
                confirmButtonText: options.confirmText || 'Yes',
                denyButtonText: options.denyText || 'No',
                cancelButtonText: options.cancelText || 'Cancel',
                confirmButtonColor: options.confirmColor || '#d33',
                denyButtonColor: options.denyColor || '#3085d6',
                cancelButtonColor: options.cancelColor || '#6c757d',
                reverseButtons: true,
                allowOutsideClick: false
            }).then(function (result) {
                if (result.isConfirmed && typeof onConfirm === 'function') { onConfirm(); }
                else if (result.isDenied && typeof onDeny === 'function') { onDeny(); }
                else if (result.isDismissed && typeof onCancel === 'function') { onCancel(); }
            });
        };

        // Auto-logout ke baad login page par message
        try {
            if (sessionStorage.getItem('frontend_logout_reason') === 'inactivity') {
                sessionStorage.removeItem('frontend_logout_reason');
                window.showToastMessage('error', 'You have been securely logged out due to inactivity.');
            }
        } catch (e) { /* storage blocked */ }
    }

    /* ======================================================================
       2. THEME (night mode toggle)
       Page load par theme set karna <head> ke inline script ka kaam hai
       (flash se bachne ke liye). Yahan sirf toggle button hai.
       ====================================================================== */
    function initTheme() {
        var toggle = document.getElementById('themeToggle');
        if (!toggle) { return; }

        var root = document.documentElement;
        var STORAGE_KEY = 'edu_theme'; // main.blade.php ke inline script me bhi yahi key hai

        function current() {
            return root.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
        }

        function sync() {
            toggle.setAttribute('aria-checked', current() === 'dark' ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () {
            var next = current() === 'dark' ? 'light' : 'dark';

            // Transitions band karke theme badlo, phir style apply hone ke baad chalu
            root.classList.add('theme-switching');
            root.setAttribute('data-bs-theme', next);
            void root.offsetWidth; // browser ko naya style turant apply karne ko majboor karta hai
            root.classList.remove('theme-switching');

            try { localStorage.setItem(STORAGE_KEY, next); } catch (e) { /* storage blocked */ }
            sync();
        });

        sync();
    }

    /* ======================================================================
       3. SESSION (auto-logout + heartbeat)
       Config <body> ke data-* attributes se aati hai (main.blade.php).
       ====================================================================== */
    function initSession() {
        var keepActiveUrl = body.dataset.keepActiveUrl;
        if (!keepActiveUrl) { return; } // login page: skip

        var logoutUrl    = body.dataset.logoutUrl;
        var loginUrl     = body.dataset.loginUrl;
        var isRemembered = body.dataset.remembered === '1';
        var maxIdleMs    = (parseInt(body.dataset.idleSeconds, 10) || 300) * 1000;

        var lastActivity    = Date.now();
        var activeSinceBeat = false;
        var loggingOut      = false;

        function markActive() {
            lastActivity = Date.now();
            activeSinceBeat = true;
        }

        ['mousemove', 'keydown', 'scroll', 'click', 'touchstart'].forEach(function (evt) {
            document.addEventListener(evt, markActive, { passive: true, capture: true });
        });

        function logout(reason) {
            if (loggingOut) { return; }
            loggingOut = true;

            try { sessionStorage.setItem('frontend_logout_reason', reason); } catch (e) {}

            var form = document.createElement('form');
            form.method = 'POST';
            form.action = logoutUrl;

            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = csrfToken();

            form.appendChild(token);
            document.body.appendChild(form);
            form.submit();
        }

        // Auto logout: sirf jab "Remember me" OFF ho. Timestamp based, to
        // background tab / sleep me bhi sahi chalta hai.
        if (!isRemembered) {
            setInterval(function () {
                if (Date.now() - lastActivity >= maxIdleMs) { logout('inactivity'); }
            }, 1000);
        }

        // Heartbeat: sirf tab jab user pichle beat ke baad active raha
        setInterval(function () {
            if (!activeSinceBeat || loggingOut) { return; }
            activeSinceBeat = false;

            fetch(keepActiveUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                if (response.status === 401 || response.status === 419) {
                    window.location.href = loginUrl;
                }
            }).catch(function () { /* network error: agle beat me retry */ });
        }, 20000);
    }

    /* ======================================================================
       4. STORIES (slider arrows)
       ====================================================================== */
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
    function initCreatePost() {
        var form    = document.getElementById('createPostForm');
        var modalEl = document.getElementById('createPostModal');
        if (!form || !modalEl) { return; }

        var MAX_FILES    = 6;
        var MAX_MB       = { image: 5, video: 50, doc: 10 };
        var DOC_EXT      = ['pdf'];
        var ACCEPT_MEDIA = 'image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm';
        var ACCEPT_DOCS  = '.pdf';

       var content      = document.getElementById('postContentInput');
        var fileInput    = document.getElementById('postMediaInput');
        var thumbs       = document.getElementById('post-media-previews');
        var errorBox     = document.getElementById('postFormError');
        var submitBtn    = document.getElementById('postSubmitBtn');
        var pickMediaBtn = document.getElementById('pickMediaBtn');
        var pickDocBtn   = document.getElementById('pickDocBtn');
        var feelingBtn   = document.getElementById('toggleFeelingBtn');
        var feelingBar   = document.getElementById('feelingOptionsList');
        var feelingInput = document.getElementById('postFeelingInput');
        var feelingTag   = document.getElementById('selectedFeelingBadge');
        var feelingText  = document.getElementById('selectedFeelingText');
        var feelingClear = document.getElementById('clearFeelingBtn');
        var locationBtn  = document.getElementById('toggleLocationBtn');
        var locationRow  = document.getElementById('postLocationWrapper');
        var locationIn   = document.getElementById('postLocationInput');

        var lightbox = document.getElementById('attachmentLightbox');
        var lbStage  = document.getElementById('lightboxStage');
        var lbTitle  = document.getElementById('lightboxTitle');
        var lbCount  = document.getElementById('lightboxCount');
        var lbPrev   = document.getElementById('lightboxPrevBtn');
        var lbNext   = document.getElementById('lightboxNextBtn');
        var lbClose  = document.getElementById('lightboxCloseBtn');

        var items      = [];
        var discarding = false;
        var lbIndex    = -1;
        var lbBlobUrl  = null;
        var lbOpener   = null;

        // ----- helpers -----
        function extOf(name) {
            var dot = name.lastIndexOf('.');
            return dot > -1 ? name.slice(dot + 1).toLowerCase() : '';
        }

        function kindOf(file) {
            if (/^image\/(jpeg|png|webp|gif)$/.test(file.type)) { return 'image'; }
            if (/^video\/(mp4|webm)$/.test(file.type)) { return 'video'; }
            return DOC_EXT.indexOf(extOf(file.name)) !== -1 ? 'doc' : null;
        }

        function formatSize(bytes) {
            return bytes >= 1048576
                ? (bytes / 1048576).toFixed(1) + ' MB'
                : Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        var externalErrors = [];
        var postCharCtrl = null;

        function renderPostErrors(charState) {
            var st = charState || (postCharCtrl ? postCharCtrl.getState() : { overLimit: false, message: '' });
            var combined = [];
            if (st.overLimit && st.message) {
                combined.push(st.message);
            }
            if (externalErrors.length) {
                combined = combined.concat(externalErrors);
            }
            errorBox.textContent = combined.join(' ');
            errorBox.hidden = combined.length === 0;
        }

        function showError(messages) {
            externalErrors = messages || [];
            renderPostErrors();
        }

        function isDirty() {
            return !!(content.value.trim() || items.length || feelingInput.value || locationIn.value.trim());
        }

        function refresh(charState) {
            var st = charState || (postCharCtrl ? postCharCtrl.getState() : { overLimit: false, message: '' });
            submitBtn.disabled = st.overLimit || !(content.value.trim() || items.length);
            renderPostErrors(st);

            // Smart Lock: Prevent mixing media categories in UI
            var activeKind = items.length ? items[0].kind : null;
            var isFull = (activeKind === 'image' && items.length >= 6) ||
                         (activeKind === 'video' && items.length >= 1) ||
                         (activeKind === 'doc'   && items.length >= 1);

            pickMediaBtn.disabled = isFull || activeKind === 'doc';
            pickDocBtn.disabled   = isFull || activeKind === 'image' || activeKind === 'video';
            pickMediaBtn.style.opacity = pickMediaBtn.disabled ? '0.4' : '1';
            pickDocBtn.style.opacity   = pickDocBtn.disabled ? '0.4' : '1';
        }

        // ----- files -----
        function buildTile(it, index) {
            var box = document.createElement('div');
            box.className = 'create-post-upload-item';

            if (it.kind === 'doc') {
                box.classList.add('create-post-upload-document');
                var icon = document.createElement('i');
                icon.className = 'fas fa-file-lines';
                var name = document.createElement('span');
                name.textContent = it.file.name; // textContent: file name kabhi HTML nahi banta
                box.appendChild(icon);
                box.appendChild(name);
            } else {
                var media;
                if (it.kind === 'video') {
                    media = document.createElement('video');
                    media.muted = true;
                    media.preload = 'metadata';
                } else {
                    media = document.createElement('img');
                    media.alt = '';
                }
                media.src = it.url;
                box.appendChild(media);
            }

            var open = document.createElement('button');
            open.type = 'button';
            open.className = 'create-post-upload-open';
            open.setAttribute('aria-label', 'Preview ' + it.file.name);
            open.addEventListener('click', function () { openLightbox(index, open); });
            box.appendChild(open);

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove file');
            remove.innerHTML = '<i class="fas fa-xmark"></i>'; // static markup only
            remove.addEventListener('click', function () { removeItem(index); });
            box.appendChild(remove);

            return box;
        }

        function renderThumbs() {
            thumbs.textContent = '';
            items.forEach(function (it, index) { thumbs.appendChild(buildTile(it, index)); });
        }

        function removeItem(index) {
            if (items[index].url) { URL.revokeObjectURL(items[index].url); }
            items.splice(index, 1);
            renderThumbs();
            showError([]);
            refresh();
        }
        
        function addFiles(list) {
            var errors = [];
            var activeKind = items.length ? items[0].kind : null;

            list.forEach(function (file) {
                var kind = kindOf(file);
                if (!kind) {
                    errors.push('"' + file.name + '" is not a supported file type.');
                    return;
                }

                // Lock category to the first valid file selected
                if (!activeKind) {
                    activeKind = kind;
                } else if (kind !== activeKind) {
                    errors.push('You cannot mix photos, videos, and PDF documents in the same post.');
                    return;
                }

                // Enforce strict per-category count limits
                if (activeKind === 'image' && items.length >= 6) {
                    errors.push('You can upload a maximum of 6 images per post.');
                    return;
                }
                if (activeKind === 'video' && items.length >= 1) {
                    errors.push('Only 1 video is allowed per post.');
                    return;
                }
                if (activeKind === 'doc' && items.length >= 1) {
                    errors.push('Only 1 PDF document is allowed per post.');
                    return;
                }

                if (file.size > MAX_MB[kind] * 1024 * 1024) {
                    errors.push('"' + file.name + '" is too large (max ' + MAX_MB[kind] + ' MB).');
                    return;
                }

                items.push({
                    file: file,
                    kind: kind,
                    ext: extOf(file.name),
                    url: kind === 'doc' ? null : URL.createObjectURL(file)
                });
            });

            renderThumbs();
            showError(errors.filter(function (e, i, all) { return all.indexOf(e) === i; }));
            refresh();
        }

        function openPicker(accept) {
            var activeKind = items.length ? items[0].kind : null;
            if (accept === ACCEPT_DOCS) {
                fileInput.accept = ACCEPT_DOCS;
                fileInput.multiple = false; // Strictly 1 PDF allowed
            } else {
                // If an image is already added, only allow selecting more images (not videos)
                fileInput.accept = activeKind === 'image' ? 'image/jpeg,image/png,image/webp,image/gif' : ACCEPT_MEDIA;
                fileInput.multiple = true;
            }
            fileInput.value = '';
            fileInput.click();
        }

        pickMediaBtn.addEventListener('click', function () { openPicker(ACCEPT_MEDIA); });
        pickDocBtn.addEventListener('click', function () { openPicker(ACCEPT_DOCS); });
        fileInput.addEventListener('change', function () {
            addFiles(Array.prototype.slice.call(fileInput.files));
        });

        // ----- lightbox (attachment preview) -----
        function clearStage() {
            if (lbBlobUrl) { URL.revokeObjectURL(lbBlobUrl); lbBlobUrl = null; }
            lbStage.textContent = ''; // video/iframe hat jate hain, playback ruk jata hai
        }

        function buildFilePanel(it) {
            var panel = document.createElement('div');
            panel.className = 'create-post-preview-file-card';

            var icon = document.createElement('i');
            icon.className = 'fas fa-file-lines';
            var name = document.createElement('strong');
            name.textContent = it.file.name;
            var size = document.createElement('small');
            size.textContent = it.ext.toUpperCase() + ' \u00b7 ' + formatSize(it.file.size)
                + ' \u00b7 Preview is not available for this file type.';

            lbBlobUrl = URL.createObjectURL(it.file);
            var link = document.createElement('a');
            link.className = 'app-primary-button text-decoration-none';
            link.href = lbBlobUrl;
            link.download = it.file.name;
            link.textContent = 'Download to view';

            panel.appendChild(icon);
            panel.appendChild(name);
            panel.appendChild(size);
            panel.appendChild(link);
            return panel;
        }

        function showInLightbox(index) {
            clearStage();
            lbIndex = index;
            var it = items[index];

            lbTitle.textContent = it.file.name;
            lbCount.textContent = items.length > 1 ? (index + 1) + ' / ' + items.length : '';
            lbPrev.hidden = index === 0;
            lbNext.hidden = index === items.length - 1;

            var node;
            if (it.kind === 'image') {
                node = document.createElement('img');
                node.alt = '';
                node.src = it.url;
            } else if (it.kind === 'video') {
                node = document.createElement('video');
                node.controls = true;
                node.src = it.url;
            } else if (it.ext === 'pdf' || it.ext === 'txt') {
                var type = it.ext === 'pdf' ? 'application/pdf' : 'text/plain;charset=utf-8';
                lbBlobUrl = URL.createObjectURL(new Blob([it.file], { type: type }));
                node = document.createElement('iframe');
                node.title = it.file.name;
                node.src = lbBlobUrl;
            } else {
                node = buildFilePanel(it);
            }
            lbStage.appendChild(node);
        }

        function onLightboxKey(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation(); // post modal tak Esc na pahunche
                closeLightbox();
            } else if (e.key === 'ArrowLeft' && lbIndex > 0) {
                showInLightbox(lbIndex - 1);
            } else if (e.key === 'ArrowRight' && lbIndex < items.length - 1) {
                showInLightbox(lbIndex + 1);
            }
        }

        function openLightbox(index, opener) {
            lbOpener = opener || null;
            showInLightbox(index);
            lightbox.hidden = false;
            document.addEventListener('keydown', onLightboxKey, true); // capture: modal se pehle
            lbClose.focus();
        }

        function closeLightbox() {
            if (lightbox.hidden) { return; }
            lightbox.hidden = true;
            document.removeEventListener('keydown', onLightboxKey, true);
            clearStage();
            lbIndex = -1;
            if (lbOpener && document.contains(lbOpener)) { lbOpener.focus(); }
            lbOpener = null;
        }

        lbClose.addEventListener('click', closeLightbox);
        lbPrev.addEventListener('click', function () { if (lbIndex > 0) { showInLightbox(lbIndex - 1); } });
        lbNext.addEventListener('click', function () {
            if (lbIndex < items.length - 1) { showInLightbox(lbIndex + 1); }
        });
        lbStage.addEventListener('click', function (e) {
            if (e.target === lbStage) { closeLightbox(); } // khali andhere par click
        });

        // ----- feeling -----
        function setFeeling(value, label) {
            feelingInput.value = value;
            feelingText.textContent = label ? 'Feeling ' + label : '';
            feelingTag.hidden = !value;
            feelingBar.hidden = true;
        }

        feelingBtn.addEventListener('click', function () { feelingBar.hidden = !feelingBar.hidden; });

        feelingBar.addEventListener('click', function (e) {
            var chip = e.target.closest('[data-feeling]');
            if (chip) { setFeeling(chip.dataset.feeling, chip.dataset.label); }
        });

        feelingClear.addEventListener('click', function () { setFeeling('', ''); });

        // ----- check-in -----
        locationBtn.addEventListener('click', function () {
            locationRow.hidden = !locationRow.hidden;
            if (!locationRow.hidden) { locationIn.focus(); }
        });
        
        
        // ----- character counter + textarea auto-grow -----
        postCharCtrl = window.initCharCounter(content, {
                max: POST_MAX_CHARS,
                counterEl: document.getElementById('postCharCount'),
                manageError: false,
                bindFormSubmit: false,
                onChange: function (st) {
                    autoResizeTextarea(content, 220);
                    refresh(st);
                }
        });

        // ----- discard confirm (modal band karne se pehle) -----
        modalEl.addEventListener('hide.bs.modal', function (e) {
            if (discarding || !isDirty()) { return; } // khali ho ya confirm ho chuka ho: band hone do

            e.preventDefault(); // abhi band mat karo
            if (Swal.isVisible()) { return; }

            Swal.fire({
                title: 'Discard post?',
                text: 'If you leave now, your post will not be saved.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Discard',
                cancelButtonText: 'Keep editing',
                confirmButtonColor: '#d33',
                reverseButtons: true,
                allowOutsideClick: false
            }).then(function (result) {
                if (result.isConfirmed) {
                    discarding = true;
                    bootstrap.Modal.getInstance(modalEl).hide();
                }
            });
        });

        // ----- reset (modal poori tarah band hone ke baad) -----
        function resetForm() {
            closeLightbox();
            items.forEach(function (it) { if (it.url) { URL.revokeObjectURL(it.url); } });
            items = [];
            form.reset();
            thumbs.textContent = '';
            setFeeling('', '');
            locationRow.hidden = true;
            content.style.height = '';
            discarding = false;
            showError([]);
            if (postCharCtrl) { postCharCtrl.update(); }
            refresh();
        }

        modalEl.addEventListener('hidden.bs.modal', resetForm);

        // ----- AJAX Submit for Create Post -----
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            if (postCharCtrl && postCharCtrl.isOverLimit()) {
                renderPostErrors();
                content.focus();
                return;
            }

            if (!isDirty()) {
                showError(['Please add some text or photos to your post.']);
                return;
            }

            showError([]);

            var formData = new FormData(form);
            formData.set('content', content.value.replace(/\r\n?/g, '\n'));
            formData.delete('media[]');
            items.forEach(function (it) {
                formData.append('media[]', it.file);
            });

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...';

            var submitUrl = form.getAttribute('action');
            // var submitUrl = form.dataset.actionUrl;

            fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => {
                if (response.status === 419 || response.status === 401) {
                    window.location.reload();
                    throw new Error('auth');
                }
                return response.json().then(data => ({ status: response.status, body: data }));
            })
            .then(res => {
                if (res.status === 200) {
                    submitBtn.innerHTML = 'Post';
                    submitBtn.disabled = false;

                    // Success! Modal close karo
                    discarding = true; // prevent discard confirmation
                    bootstrap.Modal.getInstance(modalEl).hide();
                    

                    // Naya HTML feed me sabse upar prepend karo
                    var feedList = document.getElementById('feedList');
                    if (feedList && res.body.html) {
                        feedList.insertAdjacentHTML('afterbegin', res.body.html);
                        
                        if (typeof initPDFPreviews === 'function') {
                            initPDFPreviews();
                        }
                        
                        //apply see more on post
                        if (typeof window.applySeeMoreToPosts === 'function') {
                            window.applySeeMoreToPosts(feedList);
                        }

                        // applying  live time on post 
                        if (typeof window.refreshLiveTimes === 'function') {
                            window.refreshLiveTimes(feedList);
                        }
                    }
                    
                    window.showToastMessage('success', res.body.message);
                } else {
                    showError([res.body.message || 'Failed to create post.']);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Post';
                }
            })
            .catch(err => {
                if (err.message !== 'auth') {
                    showError(['An error occurred. Please check your connection.']);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Post';
                }
            });
        });

        // CREATE POST EMOJI-MART LOGIC (SMART GLOBAL POPUP)
        var createEmojiBtn = document.querySelector('.create-post-emoji-button');
        
        if (createEmojiBtn && content) {
            var createEmojiPicker = document.getElementById('global-create-emoji-picker');
            if (!createEmojiPicker) {
                createEmojiPicker = document.createElement('div');
                createEmojiPicker.id = 'global-create-emoji-picker';
                createEmojiPicker.className = 'shadow-lg bg-white';
                createEmojiPicker.style.position = 'fixed'; 
                createEmojiPicker.style.zIndex = '999999';
                createEmojiPicker.style.display = 'none';
                createEmojiPicker.style.borderRadius = '10px';
                createEmojiPicker.style.overflow = 'hidden'; // Important for internal scroll
                document.body.appendChild(createEmojiPicker);
            }

            var isCreatePickerLoaded = false;
            
            // Function to smartly position the picker based on available screen space
            function updatePickerPosition() {
                if (!createEmojiBtn || createEmojiPicker.style.display === 'none') return;
                
                var rect = createEmojiBtn.getBoundingClientRect();
                var spaceBelow = window.innerHeight - rect.bottom;
                var spaceAbove = rect.top;
                
                // Set fixed width and default max-height
                var pickerWidth = 350;
                var desiredHeight = 420;
                
                createEmojiPicker.style.right = (window.innerWidth - rect.right) + 'px';

                if (spaceBelow >= desiredHeight || spaceBelow > spaceAbove) {
                    // Open Downwards
                    var maxH = Math.min(desiredHeight, spaceBelow - 15); // 15px safe margin
                    createEmojiPicker.style.top = (rect.bottom + 5) + 'px';
                    createEmojiPicker.style.bottom = 'auto';
                    createEmojiPicker.style.maxHeight = maxH + 'px';
                    
                    // Tell Emoji-Mart to adjust its internal scroll height
                    var pickerShadow = createEmojiPicker.querySelector('em-emoji-picker');
                    if(pickerShadow) pickerShadow.style.height = maxH + 'px';

                } else {
                    // Open Upwards (Drop-up) if there is more space above
                    var maxH = Math.min(desiredHeight, spaceAbove - 15);
                    createEmojiPicker.style.bottom = (window.innerHeight - rect.top + 5) + 'px';
                    createEmojiPicker.style.top = 'auto';
                    createEmojiPicker.style.maxHeight = maxH + 'px';
                    
                    // Tell Emoji-Mart to adjust its internal scroll height
                    var pickerShadow = createEmojiPicker.querySelector('em-emoji-picker');
                    if(pickerShadow) pickerShadow.style.height = maxH + 'px';
                }
            }

            createEmojiBtn.addEventListener('click', function(ev) {
                ev.preventDefault();
                ev.stopPropagation();
                
                if (!isCreatePickerLoaded) {
                    if (typeof EmojiMart !== 'undefined') {
                        var pickerOptions = {
                            set: 'google', 
                            theme: 'auto',
                            navPosition: 'bottom',
                            previewPosition: 'none',
                            maxFrequentRows: 1,
                            onEmojiSelect: function(emoji) {
                                var char = emoji.native || '';
                                if (!char) return;
                                var start = typeof content.selectionStart === 'number' ? content.selectionStart : content.value.length;
                                var end = typeof content.selectionEnd === 'number' ? content.selectionEnd : start;
                                var val = content.value;
                            
                                content.value = val.substring(0, start) + char + val.substring(end);
                                content.selectionStart = content.selectionEnd = start + char.length;
                                content.focus();
                                content.dispatchEvent(new Event('input'));
                            }
                        };
                        var picker = new EmojiMart.Picker(pickerOptions);
                        
                        // Force picker to 100% height of our smart container
                        picker.style.height = "100%"; 
                        
                        createEmojiPicker.appendChild(picker);
                        isCreatePickerLoaded = true;
                    } else {
                        window.showToastMessage('error', 'Emoji library is connecting...');
                        return;
                    }
                }

                // Toggle visibility and calculate position
                if (createEmojiPicker.style.display === 'none') {
                    createEmojiPicker.style.display = 'block';
                    updatePickerPosition();
                } else {
                    createEmojiPicker.style.display = 'none';
                }
            });

            // Close logic
            document.addEventListener('click', function(e) {
                if (createEmojiPicker && createEmojiPicker.style.display === 'block') {
                    if (!createEmojiPicker.contains(e.target) && !createEmojiBtn.contains(e.target)) {
                        createEmojiPicker.style.display = 'none';
                    }
                }
            });
            
            // Re-calculate position smoothly on window scroll or resize
            window.addEventListener('resize', updatePickerPosition);
            document.addEventListener('scroll', updatePickerPosition, true);
        }

        refresh();
    }

    /* ======================================================================
       6. FEED (infinite scroll + post actions + follow buttons)
       ====================================================================== */
    function initFeed() {
        // Follow buttons (sidebar). TEMP: functionality phase me server request judegi.
        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-follow]')) {
                window.showToastMessage('info', 'Follow will be enabled in the next phase.');
            }
        });

        var list = document.getElementById('feedList');
        if (!list) { return; }

        var feedUrl   = list.dataset.url;
        var loginUrl  = list.dataset.loginUrl;
        var skeletons = document.getElementById('feedSkeletons');
        var message   = document.getElementById('feedMsg');
        var sentinel  = document.getElementById('feedSentinel');
        var template  = document.getElementById('feedSkeleton');

        var cursor  = 0;
        var loading = false;
        var done    = false;
        var observer;
        var activeComposer = null;
        var commentReactionOpenTimer = null;
        var commentReactionCloseTimer = null;
        var commentReactionLongPressTimer = null;
        var commentReactionLongPressToggle = null;
        var commentReactionTouchStart = null;
        var commentsBatchSize = 5;
        var repliesBatchSize = 5;

        function setMessage(text, withRetry) {
            message.textContent = '';
            var p = document.createElement('p');
            p.textContent = text;
            message.appendChild(p);

            if (withRetry) {
                var retry = document.createElement('button');
                retry.type = 'button';
                retry.className = 'app-primary-button';
                retry.textContent = 'Try again';
                retry.addEventListener('click', load);
                message.appendChild(retry);
            }
            message.hidden = false;
        }

        function clearMessage() {
            message.hidden = true;
            message.textContent = '';
        }

        function showSkeletons(count) {
            for (var i = 0; i < count; i++) {
                skeletons.appendChild(template.content.cloneNode(true));
            }
        }

        // for Long text "See more" button
        // function enhance() {
        //     list.querySelectorAll('.feed-post-text:not([data-checked])').forEach(function (text) {
        //         text.dataset.checked = '1';
        //         if (text.scrollHeight > text.clientHeight + 1) {
        //             var more = text.parentNode.querySelector('.feed-post-more');
        //             if (more) { more.hidden = false; }
        //         }
        //     });
        // }

        function load() {
            if (loading || done) { return; }
            loading = true;
            clearMessage();
            showSkeletons(list.children.length ? 1 : 2);

            fetch(feedUrl + '?cursor=' + encodeURIComponent(cursor), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                if (response.status === 401 || response.status === 419) {
                    window.location.href = loginUrl; // session khatam
                    throw new Error('auth');
                }
                if (!response.ok) { throw new Error('http'); }
                return response.json();
            }).then(function (data) {
                skeletons.textContent = '';
                if (data.html) { list.insertAdjacentHTML('beforeend', data.html); }
                window.applySeeMoreToPosts(list);
                // enhance();
                initPDFPreviews();

                if (typeof window.refreshLiveTimes === 'function') {
                    window.refreshLiveTimes(list);
                }

                if (data.next_cursor === null) {
                    done = true;
                    observer.disconnect();
                    setMessage(list.children.length
                        ? 'You\u2019re all caught up.'
                        : 'No posts yet. Follow people to see their updates here.', false);
                } else {
                    cursor = data.next_cursor;
                    observer.unobserve(sentinel); // sentinel abhi screen par ho to dobara check
                    observer.observe(sentinel);
                }
            }).catch(function (err) {
                skeletons.textContent = '';
                if (err.message !== 'auth') {
                    setMessage('Could not load posts. Please check your connection.', true);
                }
            }).finally(function () {
                loading = false;
            });
        }

        observer = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting) { load(); }
        }, { rootMargin: '400px 0px' });
        observer.observe(sentinel);

        function commentRequest(url, method, data) {
            var options = {
                method: method,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };

            if (data) { options.body = JSON.stringify(data); }

            return fetch(url, options).then(function (response) {
                if (response.status === 401 || response.status === 419) {
                    window.location.href = loginUrl;
                    throw new Error('auth');
                }

                return response.json().then(function (result) {
                    if (!response.ok) {
                        throw new Error(result.message || 'Could not complete the request.');
                    }
                    return result;
                });
            });
        }

        function setCommentCount(post, count) {
            var countLabel = post.querySelector('.js-comment-count');
            if (countLabel) { countLabel.textContent = count; }
        }

        var commentMaxLength = 500;

        function updateCommentComposer(input) {
            var form = input.closest('[data-comment-form], [data-comment-edit-form]');
            if (!form) { return; }

            var length = Array.from(input.value).length;
            var submitButton = form.querySelector('button[type="submit"]');
            var error = commentFormError(form);

            if (submitButton) {
                submitButton.disabled = !input.value.trim() || length > commentMaxLength;
            }

            if (error) {
                if (length > commentMaxLength) {
                    var charactersToRemove = length - commentMaxLength;
                    var characterLabel = charactersToRemove === 1 ? 'character' : 'characters';
                    error.textContent = 'This comment exceeds the 500-character limit. Remove ' +
                        charactersToRemove + ' ' + characterLabel + '.';
                    error.hidden = false;
                    error.dataset.commentLengthError = 'true';
                } else if (
                    error.dataset.commentLengthError === 'true' ||
                    error.textContent === 'Please write a comment.'
                ) {
                    error.hidden = true;
                    delete error.dataset.commentLengthError;
                }
            }
        }

        function commentFormError(form) {
            var error = form.querySelector('[data-comment-error], [data-comment-edit-error]');
            if (error) { return error; }

            var sibling = form.nextElementSibling;
            return sibling && sibling.matches('[data-comment-error]') ? sibling : null;
        }

        function mainComposer(post) {
            return post.querySelector('.feed-post-comments > [data-comment-form]');
        }

        function closeComposer(form) {
            if (!form && activeComposer) { form = activeComposer.form; }
            if (activeComposer && activeComposer.form === form) { activeComposer = null; }
            if (form) {
                form.hidden = true;
                var input = form.querySelector('input[name="content"]');
                if (input) {
                    input.value = '';
                    updateCommentComposer(input);
                }
            }
        }

        function closeCommentEditor(form) {
            if (!form) { return; }
            var comment = form.closest('.feed-post-comment');
            if (!comment) { return; }

            var text = comment.querySelector('.feed-post-comment-bubble p');
            var time = comment.querySelector('.feed-post-comment-time');
            var actions = comment.querySelector('.feed-post-comment-actions');
            if (text) { text.hidden = false; }
            if (time) { time.hidden = false; }
            if (actions) { actions.hidden = false; }
            form.remove();
        }

        function openComposer(post, form) {
            if (activeComposer && activeComposer.form !== form) {
                closeComposer(activeComposer.form);
            }

            form.hidden = false;
            activeComposer = { post: post, form: form };
            var input = form.querySelector('input[name="content"]');
            if (input) { input.focus(); }
        }

        function addCommentButton(parent, text, attribute, value) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = text;
            button.setAttribute(attribute, value);
            parent.appendChild(button);
            return button;
        }

        function flattenReplies(replies) {
            var flatReplies = [];

            function addReplies(items) {
                items.forEach(function (reply) {
                    flatReplies.push({
                        id: reply.id,
                        parent_id: reply.parent_id,
                        content: reply.content,
                        author: reply.author,
                        avatar: reply.avatar,
                        time: reply.time,
                        is_owner: reply.is_owner,
                        reaction_counts: reply.reaction_counts,
                        user_reaction: reply.user_reaction,
                        replies: []
                    });
                    addReplies(reply.replies || []);
                });
            }

            addReplies(replies || []);
            return flatReplies;
        }

        function renderComment(post, comment, depth, flatReply) {
            depth = depth || 0;
            var commentReplies = flatReply
                ? []
                : (depth === 0 ? flattenReplies(comment.replies || []) : (comment.replies || []));
            var node = document.createElement('div');
            node.className = 'feed-post-comment';
            node.dataset.commentId = comment.id;

            var row = document.createElement('div');
            row.className = 'feed-post-comment-row';

            var avatar = document.createElement('img');
            avatar.src = comment.avatar;
            avatar.alt = '';
            avatar.className = 'user-avatar avatar-xs';
            avatar.loading = 'lazy';
            row.appendChild(avatar);

            var content = document.createElement('div');
            content.className = 'feed-post-comment-content';
            var bubble = document.createElement('div');
            bubble.className = 'feed-post-comment-bubble';

            var author = document.createElement('strong');
            author.textContent = comment.author;
            var text = document.createElement('p');
            text.textContent = comment.content;
            bubble.appendChild(author);
            bubble.appendChild(text);
            content.appendChild(bubble);

            var time = document.createElement('small');
            time.className = 'feed-post-comment-time';
            time.textContent = comment.time;
            content.appendChild(time);

            var actions = document.createElement('div');
            actions.className = 'feed-post-comment-actions';
            var reactionIcons = {
                like: 'Like', love: 'Love', haha: 'Haha',
                wow: 'Wow', sad: 'Sad', angry: 'Angry'
            };

            var reactionWrap = document.createElement('span');
            reactionWrap.className = 'feed-post-comment-reaction-wrap';
            var reactToggle = document.createElement('button');
            reactToggle.type = 'button';
            reactToggle.className = 'feed-post-comment-react-toggle';
            reactToggle.dataset.commentReactToggle = comment.id;
            reactToggle.dataset.userReaction = comment.user_reaction || '';
            reactToggle.setAttribute('aria-label', 'React to comment');
            reactToggle.setAttribute('aria-expanded', 'false');

            var reactionTotal = 0;
            Object.keys(comment.reaction_counts || {}).forEach(function (type) {
                reactionTotal += Number(comment.reaction_counts[type]) || 0;
            });

            var topTypes = Object.keys(comment.reaction_counts || {})
                .filter(function (type) {
                    return (Number(comment.reaction_counts[type]) || 0) > 0 && reactionIcons[type];
                })
                .sort(function (a, b) {
                    return (Number(comment.reaction_counts[b]) || 0) - (Number(comment.reaction_counts[a]) || 0);
                })
                .slice(0, 3);
            var hasUserReaction = comment.user_reaction && reactionIcons[comment.user_reaction];

            if (hasUserReaction) {
                reactToggle.classList.add('is-reacted');
                reactToggle.setAttribute('aria-label', 'Change your reaction');
                if (topTypes.indexOf(comment.user_reaction) === -1) {
                    reactToggle.innerHTML = '<span class="feed-reaction-icon feed-reaction-icon-' + comment.user_reaction + ' feed-reaction-icon-comment"></span>';
                } else {
                    var activeHeartIcon = document.createElement('i');
                    activeHeartIcon.className = 'far fa-heart';
                    reactToggle.appendChild(activeHeartIcon);
                    reactToggle.title = 'Your reaction: ' + reactionIcons[comment.user_reaction];
                }
            } else {
                var heartIcon = document.createElement('i');
                heartIcon.className = 'far fa-heart';
                reactToggle.appendChild(heartIcon);
            }

            reactionWrap.appendChild(reactToggle);

            if (reactionTotal) {
                var reactionDataUrl = post.dataset.commentReactionsUrl ||
                    (post.dataset.commentActionUrl ? post.dataset.commentActionUrl + '/reactions' : '');
                var reactionCount = document.createElement('button');
                reactionCount.type = 'button';
                reactionCount.className = 'feed-post-comment-reaction-count';
                reactionCount.dataset.commentReactionCount = '';
                reactionCount.dataset.commentReactionsUrl = reactionDataUrl
                    ? reactionDataUrl.replace('__COMMENT_ID__', comment.id)
                    : '';
                var reactionStack = document.createElement('span');
                reactionStack.className = 'feed-post-comment-reaction-stack';
                topTypes.forEach(function (type) {
                    var badge = document.createElement('span');
                    badge.className = 'feed-post-comment-reaction-badge';
                    badge.title = reactionIcons[type];
                    badge.innerHTML = '<span class="feed-reaction-icon feed-reaction-icon-' + type + '"></span>';
                    reactionStack.appendChild(badge);
                });
                var reactionNumber = document.createElement('span');
                reactionNumber.className = 'feed-post-comment-reaction-number';
                reactionNumber.textContent = reactionTotal;
                reactionCount.appendChild(reactionStack);
                reactionCount.appendChild(reactionNumber);
                reactionCount.setAttribute('aria-label', 'View ' + reactionTotal + ' comment reactions');
            }

            var picker = document.createElement('div');
            picker.className = 'feed-post-comment-reaction-picker';
            picker.hidden = true;
            Object.keys(reactionIcons).forEach(function (type) {
                var button = addCommentButton(picker, '', 'data-comment-reaction', type);
                button.dataset.commentId = comment.id;
                button.setAttribute('aria-label', type);
                button.title = reactionIcons[type];
                button.innerHTML = '<span class="feed-reaction-icon feed-reaction-icon-' + type + ' feed-reaction-icon-comment-picker"></span>';
            });
            reactionWrap.appendChild(picker);
            actions.appendChild(reactionWrap);

            addCommentButton(actions, 'Reply', 'data-comment-reply', comment.id)
                .classList.add('feed-post-comment-action');
            var menuWrap = document.createElement('span');
            menuWrap.className = 'feed-post-comment-menu-wrap';

            var menuToggle = addCommentButton(menuWrap, '', 'data-comment-menu-toggle', '');
            menuToggle.className = 'feed-post-comment-menu-toggle';
            menuToggle.setAttribute('aria-label', 'Comment options');
            menuToggle.setAttribute('aria-haspopup', 'true');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.title = 'Comment options';
            menuToggle.innerHTML = '<i class="fas fa-ellipsis"></i>';

            var menu = document.createElement('div');
            menu.className = 'feed-post-comment-menu';
            menu.setAttribute('role', 'group');
            menu.setAttribute('aria-label', 'Comment actions');
            menu.hidden = true;

            if (comment.is_owner) {
                var editMenuItem = addCommentButton(menu, 'Edit', 'data-comment-edit', comment.id);
                editMenuItem.className = 'feed-post-comment-menu-item';
                editMenuItem.dataset.commentMenuItem = '';

                var deleteMenuItem = addCommentButton(menu, 'Delete', 'data-comment-delete', comment.id);
                deleteMenuItem.className = 'feed-post-comment-menu-item feed-post-comment-menu-item-delete';
                deleteMenuItem.dataset.commentMenuItem = '';
            } else {
                var reportMenuItem = addCommentButton(menu, 'Report', 'data-comment-report', comment.id);
                reportMenuItem.className = 'feed-post-comment-menu-item feed-post-comment-menu-item-report';
                reportMenuItem.dataset.commentMenuItem = '';

                var cancelMenuItem = addCommentButton(menu, 'Cancel', 'data-comment-menu-cancel', '');
                cancelMenuItem.className = 'feed-post-comment-menu-item feed-post-comment-menu-item-cancel';
                cancelMenuItem.dataset.commentMenuItem = '';
            }
            menuWrap.appendChild(menuToggle);
            menuWrap.appendChild(menu);
            actions.appendChild(menuWrap);
            var repliesControls = null;
            if (commentReplies.length) {
                repliesControls = document.createElement('div');
                repliesControls.className = 'feed-post-comment-replies-controls';
                var repliesToggle = addCommentButton(
                    repliesControls,
                    'View all (' + commentReplies.length + ')',
                    'data-replies-toggle',
                    comment.id
                );
                repliesToggle.className = 'feed-post-comment-action feed-post-comment-replies-toggle';
                repliesToggle.dataset.replyCount = commentReplies.length;
                repliesToggle.setAttribute('aria-expanded', 'false');
            }
            if (reactionCount) {
                actions.appendChild(reactionCount);
            }
            content.appendChild(actions);
            if (repliesControls) {
                content.appendChild(repliesControls);
            }

            var replyForm = document.createElement('form');
            replyForm.className = 'feed-post-comment-reply-form feed-post-comment-form';
            replyForm.dataset.commentForm = '';
            replyForm.dataset.parentId = comment.id;
            replyForm.hidden = true;
            replyForm.innerHTML =
                '<div class="feed-post-comment-emoji-picker" data-comment-emoji-picker hidden></div>' +
                '<div class="feed-post-comment-form-row">' +
                    '<input type="text" name="content" data-comment-content placeholder="Write a reply..." aria-label="Write a reply" autocomplete="off" required>' +
                    '<button type="button" class="feed-post-comment-emoji-toggle" data-comment-emoji-toggle aria-label="Choose an emoji" title="Choose an emoji"><i class="far fa-smile"></i></button>' +
                    '<button type="submit" aria-label="Send reply" disabled><i class="fas fa-paper-plane"></i></button>' +
                '</div>' +
                '<small class="feed-post-comment-error" data-comment-error hidden></small>';
            content.appendChild(replyForm);

            var replies = document.createElement('div');
            replies.className = 'feed-post-comment-replies';
            replies.style.marginLeft = depth === 0 ? '20px' : '0';
            replies.hidden = true;
            replies._replyData = commentReplies;
            replies._replyDepth = depth + 1;
            row.appendChild(content);
            node.appendChild(row);
            node.appendChild(replies);
            return node;
        }

        function appendReplyBatch(replies, post, animate) {
            var replyData = replies._replyData || [];
            var start = replies._visibleReplyCount || 0;
            if (start >= replyData.length) { return; }

            var end = Math.min(start + repliesBatchSize, replyData.length);
            var moreButton = null;
            for (var childIndex = 0; childIndex < replies.children.length; childIndex++) {
                if (replies.children[childIndex].hasAttribute('data-replies-load-more')) {
                    moreButton = replies.children[childIndex];
                    break;
                }
            }
            for (var i = start; i < end; i++) {
                var replyNode = renderComment(post, replyData[i], replies._replyDepth, true);
                if (animate) { replyNode.classList.add('feed-post-comment-new'); }
                if (moreButton) {
                    replies.insertBefore(replyNode, moreButton);
                } else {
                    replies.appendChild(replyNode);
                }
            }

            replies._visibleReplyCount = end;
            if (end < replyData.length) {
                if (!moreButton) {
                    moreButton = document.createElement('button');
                    moreButton.type = 'button';
                    moreButton.className = 'feed-post-comment-replies-more';
                    moreButton.dataset.repliesLoadMore = '';
                    moreButton.setAttribute('aria-label', 'View more replies');
                    moreButton.textContent = 'View more replies';
                    replies.appendChild(moreButton);
                }
                moreButton.hidden = false;
            } else if (moreButton) {
                moreButton.hidden = true;
            }
        }

        function appendCommentRange(post, start, end, animate) {
            var list = post.querySelector('[data-comments-list]');
            var comments = post._commentsData || [];

            for (var i = start; i < end; i++) {
                var node = renderComment(post, comments[i], 0);
                if (animate) { node.classList.add('feed-post-comment-new'); }
                list.appendChild(node);
            }

            post._visibleMainCommentCount = end;
            var loadMore = post.querySelector('[data-comments-load-more]');
            var loadMoreWrap = post.querySelector('[data-comments-load-more-wrap]');
            var hasMore = end < comments.length;
            if (loadMore) { loadMore.hidden = !hasMore; }
            if (loadMoreWrap) { loadMoreWrap.hidden = !hasMore; }
        }

        function loadMoreComments(post) {
            if (!post || !post._commentsData) { return; }

            var start = post._visibleMainCommentCount || 0;
            if (start >= post._commentsData.length) { return; }

            var end = Math.min(start + commentsBatchSize, post._commentsData.length);
            appendCommentRange(post, start, end, true);
        }

        function loadComments(post) {
            var box = post.querySelector('[data-comments-box]');
            var list = post.querySelector('[data-comments-list]');
            var error = post.querySelector('[data-comment-error]');
            if (!box || !list) { return Promise.resolve(); }

            if (error) { error.hidden = true; }
            var mainForm = mainComposer(post);
            if (activeComposer && activeComposer.post === post && activeComposer.form !== mainForm) {
                closeComposer(activeComposer.form);
            }
            return commentRequest(post.dataset.commentsUrl, 'GET').then(function (data) {
                var visibleCount = Math.max(post._visibleMainCommentCount || 0, commentsBatchSize);
                var comments = data.comments || [];
                visibleCount = Math.min(visibleCount, comments.length);

                post._commentsData = comments;
                list.textContent = '';
                appendCommentRange(post, 0, visibleCount, false);

                setCommentCount(post, data.comments_count);
                box.dataset.loaded = '1';
            }).catch(function (err) {
                if (err.message !== 'auth' && error) {
                    error.textContent = err.message;
                    error.hidden = false;
                }
            });
        }

        function sendReaction(post, commentId, reaction) {
            var url = post.dataset.commentActionUrl.replace('__COMMENT_ID__', commentId);
            commentRequest(url + '/reactions', 'POST', {
                reaction: reaction
            }).then(function () {
                return loadComments(post);
            }).catch(function (err) {
                if (err.message !== 'auth') {
                    window.showToastMessage('error', err.message);
                }
            });
        }

        function showCommentReactionPicker(toggle) {
            var wrap = toggle.closest('.feed-post-comment-reaction-wrap');
            var picker = wrap && wrap.querySelector('.feed-post-comment-reaction-picker');
            if (!picker) { return; }

            document.querySelectorAll('.feed-post-comment-reaction-picker:not([hidden])').forEach(function (otherPicker) {
                if (otherPicker === picker) { return; }
                otherPicker.hidden = true;
                var otherToggle = otherPicker.closest('.feed-post-comment-reaction-wrap')
                    .querySelector('[data-comment-react-toggle]');
                if (otherToggle) { otherToggle.setAttribute('aria-expanded', 'false'); }
            });

            picker.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
        }

        function hideCommentReactionPicker(toggle) {
            var wrap = toggle && toggle.closest('.feed-post-comment-reaction-wrap');
            var picker = wrap && wrap.querySelector('.feed-post-comment-reaction-picker');
            if (picker) { picker.hidden = true; }
            if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
        }

        function closeCommentMenu(menu) {
            if (!menu) { return; }
            menu.hidden = true;
            var wrap = menu.closest('.feed-post-comment-menu-wrap');
            var toggle = wrap && wrap.querySelector('[data-comment-menu-toggle]');
            if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
        }

        // Post actions (event delegation)
        document.body.addEventListener('click', function (e) {
            var clickedReactionToggle = e.target.closest('[data-comment-react-toggle]');
            if (commentReactionLongPressToggle && clickedReactionToggle === commentReactionLongPressToggle) {
                commentReactionLongPressToggle = null;
                e.preventDefault();
                return;
            }
            if (commentReactionLongPressToggle && !e.target.closest('[data-comment-reaction]')) {
                commentReactionLongPressToggle = null;
            }

            var emojiToggle = e.target.closest('[data-comment-emoji-toggle]');
            if (emojiToggle) {
                var emojiForm = emojiToggle.closest('[data-comment-form], [data-comment-edit-form]');
                var composer = emojiForm && emojiForm.querySelector('input[name="content"], textarea[name="content"]');
                var emojiPicker = emojiForm && emojiForm.querySelector('[data-comment-emoji-picker]');
                if (!composer || !emojiPicker) { return; }

                var wasOpen = !emojiPicker.hidden;
                document.querySelectorAll('[data-comment-emoji-picker]').forEach(function (pickerContainer) {
                    pickerContainer.hidden = true;
                });
                if (wasOpen) { return; }

                if (emojiPicker.dataset.loaded !== '1') {
                    if (typeof EmojiMart === 'undefined') {
                        window.showToastMessage('error', 'Emoji library is connecting, please wait a second...');
                        return;
                    }

                    var picker = new EmojiMart.Picker({
                        set: 'google',
                        theme: 'auto',
                        navPosition: 'bottom',
                        previewPosition: 'none',
                        maxFrequentRows: 1,
                        onEmojiSelect: function (emoji) {
                            var character = emoji.native || '';
                            if (!character) { return; }

                            var start = typeof composer.selectionStart === 'number'
                                ? composer.selectionStart
                                : composer.value.length;
                            var end = typeof composer.selectionEnd === 'number'
                                ? composer.selectionEnd
                                : start;
                            composer.value = composer.value.slice(0, start) + character + composer.value.slice(end);
                            composer.setSelectionRange(start + character.length, start + character.length);
                            composer.focus();
                            composer.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                    picker.style.width = '100%';
                    picker.style.height = '100%';
                    emojiPicker.appendChild(picker);
                    emojiPicker.dataset.loaded = '1';
                }

                emojiPicker.hidden = false;
                return;
            }

            var openEmojiPicker = document.querySelector('[data-comment-emoji-picker]:not([hidden])');
            if (openEmojiPicker && !openEmojiPicker.contains(e.target)) {
                openEmojiPicker.hidden = true;
            }

            var openPicker = document.querySelector('.feed-post-comment-reaction-picker:not([hidden])');
            var openPickerToggle = openPicker &&
                openPicker.closest('.feed-post-comment-reaction-wrap').querySelector('[data-comment-react-toggle]');
            if (openPicker &&
                !openPicker.contains(e.target) &&
                !(openPickerToggle && openPickerToggle.contains(e.target))) {
                hideCommentReactionPicker(openPickerToggle);
            }

            var commentMenuToggle = e.target.closest('[data-comment-menu-toggle]');
            if (commentMenuToggle) {
                var menuWrap = commentMenuToggle.closest('.feed-post-comment-menu-wrap');
                var commentMenu = menuWrap && menuWrap.querySelector('.feed-post-comment-menu');
                var shouldOpenMenu = commentMenu && commentMenu.hidden;
                document.querySelectorAll('.feed-post-comment-menu:not([hidden])').forEach(closeCommentMenu);
                if (shouldOpenMenu) {
                    commentMenu.hidden = false;
                    commentMenuToggle.setAttribute('aria-expanded', 'true');
                }
                return;
            }

            document.querySelectorAll('.feed-post-comment-menu:not([hidden])').forEach(function (menu) {
                if (!menu.contains(e.target) || e.target.closest('[data-comment-menu-item]')) {
                    closeCommentMenu(menu);
                }
            });

            var reportCommentButton = e.target.closest('[data-comment-report]');
            if (reportCommentButton) {
                window.showToastMessage('info', 'Comment reporting will be enabled in a future update.');
                return;
            }

            var loadMoreButton = e.target.closest('[data-comments-load-more]');
            if (loadMoreButton) {
                loadMoreComments(loadMoreButton.closest('.feed-post'));
                return;
            }

            var replyButton = e.target.closest('[data-comment-reply]');
            if (replyButton) {
                var replyForm = replyButton.closest('.feed-post-comment').querySelector('[data-comment-form]');
                if (activeComposer && activeComposer.form === replyForm) {
                    closeComposer(replyForm);
                } else {
                    openComposer(replyButton.closest('.feed-post'), replyForm);
                }
                return;
            }

            var repliesButton = e.target.closest('[data-replies-toggle]');
            if (repliesButton) {
                var replies = repliesButton.closest('.feed-post-comment').querySelector('.feed-post-comment-replies');
                replies.hidden = !replies.hidden;
                if (!replies.hidden && !replies._visibleReplyCount) {
                    appendReplyBatch(replies, repliesButton.closest('.feed-post'), false);
                }
                if (replies.hidden && activeComposer && replies.contains(activeComposer.form)) {
                    closeComposer(activeComposer.form);
                }
                repliesButton.textContent = replies.hidden
                    ? 'View all (' + repliesButton.dataset.replyCount + ')'
                    : 'Hide all (' + repliesButton.dataset.replyCount + ')';
                repliesButton.setAttribute('aria-expanded', replies.hidden ? 'false' : 'true');
                return;
            }

            var moreRepliesButton = e.target.closest('[data-replies-load-more]');
            if (moreRepliesButton) {
                var replyThread = moreRepliesButton.closest('.feed-post-comment-replies');
                appendReplyBatch(replyThread, moreRepliesButton.closest('.feed-post'), true);
                return;
            }

            var reactToggle = e.target.closest('[data-comment-react-toggle]');
            if (reactToggle) {
                hideCommentReactionPicker(reactToggle);
                var postForToggle = reactToggle.closest('.feed-post');
                var currentReaction = reactToggle.dataset.userReaction;
                sendReaction(
                    postForToggle,
                    reactToggle.dataset.commentReactToggle,
                    currentReaction ? 'remove' : 'like'
                );
                return;
            }

            var reactionButton = e.target.closest('[data-comment-reaction]');
            if (reactionButton) {
                var postForReaction = reactionButton.closest('.feed-post');
                var commentId = reactionButton.dataset.commentId;
                var reactionType = reactionButton.getAttribute('data-comment-reaction');
                var reactToggle = reactionButton.closest('.feed-post-comment-reaction-wrap')
                    .querySelector('[data-comment-react-toggle]');
                hideCommentReactionPicker(reactToggle);
                commentReactionLongPressToggle = null;
                sendReaction(postForReaction, commentId, reactionType);
                return;
            }

            var editCancelButton = e.target.closest('[data-comment-edit-cancel]');
            if (editCancelButton) {
                closeCommentEditor(editCancelButton.closest('[data-comment-edit-form]'));
                return;
            }

            var editButton = e.target.closest('[data-comment-edit]');
            if (editButton) {
                var editComment = editButton.closest('.feed-post-comment');
                var editPost = editButton.closest('.feed-post');
                var editUrl = editPost.dataset.commentActionUrl.replace('__COMMENT_ID__', editButton.dataset.commentEdit);
                var existingEditor = document.querySelector('[data-comment-edit-form]');
                if (existingEditor) { closeCommentEditor(existingEditor); }

                var commentText = editComment.querySelector('.feed-post-comment-bubble p');
                var commentBubble = editComment.querySelector('.feed-post-comment-bubble');
                var commentActions = editComment.querySelector('.feed-post-comment-actions');
                var commentTime = editComment.querySelector('.feed-post-comment-time');
                if (!commentText || !commentBubble) { return; }

                if (activeComposer && editComment.contains(activeComposer.form)) {
                    closeComposer(activeComposer.form);
                }

                var editForm = document.createElement('form');
                editForm.className = 'feed-post-comment-edit-form';
                editForm.dataset.commentEditForm = '';
                editForm.innerHTML =
                    '<div class="feed-post-comment-edit-input-wrap">' +
                        '<div class="feed-post-comment-emoji-picker" data-comment-emoji-picker hidden></div>' +
                        '<textarea name="content" data-comment-content rows="1" aria-label="Edit comment text" required></textarea>' +
                        '<button type="button" class="feed-post-comment-emoji-toggle" data-comment-emoji-toggle aria-label="Choose an emoji" title="Choose an emoji"><i class="far fa-smile"></i></button>' +
                    '</div>' +
                    '<div class="feed-post-comment-edit-footer">' +
                        '<div class="feed-post-comment-edit-meta">' +
                            '<small class="feed-post-comment-edit-error" data-comment-edit-error hidden></small>' +
                        '</div>' +
                        '<div class="feed-post-comment-edit-actions">' +
                            '<button type="button" class="feed-post-comment-edit-cancel" data-comment-edit-cancel>Cancel</button>' +
                            '<button type="submit" class="feed-post-comment-edit-save">Save</button>' +
                        '</div>' +
                    '</div>';

                var textarea = editForm.querySelector('textarea[name="content"]');
                var error = editForm.querySelector('[data-comment-edit-error]');
                var saveButton = editForm.querySelector('.feed-post-comment-edit-save');
                textarea.value = commentText.textContent;
                commentText.hidden = true;
                if (commentTime) { commentTime.hidden = true; }
                if (commentActions) { commentActions.hidden = true; }
                commentBubble.insertAdjacentElement('afterend', editForm);
                updateCommentComposer(textarea);
                autoResizeTextarea(textarea, 180);
                textarea.focus();
                textarea.setSelectionRange(textarea.value.length, textarea.value.length);

                editForm.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var content = textarea.value.trim();
                    var contentLength = Array.from(textarea.value).length;
                    if (!content) {
                        error.textContent = 'Please write a comment.';
                        error.hidden = false;
                        return;
                    }
                    if (contentLength > commentMaxLength) {
                        updateCommentComposer(textarea);
                        return;
                    }

                    saveButton.disabled = true;
                    commentRequest(editUrl, 'PATCH', { content: content })
                        .then(function () {
                            commentText.textContent = content;
                            closeCommentEditor(editForm);
                            return loadComments(editPost);
                        })
                        .catch(function (err) {
                            if (err.message !== 'auth') {
                                error.textContent = err.message;
                                error.hidden = false;
                            }
                        })
                        .finally(function () {
                            if (saveButton.isConnected) { updateCommentComposer(textarea); }
                        });
                });
                return;
            }

            var deleteButton = e.target.closest('[data-comment-delete]');
            if (deleteButton) {
                var deletePost = deleteButton.closest('.feed-post');
                var deleteUrl = deletePost.dataset.commentActionUrl.replace('__COMMENT_ID__', deleteButton.dataset.commentDelete);
                var deleteNode = deleteButton.closest('.feed-post-comment');

                Swal.fire({
                    title: 'Delete comment?',
                    text: 'Its replies and reactions will also be deleted.',
                    showCancelButton: true,
                    confirmButtonText: 'Delete comment',
                    cancelButtonText: 'Keep comment',
                    buttonsStyling: false,
                    width: '360px',
                    padding: '1.1rem',
                    customClass: {
                        popup: 'feed-post-comment-delete-popup',
                        title: 'feed-post-comment-delete-title',
                        htmlContainer: 'feed-post-comment-delete-text',
                        actions: 'feed-post-comment-delete-actions',
                        confirmButton: 'feed-post-comment-delete-confirm',
                        cancelButton: 'feed-post-comment-delete-cancel'
                    },
                    reverseButtons: true,
                    focusCancel: true
                }).then(function (result) {
                    if (!result.isConfirmed) { return; }

                    if (activeComposer && deleteNode.contains(activeComposer.form)) {
                        closeComposer(activeComposer.form);
                    }
                    deleteNode.remove();
                    commentRequest(deleteUrl, 'DELETE')
                        .then(function (data) {
                            setCommentCount(deletePost, data.comments_count);
                            return loadComments(deletePost);
                        })
                        .catch(function (err) {
                            if (err.message !== 'auth') {
                                loadComments(deletePost);
                                window.showToastMessage('error', err.message);
                            }
                        });
                });
                return;
            }

            var btn = e.target.closest('[data-action]');
            if (!btn) { return; }
            var post = btn.closest('.feed-post');
            if (!post) { return; }

            switch (btn.dataset.action) {
                case 'show-comments': {
                    var commentsBox = post.querySelector('.feed-post-comments');
                    if (commentsBox) {
                        commentsBox.hidden = !commentsBox.hidden;
                        if (commentsBox.hidden) {
                            if (activeComposer && activeComposer.post === post) {
                                closeComposer(activeComposer.form);
                            }
                        } else if (commentsBox.dataset.loaded !== '1') {
                            loadComments(post);
                        }
                    }
                    break;
                }
                case 'comment': {
                    var box = post.querySelector('.feed-post-comments');
                    if (box) {
                        var form = mainComposer(post);
                        box.hidden = false;
                        if (box.dataset.loaded !== '1') { loadComments(post); }

                        if (activeComposer && activeComposer.form === form) {
                            closeComposer(form);
                        } else {
                            openComposer(post, form);
                        }
                    }
                    break;
                }
                case 'more': {
                    var text = btn.previousElementSibling;
                    var expanded = text.classList.toggle('is-expanded');
                    btn.textContent = expanded ? 'See less' : 'See more';
                    break;
                }
                case 'share':
                case 'save':
                case 'report':
                    window.showToastMessage('info', 'This will be enabled in the next phase.');
                    break;
            }
        });

        document.body.addEventListener('mouseover', function (e) {
            var wrap = e.target.closest('.feed-post-comment-reaction-wrap');
            var toggle = wrap && wrap.querySelector('[data-comment-react-toggle]');
            if (!toggle) { return; }

            clearTimeout(commentReactionCloseTimer);
            if (!toggle.contains(e.target) || toggle.contains(e.relatedTarget)) { return; }

            clearTimeout(commentReactionOpenTimer);
            commentReactionOpenTimer = setTimeout(function () {
                showCommentReactionPicker(toggle);
            }, 320);
        });

        document.body.addEventListener('mouseout', function (e) {
            var wrap = e.target.closest('.feed-post-comment-reaction-wrap');
            var toggle = wrap && wrap.querySelector('[data-comment-react-toggle]');
            if (!toggle || wrap.contains(e.relatedTarget)) { return; }

            clearTimeout(commentReactionOpenTimer);
            clearTimeout(commentReactionCloseTimer);
            commentReactionCloseTimer = setTimeout(function () {
                hideCommentReactionPicker(toggle);
            }, 280);
        });

        document.body.addEventListener('focusin', function (e) {
            var toggle = e.target.closest('[data-comment-react-toggle]');
            if (toggle) { showCommentReactionPicker(toggle); }
        });

        document.body.addEventListener('focusout', function (e) {
            var wrap = e.target.closest('.feed-post-comment-reaction-wrap');
            var toggle = wrap && wrap.querySelector('[data-comment-react-toggle]');
            if (!toggle || wrap.contains(e.relatedTarget)) { return; }
            hideCommentReactionPicker(toggle);
        });

        document.body.addEventListener('touchstart', function (e) {
            var toggle = e.target.closest('[data-comment-react-toggle]');
            if (!toggle) { return; }

            var touch = e.touches[0];
            if (!touch) { return; }

            clearTimeout(commentReactionLongPressTimer);
            commentReactionTouchStart = { x: touch.clientX, y: touch.clientY };
            commentReactionLongPressTimer = setTimeout(function () {
                commentReactionLongPressTimer = null;
                commentReactionLongPressToggle = toggle;
                showCommentReactionPicker(toggle);
            }, 380);
        }, { passive: true });

        document.body.addEventListener('touchmove', function (e) {
            if (!commentReactionLongPressTimer || !commentReactionTouchStart) { return; }

            var touch = e.touches[0];
            if (!touch) { return; }

            if (
                Math.abs(touch.clientX - commentReactionTouchStart.x) > 10 ||
                Math.abs(touch.clientY - commentReactionTouchStart.y) > 10
            ) {
                clearTimeout(commentReactionLongPressTimer);
                commentReactionLongPressTimer = null;
                commentReactionTouchStart = null;
            }
        }, { passive: true });

        document.body.addEventListener('touchend', function () {
            clearTimeout(commentReactionLongPressTimer);
            commentReactionLongPressTimer = null;
            commentReactionTouchStart = null;
        }, { passive: true });
        document.body.addEventListener('touchcancel', function () {
            clearTimeout(commentReactionLongPressTimer);
            commentReactionLongPressTimer = null;
            commentReactionTouchStart = null;
        }, { passive: true });

        document.body.addEventListener('input', function (e) {
            var input = e.target.closest('[data-comment-content]');
            if (input) {
                updateCommentComposer(input);
                if (input.matches('[data-comment-edit-form] textarea')) {
                    autoResizeTextarea(input, 180);
                }
            }
        });

        document.body.addEventListener('submit', function (e) {
            var form = e.target.closest('[data-comment-form]');
            if (!form) { return; }

            e.preventDefault();
            var post = form.closest('.feed-post');
            var input = form.querySelector('input[name="content"]');
            var error = commentFormError(form);
            var submitButton = form.querySelector('button[type="submit"]');
            var content = input.value.trim();
            var contentLength = Array.from(input.value).length;
            if (!content) { return; }
            if (contentLength > commentMaxLength) {
                updateCommentComposer(input);
                return;
            }

            if (!activeComposer || activeComposer.form !== form) {
                openComposer(post, form);
            }

            submitButton.disabled = true;
            commentRequest(post.dataset.commentStoreUrl, 'POST', {
                content: content,
                parent_id: form.dataset.parentId || null
            }).then(function (data) {
                closeComposer(form);
                setCommentCount(post, data.comments_count);
                post.querySelector('[data-comments-box]').hidden = false;
                return loadComments(post);
            }).catch(function (err) {
                if (err.message !== 'auth' && error) {
                    error.textContent = err.message;
                    error.hidden = false;
                }
            }).finally(function () {
                updateCommentComposer(input);
            });
        });
    }

    /* ======================================================================
       PDF INLINE PREVIEW WITH CANVAS & PAGINATION
       ====================================================================== */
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
    function initInlineEdit() {
        var PRIVACY_ICONS = {
            public: 'fa-earth-asia',
            friends: 'fa-user-group',
            private: 'fa-lock'
        };

        // 1. ANYTIME PRIVACY CHANGE (Works anytime without clicking Edit Post)
        document.body.addEventListener('click', function (e) {
            var privacyItem = e.target.closest('[data-privacy-val]');
            if (!privacyItem) return;
            e.preventDefault();

            var post = privacyItem.closest('.feed-post');
            if (!post) return;

            var newPrivacy = privacyItem.getAttribute('data-privacy-val');
            var postId = post.getAttribute('data-post-id') || post.dataset.postId;
            var oldPrivacy = post.getAttribute('data-privacy') || 'public';

            if (newPrivacy === oldPrivacy) return; // Same privacy clicked: skip request

            var updateUrl = post.getAttribute('data-update-url') || post.dataset.updateUrl;
            if (!updateUrl || updateUrl === 'undefined') {
                var orig = document.getElementById('post-' + postId);
                if (orig) updateUrl = orig.getAttribute('data-update-url');
            }
            if (!updateUrl) return;

            var allContainers = document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]');
            // var allContainers = document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]');
            

            function applyPrivacyUI(val) {
                allContainers.forEach(function (c) {
                    c.setAttribute('data-privacy', val);
                    var icon = c.querySelector('.feed-post-privacy-display');
                    if (icon && PRIVACY_ICONS[val]) {
                        icon.className = 'fas ' + PRIVACY_ICONS[val] + ' feed-post-privacy-display';
                    }
                    c.querySelectorAll('[data-privacy-val]').forEach(function (item) {
                        item.classList.toggle('active', item.getAttribute('data-privacy-val') === val);
                    });
                });
            }

            // Optimistic UI update
            applyPrivacyUI(newPrivacy);

            var formData = new URLSearchParams();
            formData.append('privacy', newPrivacy);
            formData.append('_method', 'PUT');

            fetch(updateUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json'
                },
                body: formData.toString()
            })
            .then(function (res) {
                if (!res.ok) throw new Error('http');
                return res.json();
            })
            .then(function (data) {
                if (data.status === 200) {
                    window.showToastMessage('success', 'Post privacy updated.');
                } else {
                    throw new Error('api');
                }
            })
            .catch(function () {
                applyPrivacyUI(oldPrivacy); // Rollback on failure
                window.showToastMessage('error', 'Could not update privacy. Try again.');
            });
        });

        // 2. GLOBAL CLICK CLEANUP FOR INLINE CAPTION EDITOR
        document.addEventListener('click', function (e) {
            var activePicker = document.querySelector('.feed-post-edit-emoji-picker');
            if (activePicker && activePicker.style.display === 'block') {
                if (!activePicker.contains(e.target) && !e.target.closest('.feed-post-edit-emoji-button')) {
                    activePicker.style.display = 'none';
                }
            }

            var activeEditor = document.querySelector('.feed-post-edit-wrapper');
            if (activeEditor) {
                var isInsideEditor = activeEditor.contains(e.target);
                var isInsidePicker = e.target.closest('.feed-post-edit-emoji-picker') || e.target.closest('.feed-post-edit-emoji-button');
                var isDropdownAction = e.target.closest('.dropdown-menu') || e.target.closest('[data-bs-toggle="dropdown"]');
                var isSwalAlert = e.target.closest('.swal2-container');

                if (!isInsideEditor && !isInsidePicker && !isDropdownAction && !isSwalAlert) {
                    var cancelBtn = activeEditor.querySelector('.feed-post-edit-cancel');
                    if (cancelBtn) cancelBtn.click();
                }
            }
        });

        // 3. INLINE CAPTION EDITOR ON "EDIT POST" CLICK
        document.body.addEventListener('click', function (e) {
            var editBtn = e.target.closest('[data-action="edit-post"]');
            if (!editBtn) return;
            e.preventDefault();

            var post = editBtn.closest('.feed-post');
            if (!post) return;

            // Rerouting Magic for Media Modal
            var isInsideMediaModal = editBtn.closest('#feedMediaModal');
            if (isInsideMediaModal) {
                var postId = post.getAttribute('data-post-id') || post.dataset.postId;
                var mediaModalEl = document.getElementById('feedMediaModal');
                var mediaModal = bootstrap.Modal.getOrCreateInstance(mediaModalEl);

                var onModalHidden = function () {
                    mediaModalEl.removeEventListener('hidden.bs.modal', onModalHidden);
                    var originalPost = document.getElementById('post-' + postId);
                    if (originalPost) {
                        originalPost.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(function () {
                            var originalEditBtn = originalPost.querySelector('[data-action="edit-post"]');
                            if (originalEditBtn) originalEditBtn.click();
                        }, 50);
                    }
                };
                mediaModalEl.addEventListener('hidden.bs.modal', onModalHidden);
                mediaModal.hide();
                return;
            }

            // Close existing editors gracefully
            var existingEditor = document.querySelector('.feed-post-edit-wrapper');
            if (existingEditor) {
                var cBtn = existingEditor.querySelector('.feed-post-edit-cancel');
                if (cBtn) cBtn.click();
                if (document.querySelector('.feed-post-edit-wrapper')) return;
            }

            var bodyDiv = post.querySelector('.feed-post-body');
            var textDiv = post.querySelector('.feed-post-text');
            if (!textDiv || !bodyDiv) return;

            var hasMedia = !!post.querySelector('.feed-post-media, .feed-post-document-preview, .feed-post-document');
            var rawText = textDiv.dataset.rawText || '';
            var updateUrl = post.getAttribute('data-update-url') || post.dataset.updateUrl;
            if (!updateUrl || updateUrl === 'undefined') {
                var originalPostObj = document.getElementById('post-' + (post.getAttribute('data-post-id') || post.dataset.postId));
                if (originalPostObj) {
                    updateUrl = originalPostObj.getAttribute('data-update-url') || originalPostObj.dataset.updateUrl;
                }
            }

            textDiv.style.display = 'none';
            var wrapper = document.createElement('div');
            wrapper.className = 'feed-post-edit-wrapper mt-2';
            
            wrapper.innerHTML =
                '<div class="position-relative">' +
                    '<textarea class="form-control feed-post-edit-textarea bg-transparent text-body" rows="2" placeholder="What\'s on your mind?" style="resize: none; max-height: 320px; overflow-y: hidden; padding-right: 42px; border: 1px solid rgba(128,128,128,0.3); border-radius: 8px;"></textarea>' +
                    '<button type="button" class="btn btn-sm position-absolute feed-post-edit-emoji-button" style="bottom: 6px; right: 14px; background: transparent; border: none; z-index: 5;">' +
                        '<i class="far fa-smile text-secondary fs-5"></i>' +
                    '</button>' +
                    '<div class="feed-post-edit-emoji-picker position-absolute shadow-lg bg-white" style="display: none; bottom: 45px; right: 0; z-index: 9999; border-radius: 10px;"></div>' +
                '</div>' +
                '<div class="d-flex align-items-center justify-content-between mt-1 gap-2">' +
                    '<small class="text-danger feed-post-edit-error" hidden></small>' +
                    '<small class="post-character-count feed-post-edit-character-count text-muted ms-auto">0 / ' + POST_MAX_CHARS + '</small>' +
                '</div>' +
                '<div class="d-flex justify-content-end mt-2">' +
                    '<button type="button" class="btn btn-sm btn-link text-muted feed-post-edit-cancel me-2 text-decoration-none">Cancel</button>' +
                    '<button type="button" class="btn btn-sm btn-primary feed-post-edit-save px-4 rounded-pill">Save</button>' +
                '</div>';

            bodyDiv.insertBefore(wrapper, bodyDiv.firstChild);

            var textarea = wrapper.querySelector('.feed-post-edit-textarea');
            var saveBtn  = wrapper.querySelector('.feed-post-edit-save');
            var errHint  = wrapper.querySelector('.feed-post-edit-error');
            var countEl  = wrapper.querySelector('.feed-post-edit-character-count');
            var serverError = '';
            var editCharCtrl = null;

            function syncSaveState(charState) {
                var st = charState || (editCharCtrl ? editCharCtrl.getState() : { overLimit: false, message: '' });
                var isEmptyTextOnly = !hasMedia && textarea.value.trim() === '';

                saveBtn.disabled = isEmptyTextOnly || st.overLimit;

                if (errHint) {
                    if (st.overLimit) {
                        errHint.textContent = st.message;
                        errHint.hidden = false;
                    } else if (isEmptyTextOnly) {
                        errHint.textContent = 'Post text cannot be empty.';
                        errHint.hidden = false;
                    } else if (serverError) {
                        errHint.textContent = serverError;
                        errHint.hidden = false;
                    } else {
                        errHint.textContent = '';
                        errHint.hidden = true;
                    }
                }
            }

            textarea.value = rawText;

            editCharCtrl = window.initCharCounter(textarea, {
                max: POST_MAX_CHARS,
                counterEl: countEl,
                manageError: false,
                bindFormSubmit: false,
                onChange: function (st) {
                    serverError = '';
                    autoResizeTextarea(textarea, 320);
                    syncSaveState(st);
                }
            });

            textarea.focus();
            textarea.selectionStart = textarea.selectionEnd = textarea.value.length;

            var emojiBtn = wrapper.querySelector('.feed-post-edit-emoji-button');
            var emojiPicker = wrapper.querySelector('.feed-post-edit-emoji-picker');
            var isPickerLoaded = false;

            emojiBtn.addEventListener('click', function (ev) {
                ev.stopPropagation();
                if (!isPickerLoaded) {
                    if (typeof EmojiMart !== 'undefined') {
                        var picker = new EmojiMart.Picker({
                            set: 'google',
                            theme: 'auto',
                            navPosition: 'bottom',
                            previewPosition: 'none',
                            maxFrequentRows: 1,
                            onEmojiSelect: function(emoji) {
                                var char = emoji.native || '';
                                if (!char) return;
                                var start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : textarea.value.length;
                                var end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;
                                var val = textarea.value;
                            
                                textarea.value = val.substring(0, start) + char + val.substring(end);
                                textarea.selectionStart = textarea.selectionEnd = start + char.length;
                                textarea.focus();
                                textarea.dispatchEvent(new Event('input'));
                            }
                        });
                        emojiPicker.appendChild(picker);
                        isPickerLoaded = true;
                    } else {
                        window.showToastMessage('error', 'Emoji library is connecting, please wait a second...');
                        return;
                    }
                }
                emojiPicker.style.display = emojiPicker.style.display === 'none' ? 'block' : 'none';
            });

            function closeEditor() {
                wrapper.remove();
                if (rawText !== '') textDiv.style.display = 'block';
            }

            // Cancel
            wrapper.querySelector('.feed-post-edit-cancel').addEventListener('click', function () {
                if (textarea.value.trim() !== rawText) {
                    Swal.fire({
                        title: 'Discard changes?',
                        text: 'Are you sure you want to discard your unsaved edits?',
                        icon: 'warning',
                        showCancelButton: true,
                        showDenyButton: false,
                        confirmButtonText: 'Discard',
                        cancelButtonText: 'Keep editing',
                        confirmButtonColor: '#d33',
                        reverseButtons: true,
                        allowOutsideClick: false
                    }).then(function (result) {
                        if (result.isConfirmed) closeEditor();
                    });
                } else {
                    closeEditor();
                }
            });

            // Save (AJAX)
            saveBtn.addEventListener('click', function () {
                var newText = textarea.value.trim();

                if ((editCharCtrl && editCharCtrl.isOverLimit()) || (!hasMedia && newText === '')) {
                    syncSaveState();
                    textarea.focus();
                    return;
                }

                serverError = '';
                syncSaveState();
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                var formData = new URLSearchParams();
                formData.append('content', newText);
                formData.append('_method', 'PUT');

                fetch(updateUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken(),
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json'
                    },
                    body: formData.toString()
                })
                .then(function (res) {
                    return res.json().then(function (data) { return { status: res.status, body: data }; });
                })
                .then(function (res) {
                    if (res.status === 200) {
                        rawText = res.body.raw;
                        textDiv.dataset.rawText = res.body.raw;
                        textDiv.innerHTML = res.body.html;
                        textDiv.style.display = res.body.raw === '' ? 'none' : 'block';

                        var editedTag = post.querySelector('.feed-post-edited-tag');
                        if (editedTag) {
                            editedTag.classList.remove('d-none');
                            editedTag.style.display = 'inline-block';
                        }

                        closeEditor();
                        var moreBtn = post.querySelector('.feed-post-more');
                        if (moreBtn) {
                            moreBtn.hidden = true;
                            moreBtn.textContent = 'See more';
                        }
                        textDiv.classList.remove('is-expanded');
                        if (typeof window.applySeeMoreToPosts === 'function' && res.body.raw !== '') {
                            textDiv.removeAttribute('data-checked');
                            window.applySeeMoreToPosts(post);
                        }
                        window.showToastMessage('success', res.body.message);
                    } else {
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = 'Save';
                        serverError = res.body.message || 'Failed to update post.';
                        syncSaveState();
                    }
                })
                .catch(function () {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = 'Save';
                    serverError = 'Network error. Try again later.';
                    syncSaveState();
                });
            });
        });
    }

    /* ======================================================================
       DELETE POST (Optimistic UI + Modal-Feed Global Sync)
       ====================================================================== */
    function initDeletePost() {
        document.body.addEventListener('click', function (e) {
            var deleteBtn = e.target.closest('[data-action="delete-post"]');
            
            if (deleteBtn) {
                e.preventDefault();
                
                var post = deleteBtn.closest('.feed-post');
                if (!post) return;

                var postId = post.getAttribute('data-post-id') || post.dataset.postId; 
                var deleteUrl = post.getAttribute('data-delete-url') || post.dataset.deleteUrl;
                
                // Strict check to prevent literal "undefined" string from breaking the fetch
                if (!deleteUrl || deleteUrl === 'undefined' || deleteUrl === 'null') {
                    var originalPost = document.getElementById('post-' + postId);
                    if (originalPost) {
                        deleteUrl = originalPost.getAttribute('data-delete-url') || originalPost.dataset.deleteUrl;
                    }
                }

                if (!deleteUrl || deleteUrl === 'undefined') {
                    window.showToastMessage('error', 'Network error: Cannot find post URL.');
                    return;
                }
                
                confirmGlobalDecision({
                    title: 'Delete Post?',
                    text: 'Are you sure you want to delete this post? This action cannot be undone.',
                    icon: 'warning',
                    confirmText: 'Yes, Delete',
                    denyText: 'No',
                    showCancel: false, 
                    confirmColor: '#dc3545'
                }, function () {
                    // 1. OPTIMISTIC UI UPDATE: Feed aur Modal dono me se ek sath gayab karo
                    var allInstances = document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]');
                    // var allInstances = document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]');
                    
                    allInstances.forEach(function(inst) {
                        inst.style.transition = "opacity 0.2s ease, transform 0.2s ease";
                        inst.style.opacity = "0";
                        inst.style.transform = "scale(0.95)";
                    });
                    
                    var instantHideTimeout = setTimeout(() => { 
                        allInstances.forEach(function(inst) { inst.style.display = 'none'; }); 
                    }, 200);

                    // NAYA LOGIC: Agar click karte waqt Media Modal open tha, toh usko band kar do
                    var mediaModalEl = document.getElementById('feedMediaModal');
                    if (mediaModalEl && mediaModalEl.classList.contains('show')) {
                        var mediaModal = bootstrap.Modal.getInstance(mediaModalEl);
                        if (mediaModal) mediaModal.hide();
                    }

                    // 2. BACKGROUND AJAX CALL
                    fetch(deleteUrl, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
                    })
                    .then(res => res.json().then(data => ({ status: res.status, body: data })))
                    .then(res => {
                        if (res.status === 200) {
                            allInstances.forEach(function(inst) { inst.remove(); }); // Sab jagah se permanently delete
                            window.showToastMessage('success', res.body.message);
                        } else {
                            clearTimeout(instantHideTimeout);
                            allInstances.forEach(function(inst) {
                                inst.style.display = 'block';
                                inst.style.opacity = "1";
                                inst.style.transform = "scale(1)";
                            });
                            window.showToastMessage('error', res.body.message || 'Error deleting post.');
                        }
                    })
                    .catch(err => {
                        clearTimeout(instantHideTimeout);
                        allInstances.forEach(function(inst) {
                            inst.style.display = 'block';
                            inst.style.opacity = "1";
                            inst.style.transform = "scale(1)";
                        });
                        window.showToastMessage('error', 'Network error. Try again later.');
                    });
                });
            }
        });
    }
    
    /* ======================================================================
        MEDIA MODAL
       ====================================================================== */
    function initMediaModal() {
        var mediaModalEl = document.getElementById('feedMediaModal');
        if (!mediaModalEl) return;

        var feedList = document.getElementById('feedList');
        var mediaStage = document.getElementById('feedMediaContainer');
        var mediaDetails = document.getElementById('feedMediaDetails');
        var mediaSidebar = document.getElementById('feedMediaSidebar');
        var expandBtn = document.getElementById('feedMediaExpandBtn');
        var prevBtn = document.getElementById('feedMediaPrev');
        var nextBtn = document.getElementById('feedMediaNext');
        var counterBadge = document.getElementById('feedMediaCounter');

        var currentPostId = null;
        var originalPostNode = null;
        var flatMediaQueue = []; // [{ postNode, url, type, indexInPost, totalInPost }]
        var activeQueueIndex = -1;
        var isExpanded = false;

        // Parse all media items from a post (supports 5th/6th hidden images via data-media JSON)
        function extractPostMediaItems(postNode) {
            var mediaWrap = postNode.querySelector('.feed-post-media');
            if (!mediaWrap) return [];

            var rawJson = mediaWrap.getAttribute('data-media');
            if (rawJson) {
                try {
                    var parsed = JSON.parse(rawJson);
                    if (Array.isArray(parsed) && parsed.length) return parsed;
                } catch (e) {}
            }

            // Fallback to DOM elements if data-media attribute is absent
            var domNodes = mediaWrap.querySelectorAll('.feed-post-media-item img, .feed-post-media-item video');
            return Array.from(domNodes).map(function (el) {
                return {
                    type: el.tagName === 'VIDEO' ? 'video' : 'image',
                    url: el.src
                };
            });
        }

        // Build flat sequential queue across all media posts in the feed
        function rebuildMediaQueue() {
            flatMediaQueue = [];
            var allPosts = document.querySelectorAll('#feedList .feed-post');
            allPosts.forEach(function (post) {
                var items = extractPostMediaItems(post);
                var total = items.length;
                items.forEach(function (item, idx) {
                    flatMediaQueue.push({
                        postNode: post,
                        url: item.url,
                        type: item.type,
                        indexInPost: idx,
                        totalInPost: total
                    });
                });
            });
        }
        
        function setExpandedState(expand) {
            isExpanded = expand;
            var stageCol = mediaStage.parentElement;
            if (isExpanded) {
                mediaSidebar.classList.remove('d-flex');
                mediaSidebar.classList.add('d-none');
                stageCol.classList.remove('col-lg-8');
                stageCol.classList.add('col-12');
                if (expandBtn) expandBtn.innerHTML = '<i class="fas fa-compress-alt fs-5"></i>';
            } else {
                mediaSidebar.classList.remove('d-none');
                mediaSidebar.classList.add('d-flex');
                stageCol.classList.remove('col-12');
                stageCol.classList.add('col-lg-8');
                if (expandBtn) expandBtn.innerHTML = '<i class="fas fa-expand-alt fs-5"></i>';
            }
        }

        function stopStageVideo() {
            var currentVideo = mediaStage.querySelector('video');
            if (currentVideo) {
                currentVideo.pause();
                currentVideo.currentTime = 0;
            }
            mediaStage.innerHTML = '';
        }

        function restoreOriginalPost() {
            if (originalPostNode) {
                var head = mediaDetails.querySelector('.feed-post-header');
                var body = mediaDetails.querySelector('.feed-post-body');
                var stats = mediaDetails.querySelector('.feed-post-stats');
                var actions = mediaDetails.querySelector('.feed-post-actions');
                var comments = mediaDetails.querySelector('.feed-post-comments');

                var mediaWrap = originalPostNode.querySelector('.feed-post-media');
                var pdfWrap = originalPostNode.querySelector('.feed-post-document-preview');

                var orderedNodes = [head, body, mediaWrap, pdfWrap, stats, actions, comments];
                orderedNodes.forEach(function (node) {
                    if (node) originalPostNode.appendChild(node);
                });

                mediaDetails.innerHTML = '';
            }
            stopStageVideo();
        }

        function renderQueueItem(queueIndex) {
            if (queueIndex < 0 || queueIndex >= flatMediaQueue.length) return;
            activeQueueIndex = queueIndex;
            var entry = flatMediaQueue[queueIndex];
            var postNode = entry.postNode;

            // Update Prev / Next Arrow visibility
            if (prevBtn) prevBtn.style.display = queueIndex > 0 ? 'block' : 'none';
            if (nextBtn) nextBtn.style.display = queueIndex < flatMediaQueue.length - 1 ? 'block' : 'none';

            // Update Multi-Image Counter Badge (Only show when post has > 1 images)
            if (counterBadge) {
                if (entry.totalInPost > 1) {
                    counterBadge.textContent = (entry.indexInPost + 1) + ' / ' + entry.totalInPost;
                    counterBadge.style.display = 'inline-block';
                } else {
                    counterBadge.style.display = 'none';
                }
            }

            // Only relocate right-sidebar DOM if we crossed into a different post!
            if (originalPostNode !== postNode) {
                restoreOriginalPost();

                currentPostId = postNode.getAttribute('data-post-id') || postNode.dataset.postId;
                originalPostNode = postNode;

                var head = postNode.querySelector('.feed-post-header');
                var body = postNode.querySelector('.feed-post-body');
                var stats = postNode.querySelector('.feed-post-stats');
                var actions = postNode.querySelector('.feed-post-actions');
                var comments = postNode.querySelector('.feed-post-comments');

                if (head) mediaDetails.appendChild(head);

                if (typeof window.refreshLiveTimes === 'function') {
                    window.refreshLiveTimes(mediaDetails);
                }

                if (body) mediaDetails.appendChild(body);
                if (stats) mediaDetails.appendChild(stats);
                if (actions) mediaDetails.appendChild(actions);
                if (comments) mediaDetails.appendChild(comments);

                mediaDetails.setAttribute('data-post-id', currentPostId);
                ['data-update-url', 'data-delete-url', 'data-privacy', 'data-like-url', 'data-likes-data-url', 'data-comments-url', 'data-comment-store-url', 'data-comment-action-url', 'data-comment-reactions-url', 'data-user-reaction', 'data-reaction-counts'].forEach(function (attr) {
                    if (postNode.hasAttribute(attr)) {
                        mediaDetails.setAttribute(attr, postNode.getAttribute(attr));
                    }
                });
            } else {
                stopStageVideo();
            }

            // Render Left Stage Media
            if (entry.type === 'video') {
                var feedVid = postNode.querySelector('.feed-post-media-item video');
                if (feedVid) feedVid.pause();
                mediaStage.innerHTML = '<video src="' + entry.url + '" controls controlsList="nodownload" autoplay class="img-fluid shadow" style="max-height: 100%; background: #000;"></video>';
            } else {
                mediaStage.innerHTML = '<img src="' + entry.url + '" class="img-fluid shadow" style="max-height: 100%; object-fit: contain;">';
            }
        }

        if (feedList) {
            feedList.addEventListener('click', function (e) {
                // Works even when clicking the "+2" overlay span inside the 4th tile
                var tile = e.target.closest('.feed-post-media-item');
                if (!tile) return;

                e.preventDefault();
                var post = tile.closest('.feed-post');
                if (!post) return;

                var clickedIndex = parseInt(tile.getAttribute('data-media-index'), 10) || 0;
                rebuildMediaQueue();

                var targetQueueIdx = flatMediaQueue.findIndex(function (item) {
                    return item.postNode === post && item.indexInPost === clickedIndex;
                });

                if (targetQueueIdx !== -1) {
                    if (isExpanded) setExpandedState(false);
                    renderQueueItem(targetQueueIdx);
                    var bsModal = bootstrap.Modal.getOrCreateInstance(mediaModalEl);
                    bsModal.show();
                }
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function (e) {
                e.preventDefault();
                if (activeQueueIndex > 0) renderQueueItem(activeQueueIndex - 1);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function (e) {
                e.preventDefault();
                if (activeQueueIndex >= 0 && activeQueueIndex < flatMediaQueue.length - 1) {
                    renderQueueItem(activeQueueIndex + 1);
                }
            });
        }

        // Keyboard Left/Right Arrow Navigation inside Preview Modal
        document.addEventListener('keydown', function (e) {
            if (!mediaModalEl.classList.contains('show')) return;
            if (e.target.matches('input, textarea')) return; // Ignore when typing comments

            if (e.key === 'ArrowLeft' && activeQueueIndex > 0) {
                e.preventDefault();
                renderQueueItem(activeQueueIndex - 1);
            } else if (e.key === 'ArrowRight' && activeQueueIndex < flatMediaQueue.length - 1) {
                e.preventDefault();
                renderQueueItem(activeQueueIndex + 1);
            }
        });

        if (expandBtn) {
            expandBtn.addEventListener('click', function (e) {
                e.preventDefault();
                setExpandedState(!isExpanded);
            });
        }

        mediaModalEl.addEventListener('hidden.bs.modal', function () {
            restoreOriginalPost();
            currentPostId = null;
            originalPostNode = null;
            activeQueueIndex = -1;
            if (counterBadge) counterBadge.style.display = 'none';
            if (isExpanded) setExpandedState(false);
            if (typeof window.applySeeMoreToPosts === 'function' && feedList) {
                window.applySeeMoreToPosts(feedList);
            }
        });
    }

    /* ======================================================================
        REACTIONS & LIKES MODAL (Desktop, Mobile, Preview Sync)
       ====================================================================== */
    function initPostReactions() {
        var REACTIONS = {
            like:  { label: 'Like',  cls: 'is-reaction-like' },
            love:  { label: 'Love',  cls: 'is-reaction-love' },
            haha:  { label: 'Haha',  cls: 'is-reaction-haha' },
            wow:   { label: 'Wow',   cls: 'is-reaction-wow' },
            sad:   { label: 'Sad',   cls: 'is-reaction-sad' },
            angry: { label: 'Angry', cls: 'is-reaction-angry' }
        };
        var REACTION_KEYS = Object.keys(REACTIONS);
        var ALL_REACTION_CLASSES = REACTION_KEYS.map(function (k) { return REACTIONS[k].cls; });

        var activeBtn = null;
        var activePost = null;
        var hoverOpenTimer = null;
        var hoverCloseTimer = null;
        var touchHoldTimer = null;
        var longPressActive = false;
        var touchStartPos = { x: 0, y: 0 };
        var inflightControllers = {};

        // Build Single Global Reaction Dock in document.body (Never clipped by modals)
        var dock = document.getElementById('global-reaction-dock');
        if (!dock) {
            dock = document.createElement('div');
            dock.id = 'global-reaction-dock';
            dock.className = 'feed-post-reaction-dock';
            dock.setAttribute('role', 'toolbar');
            dock.setAttribute('aria-label', 'Reactions');

            REACTION_KEYS.forEach(function (type) {
                var r = REACTIONS[type];
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'feed-post-reaction-dock-button';
                b.setAttribute('data-reaction-pick', type);
                b.setAttribute('aria-label', r.label);
                b.innerHTML = '<span class="feed-reaction-icon feed-reaction-icon-' + type + ' feed-reaction-icon-dock"></span><span class="feed-post-reaction-dock-label">' + r.label + '</span>';
                dock.appendChild(b);
            });
            document.body.appendChild(dock);
        }

        function positionDock(btn) {
            if (!btn) return;
            var rect = btn.getBoundingClientRect();
            var dockWidth = dock.offsetWidth || 292;
            var dockHeight = dock.offsetHeight || 54;

            var left = rect.left + (rect.width / 2) - (dockWidth / 2);
            left = Math.max(10, Math.min(left, window.innerWidth - dockWidth - 10));

            var top = rect.top - dockHeight - 10;
            if (top < 12) {
                top = rect.bottom + 10;
            }

            dock.style.left = Math.round(left) + 'px';
            dock.style.top = Math.round(top) + 'px';
        }

        function showDock(btn) {
            clearTimeout(hoverCloseTimer);
            activeBtn = btn;
            activePost = btn.closest('.feed-post');
            positionDock(btn);
            dock.classList.add('is-visible');
        }

        function hideDock() {
            clearTimeout(hoverOpenTimer);
            clearTimeout(hoverCloseTimer);
            dock.classList.remove('is-visible');
            dock.querySelectorAll('.feed-post-reaction-dock-button.is-active').forEach(function (el) {
                el.classList.remove('is-active');
            });
            activeBtn = null;
            activePost = null;
        }

        function getPostContainers(postId) {
            return Array.from(document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]'));
            // return Array.from(document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]'));
        }

        function parseCountsMap(postEl) {
            try {
                var raw = postEl.getAttribute('data-reaction-counts');
                var parsed = raw ? JSON.parse(raw) : {};
                return (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? Object.assign({}, parsed) : {};
            } catch (e) {
                return {};
            }
        }

        function computeTopReactions(countsMap) {
            return Object.keys(countsMap)
                .filter(function (k) { return countsMap[k] > 0 && REACTIONS[k]; })
                .sort(function (a, b) { return countsMap[b] - countsMap[a]; })
                .slice(0, 3);
        }

        function renderPostReactionState(postId, userReaction, likesCount, topReactions, countsMap) {
            var containers = getPostContainers(postId);
            var safeCount = Math.max(0, parseInt(likesCount, 10) || 0);
            var rMeta = (userReaction && REACTIONS[userReaction]) ? REACTIONS[userReaction] : null;

            containers.forEach(function (container) {
                container.setAttribute('data-user-reaction', userReaction || '');
                if (countsMap) {
                    container.setAttribute('data-reaction-counts', JSON.stringify(countsMap));
                }

                // Update Like Button
                var likeBtn = container.querySelector('[data-action="like"]');
                if (likeBtn) {
                    likeBtn.classList.remove.apply(likeBtn.classList, ['is-liked'].concat(ALL_REACTION_CLASSES));
                    var iconSpan = likeBtn.querySelector('.js-like-icon');
                    var labelSpan = likeBtn.querySelector('.js-like-label');

                    if (rMeta) {
                        likeBtn.classList.add('is-liked', rMeta.cls);
                        likeBtn.setAttribute('aria-pressed', 'true');
                        if (iconSpan) iconSpan.innerHTML = '<span class="feed-reaction-icon feed-reaction-icon-' + userReaction + ' feed-reaction-icon-btn"></span>';
                        if (labelSpan) labelSpan.textContent = rMeta.label;
                    } else {
                        likeBtn.setAttribute('aria-pressed', 'false');
                        if (iconSpan) iconSpan.innerHTML = '<i class="far fa-thumbs-up"></i>';
                        if (labelSpan) labelSpan.textContent = 'Like';
                    }
                }

                // Update Stats Summary & Top-3 Stack
                var summaryBtn = container.querySelector('.feed-post-reactions-summary');
                var stackEl = container.querySelector('.feed-post-reaction-stack');
                var counterEl = container.querySelector('.js-like-count');

                if (counterEl) {
                    counterEl.setAttribute('data-count', safeCount);
                    counterEl.textContent = safeCount;
                }

                if (summaryBtn) {
                    summaryBtn.setAttribute('data-count', safeCount);
                }

                if (stackEl) {
                    var badgesToRender = (safeCount > 0 && topReactions && topReactions.length) ? topReactions : (safeCount > 0 ? ['like'] : []);
                    stackEl.innerHTML = badgesToRender.map(function (rType) {
                        var m = REACTIONS[rType];
                        return m ? '<span class="feed-post-reaction-badge" title="' + m.label + '"><span class="feed-reaction-icon feed-reaction-icon-' + rType + '"></span></span>' : '';
                    }).join('');
                }
            });
        }

        function submitReaction(postEl, targetReaction) {
            if (!postEl) return;
            var postId = postEl.getAttribute('data-post-id') || postEl.dataset.postId;
            var likeUrl = postEl.getAttribute('data-like-url');
            if (!likeUrl || likeUrl === 'undefined') {
                var orig = document.getElementById('post-' + postId);
                if (orig) likeUrl = orig.getAttribute('data-like-url');
            }
            if (!postId || !likeUrl) return;

            // Snapshot previous state for rollback on network failure
            var prevReaction = postEl.getAttribute('data-user-reaction') || '';
            var counterEl = postEl.querySelector('.js-like-count');
            var prevCount = counterEl ? (parseInt(counterEl.dataset.count, 10) || 0) : 0;
            var prevCountsMap = parseCountsMap(postEl);
            var prevTopReactions = computeTopReactions(prevCountsMap);

            // Optimistic calculation (handles Add, Switch, and Remove cleanly)
            var nextCountsMap = Object.assign({}, prevCountsMap);
            if (prevReaction && nextCountsMap[prevReaction]) {
                nextCountsMap[prevReaction] = Math.max(0, nextCountsMap[prevReaction] - 1);
                if (nextCountsMap[prevReaction] === 0) delete nextCountsMap[prevReaction];
            }

            var nextReaction = (targetReaction && targetReaction !== 'remove') ? targetReaction : '';
            if (nextReaction) {
                nextCountsMap[nextReaction] = (nextCountsMap[nextReaction] || 0) + 1;
            }

            var nextCount = prevCount;
            if (!prevReaction && nextReaction) {
                nextCount = prevCount + 1;
            } else if (prevReaction && !nextReaction) {
                nextCount = Math.max(0, prevCount - 1);
            }

            var nextTopReactions = computeTopReactions(nextCountsMap);
            renderPostReactionState(postId, nextReaction, nextCount, nextTopReactions, nextCountsMap);

            // Abort any previous in-flight request for this post (Race Condition Prevention)
            if (inflightControllers[postId]) {
                inflightControllers[postId].abort();
            }
            var controller = new AbortController();
            inflightControllers[postId] = controller;

            fetch(likeUrl, {
                method: 'POST',
                signal: controller.signal,
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    post_id: postId,
                    reaction: nextReaction || 'remove'
                })
            })
            .then(function (res) {
                if (!res.ok) throw new Error('http');
                return res.json();
            })
            .then(function (data) {
                delete inflightControllers[postId];
                if (data && data.status === 200) {
                    renderPostReactionState(
                        postId,
                        data.user_reaction || '',
                        data.likes_count,
                        data.top_reactions || [],
                        data.reaction_counts || {}
                    );
                }
            })
            .catch(function (err) {
                if (err.name === 'AbortError') return;
                delete inflightControllers[postId];
                // Automatic Rollback on Error
                renderPostReactionState(postId, prevReaction, prevCount, prevTopReactions, prevCountsMap);
                window.showToastMessage('error', 'Could not update reaction. Please check your connection.');
            });
        }

        // 2. Desktop Hover Events for Reaction Dock
        document.body.addEventListener('mouseover', function (e) {
            var likeBtn = e.target.closest('[data-action="like"]');
            if (likeBtn) {
                clearTimeout(hoverCloseTimer);
                if (!dock.classList.contains('is-visible') || activeBtn !== likeBtn) {
                    clearTimeout(hoverOpenTimer);
                    hoverOpenTimer = setTimeout(function () {
                        showDock(likeBtn);
                    }, 320);
                }
                return;
            }
            if (e.target.closest('#global-reaction-dock')) {
                clearTimeout(hoverCloseTimer);
            }
        });

        document.body.addEventListener('mouseout', function (e) {
            var likeBtn = e.target.closest('[data-action="like"]');
            var inDock = e.target.closest('#global-reaction-dock');
            if (likeBtn || inDock) {
                clearTimeout(hoverOpenTimer);
                clearTimeout(hoverCloseTimer);
                hoverCloseTimer = setTimeout(function () {
                    hideDock();
                }, 280);
            }
        });

        // 3. Mobile Touch Long-Press & Drag-to-Select Support
        document.body.addEventListener('touchstart', function (e) {
            var likeBtn = e.target.closest('[data-action="like"]');
            if (!likeBtn) {
                if (dock.classList.contains('is-visible') && !e.target.closest('#global-reaction-dock')) {
                    hideDock();
                }
                return;
            }

            var touch = e.touches[0];
            touchStartPos = { x: touch.clientX, y: touch.clientY };
            longPressActive = false;

            clearTimeout(touchHoldTimer);
            touchHoldTimer = setTimeout(function () {
                longPressActive = true;
                if (navigator.vibrate) {
                    try { navigator.vibrate(15); } catch (err) {}
                }
                showDock(likeBtn);
            }, 380);
        }, { passive: true });

        document.body.addEventListener('touchmove', function (e) {
            if (!touchHoldTimer && !longPressActive) return;
            var touch = e.touches[0];
            if (!touch) return;

            var dx = Math.abs(touch.clientX - touchStartPos.x);
            var dy = Math.abs(touch.clientY - touchStartPos.y);

            // Cancel long-press if user is scrolling the feed
            if (!longPressActive && (dx > 10 || dy > 10)) {
                clearTimeout(touchHoldTimer);
                touchHoldTimer = null;
                return;
            }

            // If dock is open during touch-drag, highlight emoji under finger
            if (longPressActive && dock.classList.contains('is-visible')) {
                var hoveredEl = document.elementFromPoint(touch.clientX, touch.clientY);
                var pickBtn = hoveredEl ? hoveredEl.closest('[data-reaction-pick]') : null;
                dock.querySelectorAll('.feed-post-reaction-dock-button').forEach(function (b) {
                    b.classList.toggle('is-active', b === pickBtn);
                });
            }
        }, { passive: true });

        document.body.addEventListener('touchend', function (e) {
            clearTimeout(touchHoldTimer);
            touchHoldTimer = null;

            if (longPressActive) {
                var activePick = dock.querySelector('.feed-post-reaction-dock-button.is-active');
                if (activePick && activePost) {
                    e.preventDefault();
                    var pickedType = activePick.getAttribute('data-reaction-pick');
                    var targetPost = activePost;
                    hideDock();
                    submitReaction(targetPost, pickedType);
                }
            }
        });

        // Prevent context menu on long press over Like button
        document.body.addEventListener('contextmenu', function (e) {
            if (e.target.closest('[data-action="like"]') || e.target.closest('#global-reaction-dock')) {
                e.preventDefault();
            }
        });

        // 4. Click Handling: Main Like Button & Dock Reaction Buttons
        document.body.addEventListener('click', function (e) {
            // A. User clicked a specific reaction inside the floating dock
            var pickBtn = e.target.closest('[data-reaction-pick]');
            if (pickBtn) {
                e.preventDefault();
                e.stopPropagation();
                var chosenType = pickBtn.getAttribute('data-reaction-pick');
                var postToReact = activePost;
                hideDock();
                if (postToReact) {
                    submitReaction(postToReact, chosenType);
                }
                return;
            }

            // B. User clicked the main Like button
            var likeBtn = e.target.closest('[data-action="like"]');
            if (likeBtn) {
                e.preventDefault();
                if (longPressActive) {
                    longPressActive = false;
                    return;
                }
                clearTimeout(hoverOpenTimer);
                hideDock();

                var postEl = likeBtn.closest('.feed-post');
                if (!postEl) return;

                var currentReaction = postEl.getAttribute('data-user-reaction') || '';
                var nextReaction = currentReaction ? 'remove' : 'like';
                submitReaction(postEl, nextReaction);
                return;
            }

            // C. User clicked the Reactions Summary Counter to open Likes List Modal
            var summaryBtn = e.target.closest('[data-action="show-likes"]');
            if (summaryBtn) {
                e.preventDefault();
                var postCard = summaryBtn.closest('.feed-post');
                if (!postCard) return;
                var countEl = summaryBtn.querySelector('.js-like-count');
                var countVal = countEl ? (parseInt(countEl.dataset.count, 10) || 0) : 0;
                if (countVal <= 0) return;

                openLikesListModal(postCard);
                return;
            }

            var commentReactionCount = e.target.closest('[data-comment-reaction-count]');
            if (commentReactionCount) {
                e.preventDefault();
                var commentPost = commentReactionCount.closest('[data-post-id]');
                var reactionDataUrl = commentReactionCount.dataset.commentReactionsUrl;
                if (commentPost && reactionDataUrl) {
                    openLikesListModal(commentPost, reactionDataUrl);
                }
                return;
            }

            if (dock.classList.contains('is-visible') && !e.target.closest('#global-reaction-dock')) {
                hideDock();
            }
        });

        window.addEventListener('scroll', function () {
            if (dock.classList.contains('is-visible')) hideDock();
        }, { passive: true, capture: true });
        window.addEventListener('resize', hideDock);

        // 5. Likes List Modal with Separated Reaction Tabs & Stacked Modal Support
        var likesModalEl = document.getElementById('postLikesModal');
        var likesTabsEl = document.getElementById('postLikesTabs');
        var likesBodyEl = document.getElementById('postLikesBody');
        var cachedModalUsers = [];

        function escapeHtml(str) {
            var div = document.createElement('div');
            div.textContent = str || '';
            return div.innerHTML;
        }

        function renderLikesUsersList(filterType) {
            if (!likesBodyEl) return;
            var filtered = filterType === 'all'
                ? cachedModalUsers
                : cachedModalUsers.filter(function (u) { return u.reaction === filterType; });

            if (!filtered.length) {
                likesBodyEl.innerHTML = '<p class="text-center text-muted my-4">No reactions in this category.</p>';
                return;
            }

            likesBodyEl.innerHTML = filtered.map(function (u) {
                var rMeta = REACTIONS[u.reaction] || REACTIONS.like;
                var actionHtml = u.is_self
                    ? '<span class="badge rounded-pill bg-secondary-subtle text-secondary px-3 py-1">You</span>'
                    : '<button type="button" class="people-suggestions-follow" data-follow="' + u.id + '">' + (u.is_following ? 'Following' : 'Follow') + '</button>';

                return '<div class="likes-user-row">' +
                    '<div class="likes-avatar-wrap">' +
                        '<img src="' + escapeHtml(u.avatar) + '" alt="" class="user-avatar avatar-md" loading="lazy">' +
                        '<span class="likes-avatar-badge" title="' + rMeta.label + '"><span class="feed-reaction-icon feed-reaction-icon-' + u.reaction + '"></span></span>' +
                    '</div>' +
                    '<div class="likes-user-info">' +
                        '<span class="likes-user-name">' + escapeHtml(u.name) + '</span>' +
                        (u.username ? '<small class="likes-user-handle">@' + escapeHtml(u.username) + '</small>' : '') +
                    '</div>' +
                    actionHtml +
                '</div>';
            }).join('');
        }

        function openLikesListModal(postEl, reactionDataUrl) {
            if (!likesModalEl || !likesTabsEl || !likesBodyEl) return;

            var postId = postEl.getAttribute('data-post-id') || postEl.dataset.postId;
            var dataUrl = reactionDataUrl || postEl.getAttribute('data-likes-data-url');
            if (!dataUrl || dataUrl === 'undefined') {
                var orig = document.getElementById('post-' + postId);
                if (orig) dataUrl = orig.getAttribute('data-likes-data-url');
            }
            if (!dataUrl) return;

            likesTabsEl.innerHTML = '<button type="button" class="likes-tab is-active">All</button>';
            likesBodyEl.innerHTML = '<div class="d-flex justify-content-center align-items-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';

            var bsLikesModal = bootstrap.Modal.getOrCreateInstance(likesModalEl);
            bsLikesModal.show();

            // Ensure backdrop stacks cleanly if opened on top of #feedMediaModal
            setTimeout(function () {
                var backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].classList.add('likes-modal-backdrop');
                }
            }, 20);

            fetch(dataUrl, {
                method: 'GET',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) {
                if (!res.ok) throw new Error('http');
                return res.json();
            })
            .then(function (data) {
                cachedModalUsers = data.users || [];
                var counts = data.counts || {};
                var total = data.total || cachedModalUsers.length;

                var tabsHtml = '<button type="button" class="likes-tab is-active" data-likes-tab="all">All <span>' + total + '</span></button>';
                Object.keys(counts).forEach(function (rType) {
                    if (counts[rType] > 0 && REACTIONS[rType]) {
                        tabsHtml += '<button type="button" class="likes-tab" data-likes-tab="' + rType + '">' +
                            '<span class="feed-reaction-icon feed-reaction-icon-' + rType + '"></span> <span>' + counts[rType] + '</span>' +
                        '</button>';
                    }
                });
                likesTabsEl.innerHTML = tabsHtml;
                renderLikesUsersList('all');
            })
            .catch(function () {
                likesBodyEl.innerHTML = '<p class="text-center text-danger my-4">Could not load reactions list. Please try again.</p>';
            });
        }

        if (likesTabsEl) {
            likesTabsEl.addEventListener('click', function (e) {
                var tabBtn = e.target.closest('[data-likes-tab]');
                if (!tabBtn) return;
                likesTabsEl.querySelectorAll('.likes-tab').forEach(function (t) {
                    t.classList.toggle('is-active', t === tabBtn);
                });
                renderLikesUsersList(tabBtn.getAttribute('data-likes-tab'));
            });
        }

        // Preserve Media Preview Modal scroll lock when closing stacked Likes Modal
        if (likesModalEl) {
            likesModalEl.addEventListener('hidden.bs.modal', function () {
                var mediaModalEl = document.getElementById('feedMediaModal');
                if (mediaModalEl && mediaModalEl.classList.contains('show')) {
                    document.body.classList.add('modal-open');
                }
            });
        }
    }
    
    
    //   FEED VIDEO: only one video plays at a time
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
    function initLiveTimestamps() {
        var timerId = null;
        var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        function formatRelative(date, nowMs) {
            var diffSec = Math.floor((nowMs - date.getTime()) / 1000);

            if (diffSec < 60) {
                return { text: 'Just now', nextMs: (60 - Math.max(0, diffSec)) * 1000 };
            }
            if (diffSec < 3600) {
                return { text: Math.floor(diffSec / 60) + 'm', nextMs: (60 - (diffSec % 60)) * 1000 };
            }
            if (diffSec < 86400) {
                return { text: Math.floor(diffSec / 3600) + 'h', nextMs: (3600 - (diffSec % 3600)) * 1000 };
            }
            if (diffSec < 604800) {
                return { text: Math.floor(diffSec / 86400) + 'd', nextMs: (86400 - (diffSec % 86400)) * 1000 };
            }

            var sameYear = date.getFullYear() === new Date(nowMs).getFullYear();
            var label = date.getDate() + ' ' + MONTHS[date.getMonth()] + (sameYear ? '' : ' ' + date.getFullYear());
            return { text: label, nextMs: null };
        }

        function formatFullLocal(date) {
            try {
                return date.toLocaleString(undefined, {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit'
                });
            } catch (e) {
                return '';
            }
        }

        function syncElements(scope) {
            var root = scope || document;
            var nodes = root.querySelectorAll('time[data-live-time]');
            var nowMs = Date.now();
            var soonestMs = null;

            nodes.forEach(function (el) {
                var iso = el.getAttribute('datetime');
                if (!iso) { return; }

                var ts = Date.parse(iso);
                if (isNaN(ts)) { return; }

                var date = new Date(ts);
                var result = formatRelative(date, nowMs);

                if (el.textContent !== result.text) {
                    el.textContent = result.text;
                }

                if (el.dataset.localTitled !== '1') {
                    var localTitle = formatFullLocal(date);
                    if (localTitle) { el.title = localTitle; }
                    el.dataset.localTitled = '1';
                }

                if (result.nextMs !== null) {
                    var delay = Math.max(1000, result.nextMs + 200);
                    if (soonestMs === null || delay < soonestMs) {
                        soonestMs = delay;
                    }
                }
            });

            return soonestMs;
        }

        function schedule(delayMs) {
            if (timerId) {
                clearTimeout(timerId);
                timerId = null;
            }
            if (document.hidden || delayMs === null) { return; }

            // 1 hour cap to avoid long-idle timer drift
            timerId = setTimeout(tick, Math.min(delayMs, 3600000));
        }

        function tick() {
            var nextDelay = syncElements(document);
            schedule(nextDelay);
        }

        window.refreshLiveTimes = function (scope) {
            if (scope) { syncElements(scope); }
            tick();
        };

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                if (timerId) { clearTimeout(timerId); timerId = null; }
            } else {
                tick();
            }
        });

        tick();
    }
    
    // INITITIALIZATIONS
    initCommon();
    initTheme();
    initSession();
    initStories();
    initCreatePost();
    initFeed();
    initPDFPreviews();
    initInlineEdit();
    initDeletePost();
    initVideo();
    initMediaModal();
    initPostReactions();
    initAutoCharCounters();
    initLiveTimestamps();
})();