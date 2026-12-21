(function (window) {
    'use strict';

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

        // Build Single Global Reaction Picker in document.body (Never clipped by modals)
        var picker = document.getElementById('global-reaction-picker');
        if (!picker) {
            picker = document.createElement('div');
            picker.id = 'global-reaction-picker';
            picker.className = 'reaction-picker';
            picker.setAttribute('role', 'toolbar');
            picker.setAttribute('aria-label', 'Reactions');

            REACTION_KEYS.forEach(function (type) {
                var r = REACTIONS[type];
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'reaction-picker-button';
                b.setAttribute('data-reaction-pick', type);
                b.setAttribute('aria-label', r.label);
                b.innerHTML = '<span class="reaction-icon reaction-icon-' + type + ' reaction-icon-picker"></span><span class="reaction-picker-label">' + r.label + '</span>';
                picker.appendChild(b);
            });
            document.body.appendChild(picker);
        }

        function positionPicker(btn) {
            if (!btn) return;
            var rect = btn.getBoundingClientRect();
            var pickerWidth = picker.offsetWidth || 292;
            var pickerHeight = picker.offsetHeight || 54;

            var left = rect.left + (rect.width / 2) - (pickerWidth / 2);
            left = Math.max(10, Math.min(left, window.innerWidth - pickerWidth - 10));

            var top = rect.top - pickerHeight - 10;
            if (top < 12) {
                top = rect.bottom + 10;
            }

            // Stays in JS: the picker is placed at the pressed button's position.
            picker.style.left = Math.round(left) + 'px';
            picker.style.top = Math.round(top) + 'px';
        }

        function showPicker(btn) {
            clearTimeout(hoverCloseTimer);
            activeBtn = btn;
            activePost = btn.closest('.feed-post');
            positionPicker(btn);
            picker.classList.add('is-visible');
        }

        function hidePicker() {
            clearTimeout(hoverOpenTimer);
            clearTimeout(hoverCloseTimer);
            picker.classList.remove('is-visible');
            picker.querySelectorAll('.reaction-picker-button.is-active').forEach(function (el) {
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
                        if (iconSpan) iconSpan.innerHTML = '<span class="reaction-icon reaction-icon-' + userReaction + ' reaction-icon-button"></span>';
                        if (labelSpan) labelSpan.textContent = rMeta.label;
                    } else {
                        likeBtn.setAttribute('aria-pressed', 'false');
                        if (iconSpan) iconSpan.innerHTML = '<i class="far fa-thumbs-up"></i>';
                        if (labelSpan) labelSpan.textContent = 'Like';
                    }
                }

                // Update Stats Summary & Top-3 Stack
                var summaryBtn = container.querySelector('.feed-post-reactions-summary');
                var stackEl = container.querySelector('.reaction-stack');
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
                        return m ? '<span class="reaction-badge" title="' + m.label + '"><span class="reaction-icon reaction-icon-' + rType + '"></span></span>' : '';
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
                    'X-CSRF-TOKEN': window.csrfToken(),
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

        // 2. Desktop Hover Events for Reaction Picker
        document.body.addEventListener('mouseover', function (e) {
            var likeBtn = e.target.closest('[data-action="like"]');
            if (likeBtn) {
                clearTimeout(hoverCloseTimer);
                if (!picker.classList.contains('is-visible') || activeBtn !== likeBtn) {
                    clearTimeout(hoverOpenTimer);
                    hoverOpenTimer = setTimeout(function () {
                        showPicker(likeBtn);
                    }, 320);
                }
                return;
            }
            if (e.target.closest('#global-reaction-picker')) {
                clearTimeout(hoverCloseTimer);
            }
        });

        document.body.addEventListener('mouseout', function (e) {
            var likeBtn = e.target.closest('[data-action="like"]');
            var inPicker = e.target.closest('#global-reaction-picker');
            if (likeBtn || inPicker) {
                clearTimeout(hoverOpenTimer);
                clearTimeout(hoverCloseTimer);
                hoverCloseTimer = setTimeout(function () {
                    hidePicker();
                }, 280);
            }
        });

        // 3. Mobile Touch Long-Press & Drag-to-Select Support
        document.body.addEventListener('touchstart', function (e) {
            var likeBtn = e.target.closest('[data-action="like"]');
            if (!likeBtn) {
                if (picker.classList.contains('is-visible') && !e.target.closest('#global-reaction-picker')) {
                    hidePicker();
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
                showPicker(likeBtn);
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

            // If picker is open during touch-drag, highlight emoji under finger
            if (longPressActive && picker.classList.contains('is-visible')) {
                var hoveredEl = document.elementFromPoint(touch.clientX, touch.clientY);
                var pickBtn = hoveredEl ? hoveredEl.closest('[data-reaction-pick]') : null;
                picker.querySelectorAll('.reaction-picker-button').forEach(function (b) {
                    b.classList.toggle('is-active', b === pickBtn);
                });
            }
        }, { passive: true });

        document.body.addEventListener('touchend', function (e) {
            clearTimeout(touchHoldTimer);
            touchHoldTimer = null;

            if (longPressActive) {
                var activePick = picker.querySelector('.reaction-picker-button.is-active');
                if (activePick && activePost) {
                    e.preventDefault();
                    var pickedType = activePick.getAttribute('data-reaction-pick');
                    var targetPost = activePost;
                    hidePicker();
                    submitReaction(targetPost, pickedType);
                }
            }
        });

        // Prevent context menu on long press over Like button
        document.body.addEventListener('contextmenu', function (e) {
            if (e.target.closest('[data-action="like"]') || e.target.closest('#global-reaction-picker')) {
                e.preventDefault();
            }
        });

        // 4. Click Handling: Main Like Button & Picker Reaction Buttons
        document.body.addEventListener('click', function (e) {
            // A. User clicked a specific reaction inside the floating picker
            var pickBtn = e.target.closest('[data-reaction-pick]');
            if (pickBtn) {
                e.preventDefault();
                e.stopPropagation();
                var chosenType = pickBtn.getAttribute('data-reaction-pick');
                var postToReact = activePost;
                hidePicker();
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
                hidePicker();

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

            if (picker.classList.contains('is-visible') && !e.target.closest('#global-reaction-picker')) {
                hidePicker();
            }
        });

        window.addEventListener('scroll', function () {
            if (picker.classList.contains('is-visible')) hidePicker();
        }, { passive: true, capture: true });
        window.addEventListener('resize', hidePicker);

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
                        '<span class="reaction-badge likes-avatar-badge" title="' + rMeta.label + '"><span class="reaction-icon reaction-icon-' + u.reaction + '"></span></span>' +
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
                            '<span class="reaction-icon reaction-icon-' + rType + '"></span> <span>' + counts[rType] + '</span>' +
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
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['reactions'] = { init: initPostReactions };
})(window);
