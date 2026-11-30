/*
 * Iteration 8 — AJAX scholarship bookmarks.
 * Delegated event handlers continue working after AJAX pagination.
 */

(function ($) {
    'use strict';

    const pending = new Set();

    function profileId($box) {
        return String($box.find('.bookmark-profile').val());
    }

    function savedState($box) {
        const $profile = $box.find('.bookmark-profile');

        if ($profile.is('select')) {
            return $profile.find(':selected').attr('data-saved') === '1';
        }

        return $profile.attr('data-saved') === '1';
    }

    function renderButton($box) {
        const saved = savedState($box);

        $box.find('.bookmark-toggle')
            .toggleClass('btn-success', saved)
            .toggleClass('btn-outline-primary', !saved)
            .attr('aria-pressed', saved ? 'true' : 'false')
            .text(saved ? 'Unsave Scholarship' : 'Save Scholarship');
    }

    // Keep mobile and desktop copies of a scholarship synchronized.
    function synchronize(scholarship, profile, saved) {

        $('.scholarship-bookmark').each(function () {

            const $box = $(this);

            if (String($box.attr('data-scholarship-id')) !== scholarship) {
                return;
            }

            const $control = $box.find('.bookmark-profile');

            if ($control.is('select')) {

                $control.find('option').each(function () {
                    if (String(this.value) === profile) {
                        $(this).attr('data-saved', saved ? '1' : '0');
                    }
                });

            } else if (String($control.val()) === profile) {

                $control.attr('data-saved', saved ? '1' : '0');
            }

            renderButton($box);
        });
    }

    $(document).on('change', '.bookmark-profile', function () {

        const $box = $(this).closest('.scholarship-bookmark');

        $box.find('.bookmark-message').text('');

        renderButton($box);
    });

    $(document).on('click', '.bookmark-toggle', function () {

        const $button = $(this);
        const $box = $button.closest('.scholarship-bookmark');

        const scholarship = String($box.attr('data-scholarship-id'));
        const profile = profileId($box);
        const action = savedState($box) ? 'unsave' : 'save';
        const key = profile + ':' + scholarship;

        if (pending.has(key)) {
            return;
        }

        pending.add(key);

        $button.prop('disabled', true);
        $box.find('.bookmark-profile').prop('disabled', true);

        $box.find('.bookmark-message')
            .removeClass('text-danger text-success')
            .text('Updating...');

        $.ajax({
            url: '/pages/scholarship_bookmark.php',
            method: 'POST',
            dataType: 'json',
            data: {
                csrf_token: $box.attr('data-csrf'),
                profile_id: profile,
                scholarship_id: scholarship,
                action: action
            }
        }).done(function (response) {

            if (!response.success) {
                $box.find('.bookmark-message')
                    .addClass('text-danger')
                    .text(response.message || 'Unable to update bookmark.');
                return;
            }

            synchronize(scholarship, profile, response.saved);

            $box.find('.bookmark-message')
                .addClass('text-success')
                .text(response.message);

            // Remove an unsaved item from the saved list.
            if (!response.saved) {

                $('.saved-scholarship-item').filter(function () {

                    return String($(this).attr('data-profile-id')) === profile
                        && String($(this).attr('data-scholarship-id')) === scholarship;

                }).remove();

                if ($('#savedScholarshipList').length &&
                    !$('.saved-scholarship-item').length) {

                    $('#savedScholarshipList').html(
                        '<p class="alert alert-info">No saved scholarships.</p>'
                    );
                }
            }

        }).fail(function (xhr) {

            const message = xhr.responseJSON
                && xhr.responseJSON.message;

            $box.find('.bookmark-message')
                .addClass('text-danger')
                .text(message || 'Unable to update bookmark. Please try again.');

        }).always(function () {

            pending.delete(key);

            $button.prop('disabled', false);
            $box.find('.bookmark-profile').prop('disabled', false);
        });
    });

})(jQuery);
