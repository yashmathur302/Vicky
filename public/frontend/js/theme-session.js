(function (window) {
    'use strict';

var body = document.body;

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
            token.value = window.csrfToken();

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
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['themeSession'] = { init: function () { initTheme(); initSession(); } };
})(window);
