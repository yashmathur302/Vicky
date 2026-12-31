
$(document).ready(function () {
    $(document).on('submit', '#createUserForm', function (e) {
    e.preventDefault();
    var form = $(this);
    var btn =  form.find('button[type="submit"]');

         if (btn.prop('disabled')) {
          return;
         }   

        var btnText = btn.text();
        
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            // data: form.serialize(),
            data: form.serialize() + (form.data('confirmBanned') ? '&confirm_banned=1' : ''),
            beforeSend: function () {
                form.removeData('confirmBanned');
                btn.prop('disabled', true).text('Saving...');
            },
            success: function (response) {
            if (response && response.status === 'success') {
                if (response.redirect) {

                    window.location.href = response.redirect;
                }else {
                    window.location.reload();
                }
                return;
            }
             btn.prop('disabled', false).text(btnText);
              var message = (response && response.message) ? response.message
                : 'Unable to save record. Please try again.';

               showToastMessage('warning', message);
            },
            error: function (xhr) {
             btn.prop('disabled', false).text(btnText);
                if (xhr.status === 409) {
                    Swal.fire({
                        title: 'Banned account found',
                        text: 'This email belongs to a deleted account that was banned. Creating it again will remove the ban. Do you want to continue?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Yes, create user'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.data('confirmBanned', true).trigger('submit');
                        }
                    });
                }
                // if (xhr.status === 422) {
                //     var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Please check the form inputs.';
                //     showToastMessage('warning', msg);

                // }
                else if (xhr.status === 419) {
                    showToastMessage('error', 'Your session expired. Please refresh the page and try again.');
                } 
                else { showToastMessage('error', 'Something went wrong. Please try again.'); }
            }
        });


    });

});

