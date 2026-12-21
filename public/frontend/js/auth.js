$(function () {

    const GENERIC_ERROR = 'An error occurred. Please try again.';
    const REQUEST_TIMEOUT_MS = 60000;
    const FLASH_ALERT_MS = 8000;
    const PASSWORD_MIN = 8;
    const PASSWORD_MAX = 20;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json'
        },
        timeout: REQUEST_TIMEOUT_MS
    });

    //  Shared Helperss
    function formState($form) {
        const $button = $form.find('button[type="submit"]');
        return {
            $form: $form,
            $button: $button,
            $status: $form.find('.auth-status-message'),
            buttonHtml: $button.html()
        };
    }

    function setBusy(form, text) {
        form.$button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> ' + text);
    }
    function restoreButton(form) {
        form.$button.prop('disabled', false).html(form.buttonHtml);
    }

    // Messages Go in asc Texts
    function showStatus(form, type, message) {
      const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', locked: 'fa-ban' };
       const $alert = $('<div>', { class: 'alert app-alert p-2 small fw-bold mb-0 ' + (type === 'success' ? 'alert-success app-alert-success' : 'alert-danger app-alert-danger') })
      .append($('<i>', { class: 'fas ' + icons[type], 'aria-hidden': 'true' }), ' ', document.createTextNode(message));

        // Bootstrap's [hidden] rule is !important, so drop the attribute first
        // and let jQuery's inline display:none drive the slide.
        if (form.$status.prop('hidden')) {
            form.$status.hide().prop('hidden', false);
        }
        form.$status.empty().append($alert).slideDown();
        return $alert;
    }

    function errorMessage(xhr, textStatus) {
        const body = xhr.responseJSON || {};
    
    
        if (body.errors) return Object.values(body.errors)[0][0];
        if (body.message) return body.message;
         if (textStatus === 'timeout') return 'The server is taking too long to respond. Please try again.';
        if (xhr.status === 0) return 'Unable to reach the server. Check your internet connection and try again.';
        if (xhr.status === 429) return 'Too many requests. Please wait a moment and try again.';

        return GENERIC_ERROR;
    }

    // Time Formatter     
    function formatDuration(totalSeconds) {
        const parts = [
            [Math.floor(totalSeconds / 3600), 'hour'],
            [Math.floor((totalSeconds % 3600) / 60), 'minute'],
            [totalSeconds % 60, 'second']
        ]
            .filter(([amount]) => amount > 0)
            .map(([amount, unit]) => amount + ' ' + unit + (amount === 1 ? '' : 's'));

        return parts.length ? parts.join(' ') : '0 seconds';
    }

    //Counts Down
    function startLockout(form, seconds, message) {
        const endsAt = Date.now() + seconds * 1000;
        const $timeLeft = $('<span>');

         form.$button.prop('disabled', true).html('<i class="fas fa-lock" aria-hidden="true"></i> Locked');
        showStatus(form, 'locked', message + ' Try again in ').append($timeLeft, '.');
                const updateTimeLeft = function () {
            const secondsLeft = Math.ceil((endsAt - Date.now()) / 1000);

            if (secondsLeft <= 0) {
                clearInterval(timer);
                restoreButton(form);
                form.$status.slideUp();
                return;
            }

            $timeLeft.text(formatDuration(secondsLeft));
        };

        const timer = setInterval(updateTimeLeft, 1000);
        updateTimeLeft();
    }

    // re fresh csrf token to if old one is expired
    function refreshCsrfToken() {
        return $.ajax({ url: window.location.href, dataType: 'html', headers: { 'Accept': 'text/html' } })
            .then(function (html) {
                const token = $(new DOMParser().parseFromString(html, 'text/html'))
                    .find('meta[name="csrf-token"]').attr('content');

                if (!token) {
                    throw new Error('The refreshed page had no CSRF token.');
                }

                $('meta[name="csrf-token"]').attr('content', token);
                $('input[name="_token"]').val(token);
                $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } });
            });
    }

    function postForm(form, options) {
        setBusy(form, options.busyText);
        form.$status.slideUp();

        $.ajax({
            url: form.$form.attr('action'),
            type: 'POST',
            data: form.$form.serialize() + (options.extraData || ''),
            dataType: 'json'
        })
            .done(options.onSuccess)
            .fail(function (xhr, textStatus) {
                if (xhr.status === 419 && !options.isRetry) {
                    setBusy(form, 'Securing Connection...');
                    refreshCsrfToken()
                        .then(function () {
                            postForm(form, $.extend({}, options, { isRetry: true }));
                        })
                        .catch(function () {
                            window.location.reload();
                        });
                    return;
                }

                handleFailure(form, xhr, textStatus);
            });
    }

    function handleFailure(form, xhr, textStatus) {
        const body = xhr.responseJSON || {};
        const lockedSeconds = Number(body.locked_seconds);

        if (textStatus === 'parsererror') { 
             window.location.reload();
            return;
        }
        if (xhr.status === 419) {
                 showStatus(form, 'error', 'Your session has expired. Reloading the page...');
                setTimeout(function () { window.location.reload(); }, 2000);
                return;
        }
        if (xhr.status === 429 && lockedSeconds > 0) {
                startLockout(form, lockedSeconds, body.message || 'Too many attempts.');
                return;
        }

        showStatus(form, 'error', errorMessage(xhr, textStatus));

        // e.g. an expired reset link: the server says where to go next.
        if (body.redirect) {
            form.$button.html(form.buttonHtml);
             setTimeout(function () { window.location.href = body.redirect; }, 3000);
            return;
        }

        restoreButton(form);
    }

    function redirectAfterSuccess(form, doneText, delay) {
        return function (response) {
            form.$button.html(doneText + ' <i class="fas fa-check ms-2" aria-hidden="true"></i>');
            showStatus(form, 'success', response.message);

            setTimeout(function () {
                window.location.href = response.redirect;
            }, delay);
        };
    }

   //Password rules
    function newPasswordError(password, confirmation) {
        if (!password.trim() || !confirmation.trim()) {
           return 'Please fill in all required fields.';
        }

        if (password !== confirmation) {
              return 'The password confirmation does not match.';
        }

        const length = Array.from(password).length;
        const missing = [];

        if (length < PASSWORD_MIN) missing.push('at least ' + PASSWORD_MIN + ' characters');
        if (length > PASSWORD_MAX) missing.push('no more than ' + PASSWORD_MAX + ' characters');
         if (!/\p{Lu}/u.test(password))  missing.push('1 uppercase letter');
        if (!/\p{Ll}/u.test(password)) missing.push('1 lowercase letter');
        if (!/\p{N}/u.test(password)) missing.push('1 number');
        if (!/[\p{S}\p{P}]/u.test(password)) missing.push('1 special character');
        if (/\s/.test(password)) missing.push('no spaces');

        return missing.length ? 'Password must have: ' + missing.join(', ') + '.' : null;
    }

    function checkNewPassword(form) {
        const error = newPasswordError(
            form.$form.find('#password').val(),
            form.$form.find('#password_confirmation').val()
        );

        if (error) {
            showStatus(form, 'error', error);
        }

        return !error;
    }

    //page-wide behaviour

    // hide  or remove messagess 
    $('.auth-card > .app-alert-dismissible').each(function () {
         const alertEl = this;
            setTimeout(function () {
                if (alertEl.isConnected) {
                    bootstrap.Alert.getOrCreateInstance(alertEl).close();
                }
            }, FLASH_ALERT_MS);
    });

    $(document).on('click', '.auth-password-toggle', function () {
         const $input = $(this).closest('.auth-password-box').find('input');
        const show = $input.attr('type') === 'password';
         $input.attr('type', show ? 'text' : 'password');       
        $(this).find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
    });

    $(document).on('click', '#modalAcceptTermsBtn', function () {
        $('#terms').prop('checked', true);
    });

    // Forms
    const login = formState($('#loginForm'));
    login.$form.on('submit', function (e) {
         e.preventDefault();
        postForm(login, { busyText: 'Authenticating...', onSuccess: redirectAfterSuccess(login, 'Success', 1000) });
    });

    const register = formState($('#registerForm'));
    register.$form.on('submit', function (e) {
         e.preventDefault();
        if (!checkNewPassword(register)) return;
         postForm(register, { busyText: 'Creating Account...', onSuccess: redirectAfterSuccess(register, 'Registered', 1500) });
    });

    const forgotPassword = formState($('#forgotPasswordForm'));
    forgotPassword.$form.on('submit', function (e) {
        e.preventDefault();
        postForm(forgotPassword, { busyText: 'Sending Link...', onSuccess: redirectAfterSuccess(forgotPassword, 'Link Sent', 2000) });
    });
    // confirmimg logout from all devices
     const resetPassword = formState($('#resetPasswordForm'));
        function askAboutOtherDevices(callback) {
        window.confirmGlobalDecision({
            title: 'Terminate all active sessions?',
            text: 'Do you want to log out of all devices where your account is currently signed in?',
            icon: 'question',
            confirmText: '<i class="fas fa-sign-out-alt me-1"></i> Yes, sign out everywhere',
            denyText: '<i class="fas fa-key me-1"></i> No, update only',
            cancelText: 'Cancel',
            confirmColor: '#d33',
            denyColor: '#3085d6'
        },
        function () { callback(true); },
        function () { callback(false); });
    }

    function submitReset(signOutEverywhere) {
        resetPassword.$form.find('#logout_all_devices').val(signOutEverywhere ? '1' : '0');
        postForm(resetPassword, { busyText: 'Updating...', onSuccess: redirectAfterSuccess(resetPassword, 'Updated', 1500) });
    }

    resetPassword.$form.on('submit', function (e) {
        e.preventDefault();
        if (!checkNewPassword(resetPassword)) return;

        //Let the server rule  out an expired link or a Reused passwordd
        postForm(resetPassword, {
            busyText: 'Checking...',
             extraData: '&check_only=1',
            onSuccess: function () {
                 restoreButton(resetPassword);
                 askAboutOtherDevices(submitReset);
            }
        });
    });

    const accountReport = formState($('#accountReportForm'));
    accountReport.$form.on('submit', function (e) { e.preventDefault();
        postForm(accountReport, { busyText: 'Submitting...', onSuccess: redirectAfterSuccess(accountReport, 'Reported', 3000) });
     });

});