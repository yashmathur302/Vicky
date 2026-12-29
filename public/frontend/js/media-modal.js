(function (window) {
    'use strict';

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
        var flatMediaQueue = [];
        var activeQueueIndex = -1;
        var isExpanded = false;
        var authorId = null;
        var olderCursor = null;
        var loadingOlder = false;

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

                // Queue only the clicked user's media posts
        function addPostToQueue(post) {
            var items = extractPostMediaItems(post);
            items.forEach(function (item, idx) {
                flatMediaQueue.push({
                    postNode: post,
                    url: item.url,
                    type: item.type,
                    indexInPost: idx,
                    totalInPost: items.length
                });
            });
            return items.length > 0;
        }

        function rebuildMediaQueue(clickedPost) {
            flatMediaQueue = [];
            loadingOlder = false;
            authorId = clickedPost.getAttribute('data-author-id');
            var posts = feedList.querySelectorAll('.feed-post[data-author-id="' + authorId + '"]');
            olderCursor = Array.from(posts).filter(addPostToQueue).length;
        }

        // Fetch this user's older media posts that the feed has not loaded yet
        function loadOlderPosts() {
            if (loadingOlder || olderCursor === null) return;
            loadingOlder = true;
            var queue = flatMediaQueue;

            fetch(feedList.dataset.url + '?user_id=' + authorId + '&cursor=' + olderCursor, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) {
                if (!res.ok) throw new Error('http');
                return res.json();
            })
            .then(function (data) {
                if (queue !== flatMediaQueue) return; // another post was opened meanwhile
                loadingOlder = false;
                olderCursor = data.next_cursor;

                var box = document.createElement('template');
                box.innerHTML = data.html;
                box.content.querySelectorAll('.feed-post').forEach(function (post) {
                    var known = queue.some(function (item) { return item.postNode.dataset.postId === post.dataset.postId; });
                    if (known) return;
                    // Inline edit needs the post in the feed
                    post.querySelectorAll('[data-action="edit-post"]').forEach(function (btn) { btn.remove(); });
                    addPostToQueue(post);
                });

                var atEnd = activeQueueIndex >= queue.length - 1;
                if (nextBtn) nextBtn.hidden = atEnd;
                if (atEnd) loadOlderPosts();
            })
            .catch(function () {
                if (queue === flatMediaQueue) loadingOlder = false;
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

        // comments paging state lives on the post element, so move it with the comments box
        var commentStateKeys = ['_commentsData', '_commentsHasMore', '_commentsCursor', '_visibleMainCommentCount'];
        function copyCommentState(from, to) {
            commentStateKeys.forEach(function (key) {
                to[key] = from[key];
            });
        }

        function restoreOriginalPost() {
            if (originalPostNode) {
                copyCommentState(mediaDetails, originalPostNode);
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
            if (prevBtn) prevBtn.hidden = queueIndex <= 0;
            if (nextBtn) nextBtn.hidden = queueIndex >= flatMediaQueue.length - 1;
            if (queueIndex >= flatMediaQueue.length - 2) loadOlderPosts();

            // Update Multi-Image Counter Badge (Only show when post has > 1 images)
            if (counterBadge) {
                if (entry.totalInPost > 1) {
                    counterBadge.textContent = (entry.indexInPost + 1) + ' / ' + entry.totalInPost;
                    counterBadge.hidden = false;
                } else {
                    counterBadge.hidden = true;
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

                copyCommentState(postNode, mediaDetails);

                // Show existing comments by default in preview
                if (comments) {
                    comments.hidden = false;
                    if (comments.dataset.loaded !== '1' && typeof window.loadPostComments === 'function') {
                        window.loadPostComments(mediaDetails);
                    }
                }
            } else {
                stopStageVideo();
            }

            // Render Left Stage Media
            if (entry.type === 'video') {
                var feedVid = postNode.querySelector('.feed-post-media-item video');
                if (feedVid) feedVid.pause();
                mediaStage.innerHTML = '<video src="' + entry.url + '" controls controlsList="nodownload" autoplay class="img-fluid shadow media-viewer-video"></video>';
            } else {
                mediaStage.innerHTML = '<img src="' + entry.url + '" class="img-fluid shadow media-viewer-image">';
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
                rebuildMediaQueue(post);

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
            if (counterBadge) counterBadge.hidden = true;
            if (isExpanded) setExpandedState(false);
            if (typeof window.applySeeMoreToPosts === 'function' && feedList) {
                window.applySeeMoreToPosts(feedList);
            }
        });
    }

    /* ======================================================================
        REACTIONS & LIKES MODAL (Desktop, Mobile, Preview Sync)
       ====================================================================== */
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['mediaModal'] = { init: initMediaModal };
})(window);
