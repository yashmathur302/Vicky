(function (window) {
    'use strict';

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
        var commentsBatchSize = 10;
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
        //             var more = text.parentNode.querySelector('.feed-post-see-more');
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
                window.initPDFPreviews();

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
                    'X-CSRF-TOKEN': window.csrfToken(),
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
                var input = form.querySelector('[name="content"]');
                if (input) {
                    input.value = '';
                    input.style.height = ''; // back to one line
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
            var input = form.querySelector('[name="content"]');
            if (input) { input.focus(); }
        }

        // Writes comment text into el, turning URLs into clickable links (same pattern as post captions)
        var commentUrlPattern = /(https?:\/\/[^\s]+|(?:www\.)?[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}[^\s]*)/gi;
        function setCommentText(el, value) {
            el.textContent = '';
            value = value || '';
            var lastIndex = 0;
            var match;
            commentUrlPattern.lastIndex = 0;

            while ((match = commentUrlPattern.exec(value)) !== null) {
                var url = match[0];
                // keep ending punctuation like "." or ")" out of the link
                var trailing = url.match(/[.,!?;:)\]'"]+$/);
                if (trailing) { url = url.slice(0, -trailing[0].length); }
                if (!url) { continue; }

                if (match.index > lastIndex) {
                    el.appendChild(document.createTextNode(value.slice(lastIndex, match.index)));
                }

                var link = document.createElement('a');
                link.href = /^https?:\/\//i.test(url) ? url : 'https://' + url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'text-primary text-decoration-none';
                link.textContent = url;
                el.appendChild(link);

                lastIndex = match.index + url.length;
            }

            if (lastIndex < value.length) {
                el.appendChild(document.createTextNode(value.slice(lastIndex)));
            }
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
                        time_iso: reply.time_iso,
                        is_edited: reply.is_edited,
                        is_owner: reply.is_owner,
                        can_delete: reply.can_delete,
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
            // the server sends the first replies only; replies_count is the total
            var replyTotal = Math.max(Number(comment.replies_count) || 0, commentReplies.length);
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
            setCommentText(text, comment.content);
            bubble.appendChild(author);
            bubble.appendChild(text);
            content.appendChild(bubble);

            var time = document.createElement('small');
            time.className = 'feed-post-comment-time';
            if (comment.time_iso) {
                // updated every minute by live-time.js
                var liveTime = document.createElement('time');
                liveTime.setAttribute('datetime', comment.time_iso);
                liveTime.setAttribute('data-live-time', 'ago');
                liveTime.textContent = comment.time;
                time.appendChild(liveTime);
            } else {
                time.textContent = comment.time;
            }
            if (comment.is_edited) {
                var editedTag = document.createElement('span');
                editedTag.className = 'feed-post-comment-edited-tag';
                editedTag.title = 'This comment has been edited';
                editedTag.textContent = ' \u00B7 Edited';
                time.appendChild(editedTag);
            }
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
                    reactToggle.innerHTML = '<span class="reaction-icon reaction-icon-' + comment.user_reaction + ' reaction-icon-comment"></span>';
                } else {
                    var activeHeartIcon = document.createElement('i');
                    activeHeartIcon.className = 'fas fa-heart'; // filled = you reacted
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
                    badge.innerHTML = '<span class="reaction-icon reaction-icon-' + type + '"></span>';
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
                button.innerHTML = '<span class="reaction-icon reaction-icon-' + type + ' reaction-icon-comment-picker"></span>';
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
                // post owner can delete other users' comments on their post
                if (comment.can_delete) {
                    var ownerDeleteItem = addCommentButton(menu, 'Delete', 'data-comment-delete', comment.id);
                    ownerDeleteItem.className = 'feed-post-comment-menu-item feed-post-comment-menu-item-delete';
                    ownerDeleteItem.dataset.commentMenuItem = '';
                }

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
            if (replyTotal) {
                repliesControls = document.createElement('div');
                repliesControls.className = 'feed-post-comment-replies-controls';
                var repliesToggle = addCommentButton(
                    repliesControls,
                    'View all (' + replyTotal + ')',
                    'data-replies-toggle',
                    comment.id
                );
                repliesToggle.className = 'feed-post-comment-action feed-post-comment-replies-toggle';
                repliesToggle.dataset.replyCount = replyTotal;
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
                    '<textarea name="content" data-comment-content rows="1" placeholder="Write a reply..." aria-label="Write a reply" required></textarea>' +
                    '<button type="button" class="feed-post-comment-emoji-toggle" data-comment-emoji-toggle aria-label="Choose an emoji" title="Choose an emoji"><i class="far fa-smile"></i></button>' +
                    '<button type="submit" aria-label="Send reply" disabled><i class="fas fa-paper-plane"></i></button>' +
                '</div>' +
                '<small class="feed-post-comment-error" data-comment-error hidden></small>';
            content.appendChild(replyForm);

            var replies = document.createElement('div');
            replies.className = 'feed-post-comment-replies';
            if (depth === 0) { replies.classList.add('feed-post-comment-replies-nested'); }
            replies.hidden = true;
            replies._replyData = commentReplies;
            replies._replyTotal = replyTotal;
            replies._replyOffset = commentReplies.length;
            replies._commentId = comment.id;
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
            if (typeof window.refreshLiveTimes === 'function') { window.refreshLiveTimes(replies); }
            if (end < replyData.length || replies._replyOffset < replies._replyTotal) {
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

        // "View more replies": show the replies we already have, then fetch the next ones from the backend
        function loadMoreReplies(replies, post, button) {
            if ((replies._visibleReplyCount || 0) < replies._replyData.length) {
                appendReplyBatch(replies, post, true);
                return;
            }
            if (replies._repliesLoading) { return; }

            var url = post.dataset.commentActionUrl.replace('__COMMENT_ID__', replies._commentId) +
                '/replies?offset=' + replies._replyOffset;
            replies._repliesLoading = true;
            button.disabled = true;

            commentRequest(url, 'GET').then(function (data) {
                var fetched = data.comments || [];
                var shownIds = {};
                replies._replyData.forEach(function (reply) { shownIds[reply.id] = true; });

                replies._replyOffset += fetched.length;
                // nothing came back: replies were deleted meanwhile, so stop asking
                replies._replyTotal = fetched.length ? data.replies_count : replies._replyOffset;
                // a reply added meanwhile can shift the list, so skip the ones already shown
                replies._replyData = replies._replyData.concat(fetched.filter(function (reply) {
                    return !shownIds[reply.id];
                }));

                if (replies._visibleReplyCount < replies._replyData.length) {
                    appendReplyBatch(replies, post, true);
                } else {
                    button.hidden = replies._replyOffset >= replies._replyTotal;
                }
            }).catch(function (err) {
                if (err.message !== 'auth') { window.showToastMessage('error', err.message); }
            }).finally(function () {
                replies._repliesLoading = false;
                button.disabled = false;
            });
        }

        function commentsPageUrl(post, params) {
            var url = post.dataset.commentsUrl;
            var query = Object.keys(params).map(function (key) {
                return encodeURIComponent(key) + '=' + encodeURIComponent(params[key]);
            }).join('&');
            return url + (url.indexOf('?') === -1 ? '?' : '&') + query;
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
            if (typeof window.refreshLiveTimes === 'function') { window.refreshLiveTimes(list); }
            var loadMore = post.querySelector('[data-comments-load-more]');
            var loadMoreWrap = post.querySelector('[data-comments-load-more-wrap]');
            var hasMore = !!post._commentsHasMore;
            if (loadMore) { loadMore.hidden = !hasMore; }
            if (loadMoreWrap) { loadMoreWrap.hidden = !hasMore; }
        }

        // "+" button: fetch the next 10 comments from the backend
        function loadMoreComments(post) {
            if (!post || !post._commentsHasMore || post._commentsLoadingMore) { return; }

            var loadMore = post.querySelector('[data-comments-load-more]');
            var error = post.querySelector('[data-comment-error]');
            post._commentsLoadingMore = true;
            if (loadMore) { loadMore.disabled = true; }

            commentRequest(commentsPageUrl(post, { before_id: post._commentsCursor }), 'GET').then(function (data) {
                var newComments = data.comments || [];
                var start = (post._commentsData || []).length;

                post._commentsData = (post._commentsData || []).concat(newComments);
                post._commentsHasMore = !!data.has_more;
                post._commentsCursor = data.next_cursor;
                appendCommentRange(post, start, post._commentsData.length, true);
                setCommentCount(post, data.comments_count);
            }).catch(function (err) {
                if (err.message !== 'auth' && error) {
                    error.textContent = err.message;
                    error.hidden = false;
                }
            }).finally(function () {
                post._commentsLoadingMore = false;
                if (loadMore) { loadMore.disabled = false; }
            });
        }

        // extraCount: room for comments added by other users (used by the poller)
        function loadComments(post, extraCount) {
            var box = post.querySelector('[data-comments-box]');
            var list = post.querySelector('[data-comments-list]');
            var error = post.querySelector('[data-comment-error]');
            if (!box || !list) { return Promise.resolve(); }

            if (error) { error.hidden = true; }
            var mainForm = mainComposer(post);
            // remember the open reply box (and its text) so it can be reopened after the reload
            var openReply = null;
            if (activeComposer && activeComposer.post === post && activeComposer.form !== mainForm) {
                var openReplyInput = activeComposer.form.querySelector('[name="content"]');
                openReply = {
                    parentId: activeComposer.form.dataset.parentId,
                    value: openReplyInput ? openReplyInput.value : '',
                    focused: openReplyInput && document.activeElement === openReplyInput
                };
            }
            // reload as many comments as are already shown (at least 10)
            var limit = Math.max(post._visibleMainCommentCount || 0, commentsBatchSize) + (extraCount || 0);
            limit = Math.min(limit, 100);

            // remember which reply threads are open so they stay open after the reload
            var openThreads = [];
            list.querySelectorAll('[data-replies-toggle][aria-expanded="true"]').forEach(function (btn) {
                openThreads.push(btn.getAttribute('data-replies-toggle'));
            });

            return commentRequest(commentsPageUrl(post, { limit: limit }), 'GET').then(function (data) {
                var comments = data.comments || [];

                post._commentsData = comments;
                post._commentsHasMore = !!data.has_more;
                post._commentsCursor = data.next_cursor;
                list.textContent = '';
                appendCommentRange(post, 0, comments.length, false);

                openThreads.forEach(function (commentId) {
                    var toggle = list.querySelector('[data-replies-toggle="' + commentId + '"]');
                    if (toggle) { toggle.click(); }
                });

                if (openReply) {
                    activeComposer = null; // the old reply form was removed with the list
                    var replyForm = list.querySelector('[data-comment-form][data-parent-id="' + openReply.parentId + '"]');
                    if (replyForm) {
                        replyForm.hidden = false;
                        activeComposer = { post: post, form: replyForm };
                        var replyInput = replyForm.querySelector('[name="content"]');
                        if (replyInput) {
                            replyInput.value = openReply.value;
                            updateCommentComposer(replyInput);
                            if (openReply.focused) { replyInput.focus(); }
                        }
                    }
                }

                setCommentCount(post, data.comments_count);
                box.dataset.loaded = '1';
            }).catch(function (err) {
                if (err.message !== 'auth' && error) {
                    error.textContent = err.message;
                    error.hidden = false;
                }
            });
        }

        // Used by the media preview modal to show comments by default
        window.loadPostComments = loadComments;

        /* ---------- Poll for comments posted by other users ---------- */
        var commentCountsUrl = list.dataset.commentCountsUrl;
        var commentPollMs = 15000;
        var commentPolling = false;

        // the element that currently holds the post's comments box (feed card or preview modal)
        function postWithCommentsBox(postId) {
            var nodes = document.querySelectorAll('.feed-post[data-post-id="' + postId + '"]');
            for (var i = 0; i < nodes.length; i++) {
                if (nodes[i].querySelector('[data-comments-box]')) { return nodes[i]; }
            }
            return null;
        }

        function shownCommentCount(post) {
            var label = post.querySelector('.js-comment-count');
            return label ? parseInt(label.textContent, 10) || 0 : 0;
        }

        // skip a reload while the user is typing a reply or editing a comment in this post
        function isUserBusyInComments(post) {
            if (post._commentsLoadingMore) { return true; }
            if (post.querySelector('[data-comment-edit-form]')) { return true; }
            if (activeComposer && activeComposer.post === post && activeComposer.form !== mainComposer(post)) { return true; }
            var replyInputs = post.querySelectorAll('[data-comments-list] [data-comment-form] [name="content"]');
            for (var i = 0; i < replyInputs.length; i++) {
                if (replyInputs[i].value.trim() !== '') { return true; }
            }
            return false;
        }

        function pollCommentCounts() {
            if (!commentCountsUrl || commentPolling || document.hidden) { return; }

            var ids = [];
            document.querySelectorAll('.feed-post[data-post-id]').forEach(function (node) {
                var id = node.getAttribute('data-post-id');
                if (id && ids.indexOf(id) === -1) { ids.push(id); }
            });
            if (!ids.length) { return; }

            var query = ids.slice(0, 100).map(function (id) {
                return 'ids[]=' + encodeURIComponent(id);
            }).join('&');

            commentPolling = true;
            commentRequest(commentCountsUrl + '?' + query, 'GET').then(function (data) {
                var counts = data.counts || {};
                Object.keys(counts).forEach(function (postId) {
                    var post = postWithCommentsBox(postId);
                    if (!post) { return; }

                    var newCount = counts[postId];
                    var oldCount = shownCommentCount(post);
                    if (newCount === oldCount) { return; }

                    var box = post.querySelector('[data-comments-box]');
                    if (box.hidden || box.dataset.loaded !== '1') {
                        // closed: just update the count, fetch fresh comments when opened
                        setCommentCount(post, newCount);
                        box.dataset.loaded = '0';
                        return;
                    }

                    if (isUserBusyInComments(post)) { return; } // try again on next poll
                    loadComments(post, Math.max(0, newCount - oldCount));
                });
            }).catch(function () {
                // ignore network errors, next poll will retry
            }).finally(function () {
                commentPolling = false;
            });
        }

        setInterval(pollCommentCounts, commentPollMs);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) { pollCommentCounts(); }
        });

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
                loadMoreReplies(replyThread, moreRepliesButton.closest('.feed-post'), moreRepliesButton);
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
                window.autoResizeTextarea(textarea, 180);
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
                            setCommentText(commentText, content);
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
                if (input.matches('textarea')) {
                    // grow into multiple lines as the user types
                    window.autoResizeTextarea(input, input.matches('[data-comment-edit-form] textarea') ? 180 : 150);
                }
            }
        });

        // Enter sends the comment/reply, Shift+Enter adds a new line
        document.body.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey || e.isComposing) { return; }
            var textarea = e.target.closest('[data-comment-form] textarea[data-comment-content]');
            if (!textarea) { return; }

            e.preventDefault();
            var form = textarea.closest('[data-comment-form]');
            var submitButton = form.querySelector('button[type="submit"]');
            if (submitButton && !submitButton.disabled) {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitButton);
                } else {
                    submitButton.click();
                }
            }
        });

        document.body.addEventListener('submit', function (e) {
            var form = e.target.closest('[data-comment-form]');
            if (!form) { return; }

            e.preventDefault();
            var post = form.closest('.feed-post');
            var input = form.querySelector('[name="content"]');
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
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['feed'] = { init: initFeed };
})(window);
