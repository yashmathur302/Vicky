(function (window) {
    'use strict';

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

        // Long format used by comments: "few seconds ago", "5 minutes ago", "2 hours ago"...
        function formatAgo(date, nowMs) {
            var diffSec = Math.max(0, Math.floor((nowMs - date.getTime()) / 1000));
            var units = [
                { name: 'year', sec: 31536000 },
                { name: 'month', sec: 2592000 },
                { name: 'week', sec: 604800 },
                { name: 'day', sec: 86400 },
                { name: 'hour', sec: 3600 },
                { name: 'minute', sec: 60 }
            ];

            if (diffSec < 60) {
                return { text: 'few seconds ago', nextMs: (60 - diffSec) * 1000 };
            }

            for (var i = 0; i < units.length; i++) {
                if (diffSec >= units[i].sec) {
                    var value = Math.floor(diffSec / units[i].sec);
                    return {
                        text: value + ' ' + units[i].name + (value === 1 ? '' : 's') + ' ago',
                        nextMs: (units[i].sec - (diffSec % units[i].sec)) * 1000
                    };
                }
            }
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
                var result = el.getAttribute('data-live-time') === 'ago'
                    ? formatAgo(date, nowMs)
                    : formatRelative(date, nowMs);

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
    
    

    window.TeachYou = window.TeachYou || {};
    window.TeachYou['liveTime'] = { init: initLiveTimestamps };
})(window);
