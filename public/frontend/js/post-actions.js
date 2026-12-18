(function (window) {
    'use strict';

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
                    'X-CSRF-TOKEN': window.csrfToken(),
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
                    '<small class="post-character-count feed-post-edit-character-count text-muted ms-auto">0 / ' + window.POST_MAX_CHARS + '</small>' +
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
                max: window.POST_MAX_CHARS,
                counterEl: countEl,
                manageError: false,
                bindFormSubmit: false,
                onChange: function (st) {
                    serverError = '';
                    window.autoResizeTextarea(textarea, 320);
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
                        'X-CSRF-TOKEN': window.csrfToken(),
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
                
                window.confirmGlobalDecision({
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
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['postActions'] = { init: function () { initInlineEdit(); initDeletePost(); } };
})(window);
