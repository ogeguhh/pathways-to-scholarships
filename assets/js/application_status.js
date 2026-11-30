/*
 * Iteration 8 — AJAX Application Status Tracking
 */

(function ($) {
    'use strict';

    $(document).on('change', '.application-status-select', function () {

        const $select = $(this);
        const $box = $select.closest('.application-status-control');
        const $message = $box.find('.application-status-message');

        const previous = $select.attr('data-previous-status');
        const selected = $select.val();

        $select.prop('disabled', true);

        $message
            .removeClass('text-success text-danger')
            .text('Saving...');

        $.ajax({
            url: '/pages/scholarship_status.php',
            method: 'POST',
            dataType: 'json',
            data: {
                csrf_token: $box.attr('data-csrf'),
                profile_id: $box.attr('data-profile-id'),
                scholarship_id: $box.attr('data-scholarship-id'),
                application_status: selected
            }
        }).done(function (response) {

            if (!response.success) {

                $select.val(previous);

                $message
                    .addClass('text-danger')
                    .text(response.message || 'Unable to save status.');

                return;
            }

            $select
                .val(response.application_status)
                .attr(
                    'data-previous-status',
                    response.application_status
                );

            $message
                .addClass('text-success')
                .text('Status saved.');

        }).fail(function (xhr) {

            // Restore the previous value if the request fails.
            $select.val(previous);

            const message = xhr.responseJSON
                && xhr.responseJSON.message;

            $message
                .addClass('text-danger')
                .text(message || 'Unable to save status.');

        }).always(function () {

            $select.prop('disabled', false);

        });
    });

})(jQuery);
