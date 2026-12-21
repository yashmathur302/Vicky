(function (window) {
    'use strict';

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
            // Stays in JS: the height follows the text's scrollHeight at runtime.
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
                var moreBtn = text.parentNode.querySelector('.feed-post-see-more');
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
        initAutoCharCounters();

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
    
    window.csrfToken = csrfToken;
    window.POST_MAX_CHARS = POST_MAX_CHARS;
    window.autoResizeTextarea = autoResizeTextarea;
    window.getUnicodeCharCount = getUnicodeCharCount;

    initCommon();

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['common'] = { init: initCommon };
})(window);
