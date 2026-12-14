$(function () {
    var SEARCH_DELAY_MS = 300;

var listPages = [
        {
            table: '#event-table-body',
            filters: '#event-filters-container',
            errorText: 'Failed to load filtered events.',
            params: function () {
                return {
                 search_title: $('#search_title').val(),
                  category_id: $('#filter_category').val(),
                 status: $('#filter_status').val()
                };
            }
        },
        {
            table: '#user-table-body',
             filters: '#users-filters-container',
             errorText: 'Failed to load filtered users.',
            params: function () {
                       return { search_name: $('#search_name').val() };
            }
        },
        {
             table: '#banned-user-table-body',
            filters: '#banned-users-filters-container',
             errorText: 'Failed to load filtered banned users.',
            params: function () {
                    return { search_name: $('#search_banned_name').val() };
            }

        },

        {
             table: '#category-table-body',
            filters: '#categories-filters-container',
            errorText: 'Failed to load filtered categories.',
            params: function () {
                return { search_name: $('#search_name').val() };
            }
        }
];

var listPage = listPages.find(function (page) {
return $(page.table).length > 0;
});

if (listPage) {
    initListFilters(listPage);
}

function initListFilters(page) {
var searchTimer = null;
var pendingRequest = null;
var lastQuery = $.param(page.params());

    function replaceFrom($doc, selector) {
    var $fresh = $doc.find(selector);
         if ($fresh.length) {
             $(selector).html($fresh.html());
         }
        }

        function reloadTable() {
            var params = page.params();
            var query = $.param(params);
             if (query === lastQuery) {
                return;
            }
            lastQuery = query;
            if (pendingRequest) {
                pendingRequest.abort();
            }
            pendingRequest = $.ajax({
                url: $(page.filters).data('url'),
                 type: 'GET',
                data: params
            })
                .done(function (html) {
                    var $doc = $(new DOMParser().parseFromString(html, 'text/html'));
                     replaceFrom($doc, page.table);
                    replaceFrom($doc, '#pagination-container');
                })
                .fail(function (xhr, textStatus) {
                    if (textStatus === 'abort') {
                        return;
                    }
                    lastQuery = null;
                    showToastMessage('error', page.errorText);
                });
        }

                $('.filter-input').on('input change', function () {
                clearTimeout(searchTimer);
                    searchTimer = setTimeout(reloadTable, SEARCH_DELAY_MS);
                });
    }



    function submitModalForm($form, buttonSelector, busyText, options) {
         var $button = $(buttonSelector);
        if ($button.prop('disabled')) {
            return;
        }
        var buttonText = $button.text();
        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            beforeSend: function () {
                     $button.prop('disabled', true).text(busyText);
            }
        })
            .done(function (response) {
               if (response && response.status === 'success') {
                if (options.followRedirect && response.redirect) {
                    window.location.href = response.redirect;
                } else {
                            window.location.reload();
                }
                return;
               }



                       $button.prop('disabled', false).text(buttonText);
                        showToastMessage('warning', (response && response.message) || 'Unable to save changes. Please try again.');
            })
            .fail(function (xhr) {
                $button.prop('disabled', false).text(buttonText);

                if (xhr.status === 422) {
                    showToastMessage('warning', (xhr.responseJSON && xhr.responseJSON.message) || 'Please check the form inputs.');
                }else if (xhr.status === 419) {
                             showToastMessage('error', 'Your session expired. Please refresh the page and try again.');
                } 
                else {
                   showToastMessage('error', 'Something went wrong. Please try again.');
                }
            });
    }




    function clearFormOnClose(modalSelector, formSelector) {
        $(modalSelector).on('hidden.bs.modal', function () {
            var form = $(formSelector)[0];
            if (form) {
                form.reset();
            }
        });
    }



    $(document).on('click', '.delete-record-btn', function () {
        var deleteUrl = $(this).data('delete-url');
        if (deleteUrl && typeof confirmGlobalDelete === 'function') {
                confirmGlobalDelete(deleteUrl);
        }
    });

    if ($('#category-table-body').length) {
    $('#createCategoryForm').on('submit', function (e) {
        e.preventDefault();
        submitModalForm($(this), '#saveCategoryBtn', 'Saving...', { followRedirect: true });
    });

    $('#updateCategoryForm').on('submit', function (e) {
          e.preventDefault();
            submitModalForm($(this), '#updateCategoryBtn', 'Updating...', { followRedirect: false });
    });



        $(document).on('click', '.edit-category-btn', function () {
            var $edit = $(this);
             $('#updateCategoryForm').attr('action', $edit.attr('data-action'));
            $('#update_name').val($edit.attr('data-name'));
             $('#update_status').val($edit.attr('data-status'));
             $('#updateCategoryModal').modal('show');
        });

        clearFormOnClose('#createCategoryModal', '#createCategoryForm');
         clearFormOnClose('#updateCategoryModal', '#updateCategoryForm');
    }
});
