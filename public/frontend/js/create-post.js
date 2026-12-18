(function (window) {
    'use strict';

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
                max: window.POST_MAX_CHARS,
                counterEl: document.getElementById('postCharCount'),
                manageError: false,
                bindFormSubmit: false,
                onChange: function (st) {
                    window.autoResizeTextarea(content, 220);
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
                    'X-CSRF-TOKEN': window.csrfToken(),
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
                        
                        if (typeof window.initPDFPreviews === 'function') {
                            window.initPDFPreviews();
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
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['createPost'] = { init: initCreatePost };
})(window);
