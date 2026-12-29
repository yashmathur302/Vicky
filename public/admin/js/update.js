

$(document).ready(function() {
    
    // GLOBAL DROPIFY ERROR HANDLING (For Top-Right Toast Messages)
    
    // 1. Galat extension wali file (video, avif, pdf) aane par
    $('.dropify').on('dropify.error.fileExtension', function(event, element) {
        showToastMessage('error', 'Invalid file type! Only PNG, JPG, JPEG, and WEBP images are allowed.');
        
        let wrapper = $(this).closest('.dropify-wrapper');
        setTimeout(function() {
            wrapper.removeClass('has-error');
        }, 2500);
    });

    $('.dropify').on('dropify.error.fileSize', function(event, element) {
        showToastMessage('error', 'File size is too big. Please upload a smaller image.');
        let wrapper = $(this).closest('.dropify-wrapper');
        setTimeout(function() { wrapper.removeClass('has-error'); }, 2500);
    });

    $('#updateEventForm').on('submit', function(e) {


        e.preventDefault(); 

        let form = $(this);

        let submitBtn = $('#submitBtn'); 

        let formData = new FormData(this);



        let sDate = formData.get('start_date');

        let eDate = formData.get('end_date');

        let sTime = formData.get('start_time');

        let eTime = formData.get('end_time');



        // --- SMART TIME VALIDATION --- //

        if (eDate && !eTime) {

            showToastMessage('error', "Please provide an end time if you have selected an end date.");

            return false; 

        }



        if (sDate && eDate && (sDate === eDate)) {

            if (sTime && eTime && (eTime <= sTime)) {

                showToastMessage('error', "Event end time is incorrect. It cannot end before or exactly when it starts on the same day.");

                return false; 

            }

        }

        // Check karein ki kya user ne nayi cover image select ki hai
        let hasNewFiles = $('#cover_image')[0].files.length > 0;

        // Processing state
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

        $.ajax({
            url: form.attr('action'),
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            
            xhr: function() {
                let xhr = new window.XMLHttpRequest();
                
                if (hasNewFiles) {
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            let percentComplete = Math.round((evt.loaded / evt.total) * 100);
                            
                            // Progress bar show karein
                            $('.upload-progress-container').removeClass('d-none');
                            
                            // Width aur text update karein
                            $('.upload-progress-bar')
                                .css('width', percentComplete + '%')
                                .attr('aria-valuenow', percentComplete)
                                .text(percentComplete + '%');
                                
                            $('.upload-status-text').text('Uploading image...');
                            
                            // 100% upload hone ke baad processing message
                            if (percentComplete === 100) {
                                $('.upload-status-text').text('Processing on Server...');
                                $('.upload-progress-bar')
                                    .removeClass('bg-success')
                                    .addClass('bg-info')
                                    .text('100% (Processing)');
                            }
                        }
                    }, false);
                }
                return xhr;
            },
            
            success: function(response) {
                if(response.redirect) { 
                    // Success state update
                    $('.upload-status-text').text('Completed!');
                    $('.upload-progress-bar').removeClass('bg-info').addClass('bg-success');
                    window.location.href = response.redirect; 
                }
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false).text('Update Event'); 
                
                // Error aane par progress bar hide/reset karein
                $('.upload-progress-container').addClass('d-none');
                $('.upload-progress-bar').css('width', '0%').removeClass('bg-info').addClass('bg-success');
                
                if(xhr.status === 422) {
                    showToastMessage('error', xhr.responseJSON.message);
                } else {
                    showToastMessage('error', 'Something went wrong. Please try again.');
                }
            }
        });

    });

    if ($('#updateUserForm').length) {
        let tagifyInterests, tagifyEducation;
        if (document.querySelector('#interests')) {
            tagifyInterests = new Tagify(document.querySelector('#interests'), {
                originalInputValueFormat: valuesArr => valuesArr.map(item => item.value).join(','),
                addTagOnBlur: false 
            });
        }

        if (document.querySelector('#education')) {
            tagifyEducation = new Tagify(document.querySelector('#education'), {
                originalInputValueFormat: valuesArr => valuesArr.map(item => item.value).join(','),
                addTagOnBlur: false 
            });
        }

        $('#updateUserForm').on('submit', function(e) {
            e.preventDefault(); 
            if (tagifyInterests && tagifyInterests.state.inputText) {
                tagifyInterests.addTags(tagifyInterests.state.inputText);
            }
            if (tagifyEducation && tagifyEducation.state.inputText) {
                tagifyEducation.addTags(tagifyEducation.state.inputText);
            }

            let form = $(this);
            let submitBtn = $('#submitBtn');
            let formData = new FormData(this);

            let hasNewFiles = $('#profile_picture')[0].files.length > 0 || $('#cover_image')[0].files.length > 0;
            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');

            $.ajax({
                url: form.attr('action'),
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,

                xhr: function() {
                    let xhr = new window.XMLHttpRequest();

                    if (hasNewFiles) {
                        xhr.upload.addEventListener("progress", function(evt) {
                            if (evt.lengthComputable) {
                                let percentComplete = Math.round((evt.loaded / evt.total) * 100);
                                $('.upload-progress-container').removeClass('d-none');
                                $('.upload-progress-bar')
                                    .css('width', percentComplete + '%')
                                    .attr('aria-valuenow', percentComplete)
                                    .text(percentComplete + '%');
                                $('.upload-status-text').text('Uploading image...');
                                if (percentComplete === 100) {
                                    $('.upload-status-text').text('Processing on Server...');
                                    $('.upload-progress-bar')
                                        .removeClass('bg-success')
                                        .addClass('bg-info')
                                        .text('100% (Processing)');
                                }
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(response) {
                    if(response.redirect) {
                        $('.upload-progress-text').text('Completed!');
                        $('.upload-progress-bar').removeClass('bg-info').addClass('bg-success');
                        window.location.href = response.redirect;
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).text('Save Changes');
                    $('.upload-progress-container').addClass('d-none');
                    $('.upload-progress-bar').css('width', '0%').removeClass('bg-info').addClass('bg-success');
                    if(xhr.status === 422) {
                        showToastMessage('error', xhr.responseJSON.message);
                    } else {
                        showToastMessage('error', 'Something went wrong. Please try again.');
                    }
                }
            });
        });

        let loginHistoryContainer = $('#login-history-table-container');

        if (loginHistoryContainer.length) {
            let historyUrl = window.location.href.split('#')[0]; 
            let isPolling = false;

            $(document).on('click', '#login-history-table-container .pagination a', function(e) {
                historyUrl = $(this).attr('href');
            });

            setInterval(function() {
                // Ab ye tabhi chalega jab ya toh Account Tab ya Security Tab active ho
                if (($('#security-tab').hasClass('active') || $('#security').hasClass('active') || $('#account-tab').hasClass('active') || $('#account').hasClass('active')) && !isPolling) {
                    isPolling = true;

                    $.ajax({
                        url: historyUrl,
                        type: 'GET',
                        global: false,
                        cache: false,
                        success: function(response) {
                            let parser = new DOMParser();
                            let doc = parser.parseFromString(response, "text/html");
                            
                            // Update Login History Table
                            let targetContainer = doc.querySelector('#login-history-table-container');
                            if (targetContainer && targetContainer.innerHTML.trim() !== '') {
                                loginHistoryContainer.html(targetContainer.innerHTML);
                            }

                            // Live stats, add an id here to keep it updated
                            ['#last-login-text', '#live-account-status', '#posts-count'].forEach(function(id) {
                                let fresh = doc.querySelector(id);
                                if (fresh) {
                                    $(id).html(fresh.innerHTML);
                                }
                            });

                            // Update Last Login Text
                            // let newLastLogin = doc.querySelector('#last-login-text');
                            // if (newLastLogin) {
                            //     $('#last-login-text').html(newLastLogin.innerHTML);
                            // }

                            // Live Update Account Status Badge!
                            // let newStatusBadge = doc.querySelector('#live-account-status');
                            // if (newStatusBadge) {
                            //     $('#live-account-status').html(newStatusBadge.innerHTML);
                            // }
                        },
                        complete: function() {
                            isPolling = false; 
                        }
                    });
                }
            }, 5000); 
        }

    }

});