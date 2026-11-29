/*
 * Registration form behaviour (§3.8):
 * - show the enrollment-certificate field only for the "Student" category
 *   (and make it required); hide, disable and clear it otherwise, so a
 *   hidden required field never blocks native validation;
 * - live validation of the session selection;
 * - show the selected file name.
 */
(function ($) {
    'use strict';

    $(function () {
        var $confirmation = $('#confirmation');
        if ($confirmation.length) {
            // Move focus for screen readers without jumping the page.
            $confirmation[0].focus({ preventScroll: true });
        }

        var $form = $('#registration-form');
        if (!$form.length) {
            return;
        }

        var $category = $('#r-categorie');
        var $certField = $('#certificate-field');
        var $certInput = $('#r-certificat');

        function syncCertificate(animate) {
            var isStudent = $category.val() === 'etudiant';
            $certInput.prop('required', isStudent).prop('disabled', !isStudent);

            if (isStudent) {
                $certField.removeAttr('hidden');
                if (animate) {
                    $certField.hide().slideDown(180);
                }
            } else {
                $certInput.val('');
                $certInput[0].setCustomValidity('');
                $certInput.removeClass('is-invalid').removeAttr('aria-invalid');
                $certField.removeClass('has-error').find('.field-error').text('');
                $certField.attr('hidden', 'hidden');
            }
        }

        syncCertificate(false);
        $category.on('change', function () {
            syncCertificate(true);
            if ($category.val() === 'etudiant') {
                $certInput.trigger('focus');
            }
        });

        // Keep the session-group message in sync as boxes are ticked.
        $form.on('change', '.sessions-fieldset input[type="checkbox"]', function () {
            var $group = $(this).closest('[data-required-group]');
            if ($group.length && window.FormValidation) {
                window.FormValidation.checkGroup($group[0]);
            }
            $(this).closest('.session-pick').toggleClass('is-checked', this.checked);
        });
        $form.find('.sessions-fieldset input:checked').closest('.session-pick').addClass('is-checked');

        // "terms of use" link opens the terms panel.
        $form.on('click', '.terms-link', function (e) {
            e.preventDefault();
            var details = document.getElementById('terms');
            details.open = true;
            details.scrollIntoView({ behavior: 'smooth', block: 'center' });
            $(details).find('summary').trigger('focus');
        });

        // Bring server-side error summary into view.
        var $summary = $('#form-errors');
        if ($summary.length) {
            $summary.trigger('focus');
        }
    });
})(jQuery);
