// Values passed from the layout (see <meta name="csrf-token"> and <body data-*> in layouts/admin/app.blade.php)
const csrfToken = $('meta[name="csrf-token"]').attr('content');
const pageBody = $('body');

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    }
});

function showToastMessage(type, message) {
    Toast.fire({ icon: type, title: message });
}

// Session flash messages
let flashMessages = $('#flash-messages');
if (flashMessages.data('success')) {
    Toast.fire({ icon: 'success', title: flashMessages.data('success') });
}
if (flashMessages.data('error')) {
    Toast.fire({ icon: 'error', title: flashMessages.data('error') });
}

$(document).ready(function() {

    if ($.fn.dropify) {
        $('.dropify').dropify({
            error: {
                'fileSize': 'The file size is too big (2M max).',
                'imageFormat': 'The image format is not allowed (webp, png, jpg, jpeg).'
            }
        }).on('dropify.afterClear', function(event, element) {
            let inputName = $(element.element).attr('name');
            $('#remove_' + inputName).val(1);
        });
    }

    $(document).on('hidden.bs.modal', '.modal', function () {
        let modal = $(this);
        let form = modal.find('form');

        if (form.length) {
            form[0].reset();
        }

        modal.find('button[type="submit"]').prop('disabled', false).each(function() {
            let originalText = $(this).data('original-text') || 'Save';
            $(this).html(originalText);
        });

        let dropifyElements = modal.find('.dropify');
        if (dropifyElements.length > 0) {
            modal.find('.dropify-clear').click();
        }

        // modal.find('.text-danger').addClass('d-none').text('');
        modal.find('.text-danger').not('label .text-danger').addClass('d-none').text('');
        modal.find('.upload-progress-container').addClass('d-none');
        modal.find('.upload-progress-bar').css('width', '0%').removeClass('bg-info').addClass('bg-success');

        modal.find('.toggle-password, .password-toggle').each(function() {
            let input = $(this).closest('.input-group').find('input');
            let icon = $(this).find('i');

            if (input.length) {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        modal.find('select').each(function() {
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).val(null).trigger('change');
            }
        });

        modal.find('input, textarea').each(function() {
            if (this.__tagify) {
                this.__tagify.removeAllTags();
            }
        });
    });

    $(document).on('click', '.toggle-password', function() {
        let input = $(this).closest('.input-group').find('input');
        let icon = $(this).find('i');
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    $(document).on('click', '.view-image-btn', function(e) {
        e.preventDefault();
        let imageUrl = $(this).data('image');
        $('#globalViewerImage').attr('src', imageUrl);
        var myModal = new bootstrap.Modal(document.getElementById('globalImageViewerModal'));
        myModal.show();
    });

    // Header logout link
    $(document).on('click', '#logoutLink', function(e) {
        e.preventDefault();
        $('#logout-form').submit();
    });

    $('.global-datepicker').each(function() {
        let element = $(this);
        let options = {
            format: 'dd/mm/yyyy',
            autoclose: true,
            todayHighlight: true,
            clearBtn: true,
            forceParse: false
        };

        if (element.attr('data-start-date')) { options.startDate = element.attr('data-start-date'); }
        if (element.attr('data-end-date')) { options.endDate = element.attr('data-end-date'); }

        element.datepicker(options);

        element.closest('.input-group').find('.calendar-icon').on('click', function() {
            element.datepicker('show');
        });

        function formatSmartDate(val) {
            let pureNumbers = val.replace(/\D/g, '');
            if (!pureNumbers) return null;

            let day, month, year;
            let isValid = false;

            if (pureNumbers.length === 8) {
                day = pureNumbers.slice(0, 2); month = pureNumbers.slice(2, 4); year = pureNumbers.slice(4, 8);
                isValid = true;
            }
            else if (pureNumbers.length === 7) {
                year = pureNumbers.slice(3, 7);
                let rem = pureNumbers.slice(0, 3);
                let m2 = parseInt(rem.slice(1, 3));
                let d2 = parseInt(rem.slice(0, 2));
                if (m2 > 12 || m2 === 0) { day = rem.slice(0, 2); month = '0' + rem.slice(2, 3); }
                else if (d2 > 31 || d2 === 0) { day = '0' + rem.slice(0, 1); month = rem.slice(1, 3); }
                else { day = rem.slice(0, 2); month = '0' + rem.slice(2, 3); }
                isValid = true;
            }
            else if (pureNumbers.length === 6) {
                let possibleYear = parseInt(pureNumbers.slice(2, 6));
                if (possibleYear >= 1900 && possibleYear <= 2100) {
                    day = '0' + pureNumbers.slice(0, 1); month = '0' + pureNumbers.slice(1, 2); year = pureNumbers.slice(2, 6);
                    isValid = true;
                } else {
                    day = pureNumbers.slice(0, 2); month = pureNumbers.slice(2, 4);
                    let shortYear = parseInt(pureNumbers.slice(4, 6));
                    year = (shortYear > 30 ? "19" : "20") + pureNumbers.slice(4, 6);
                    isValid = true;
                }
            }

            if (isValid && parseInt(day) > 0 && parseInt(day) <= 31 && parseInt(month) > 0 && parseInt(month) <= 12) {
                return day + '/' + month + '/' + year;
            }
            return null;
        }

        element.on('blur keydown keyup', function(e) {
            let val = $(this).val();

            if (!val || val.includes('/')) return;

            if (e.type === 'keydown' && e.which === 13) {
                e.preventDefault();
                let formatted = formatSmartDate(val);
                if (formatted) {
                    $(this).val(formatted);
                    $(this).datepicker('update', formatted);
                    $(this).datepicker('hide');
                }
            }
            else if (e.type === 'blur') {
                let formatted = formatSmartDate(val);
                if (formatted) {
                    $(this).val(formatted);
                    $(this).datepicker('update', formatted);
                }
            }
            else if (e.type === 'keyup') {
                let pureNumbers = val.replace(/\D/g, '');
                if (pureNumbers.length === 8) {
                    let formatted = formatSmartDate(val);
                    if (formatted) {
                        $(this).val(formatted);
                        $(this).datepicker('update', formatted);
                    }
                }
            }
        });
    });

    $('.custom-timepicker').each(function() {
        let element = $(this);

        let fp = flatpickr(element, {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true,
            allowInput: true,
            disableMobile: "true",
            minuteIncrement: 1
        });

        element.closest('.input-group').find('.clock-icon').on('click', function() {
            fp.open();
        });
    });

    $.ajaxSetup({
        statusCode: {
            401: function(xhr) {
                let response = JSON.parse(xhr.responseText);
                Toast.fire({ icon: 'error', title: response.message || 'Session expired. Redirecting...' });
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            }
        }
    });

    // Ajax pagination
    $(document).on('click', '.ajax-pagination-container .pagination a', function(e) {
        e.preventDefault();
        let url = $(this).attr('href');
        let container = $(this).closest('.ajax-pagination-container');
        let containerId = container.attr('id');
        container.css('opacity', '0.5');
        $.ajax({
            url: url,
            type: 'GET',
            success: function(response) {
                let newHtml = $(response).find('#' + containerId).html();
                container.html(newHtml);
                container.css('opacity', '1');
            },
            error: function() {
                container.css('opacity', '1');
                alert('Something went wrong while loading data.');
            }
        });
    });
});

function confirmGlobalDelete(url, customText = "This action cannot be undone!") {
    Swal.fire({
        title: 'Are you sure?',
        text: customText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            let form = document.createElement('form');
            form.action = url;
            form.method = 'POST';

            let csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);

            let methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';
            form.appendChild(methodInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
}

// Idle logout and keep-active ping
let isRemembered = pageBody.data('remembered') == 1;
let logoutUrl = pageBody.data('logout-url');
let keepActiveUrl = pageBody.data('keep-active-url');
let maxIdleTimeMs = 300 * 1000;
let lastActiveTime = Date.now();
let isProcessing = false;
let userIsActive = false;
let isLogoutTriggered = false;

$(document).on('submit', 'form', function() {
    isProcessing = true;
    lastActiveTime = Date.now();
});

$(document).ajaxSend(function(event, jqXHR, ajaxOptions) {
    if (!ajaxOptions.url.includes('keep-active') && !ajaxOptions.url.includes('logout')) {
        isProcessing = true;
    }
});

$(document).ajaxComplete(function(event, jqXHR, ajaxOptions) {
    if (!ajaxOptions.url.includes('logout')) {
        isProcessing = false;

        if (!ajaxOptions.url.includes('keep-active')) {
            lastActiveTime = Date.now();
        }
    }
});

$(document).on('mousemove keydown scroll click', function() {
    lastActiveTime = Date.now();
    userIsActive = true;
});

if (!isRemembered) {
    setInterval(function() {
        if (!isProcessing && !isLogoutTriggered) {
            let timeInactive = Date.now() - lastActiveTime;

            if (timeInactive >= maxIdleTimeMs) {
                isLogoutTriggered = true;
                isProcessing = true;

                Toast.fire({ icon: 'error', title: 'You have been securely logged out due to inactivity.' });

                setTimeout(function() {
                    let form = document.createElement('form');
                    form.method = 'POST';
                    form.action = logoutUrl;

                    let token = document.createElement('input');
                    token.type = 'hidden';
                    token.name = '_token';
                    token.value = csrfToken;

                    form.appendChild(token);
                    document.body.appendChild(form);
                    form.submit();
                }, 2000);
            }
        }
    }, 1000);
}

setInterval(function() {
    if (userIsActive && !isProcessing && !isLogoutTriggered) {
        $.ajax({
            url: keepActiveUrl,
            type: 'GET',
            cache: false,
            global: false, // skips ajaxSend / ajaxComplete so the ping does not count as activity
            error: function() {}
        });
        userIsActive = false;
    }
}, 20000);
