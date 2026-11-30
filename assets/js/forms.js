/*
 * Client-side form validation (jQuery), used in addition to native HTML5
 * validation (required, type="email", maxlength, accept...).
 *
 * - Native constraints stay active: rules found here are pushed back to
 *   the browser with setCustomValidity(), so native validation and these
 *   checks always agree.
 * - Each field shows an inline message in its ".field-error" element.
 * - Server-side PHP validation remains the authority (§3.9).
 *
 * Markup:
 *   <form data-validate novalidate?>   (novalidate is NOT used)
 *   <input ... data-rule="name|phone|email" data-label="Last name">
 *   <p class="field-error" id="FIELDID-error"></p>
 *   <fieldset data-required-group data-msg="..."> checkboxes </fieldset>
 *   <input type="file" data-max-bytes="..." data-allowed-ext="pdf,jpg,...">
 */
(function ($) {
    'use strict';

    var EMAIL_RE = /^[^\s@<>()[\]\\,;:"]+@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/;
    var NAME_RE;
    try {
        NAME_RE = new RegExp("^[\\p{L}][\\p{L}\\p{M}' .-]*$", 'u');
    } catch (e) {
        NAME_RE = /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ' .-]*$/; // older browsers
    }

    var rules = {
        name: function (v) {
            return NAME_RE.test(v) ? '' : 'Use letters, spaces, apostrophes, dots or hyphens only.';
        },
        phone: function (v) {
            var digits = v.replace(/\D/g, '').length;
            if (!/^\+?[0-9 ().-]+$/.test(v) || digits < 8 || digits > 15) {
                return 'Enter a valid phone number (8 to 15 digits; +, spaces, dots, dashes and brackets allowed).';
            }
            return '';
        },
        email: function (v) {
            return EMAIL_RE.test(v) ? '' : 'Enter a valid e-mail address, e.g. name@example.org.';
        },
        password: function (v) {
            return /[A-Za-zÀ-ɏ]/.test(v) && /\d/.test(v) ? '' : 'The password must contain at least one letter and one digit.';
        }
    };

    function formatBytes(bytes) {
        return (bytes / (1024 * 1024)).toFixed(bytes % (1024 * 1024) === 0 ? 0 : 1) + ' MB';
    }

    /** @return {string} error message, or '' when the field is valid */
    function validateField(el) {
        var $el = $(el);
        if (el.disabled || $el.closest('[hidden]').length) {
            return '';
        }

        if (el.type === 'file') {
            var file = el.files && el.files[0];
            if (!file) {
                return el.required ? ($el.data('msg-required') || 'Please choose a file.') : '';
            }
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            var allowed = String($el.data('allowed-ext') || '').split(',').filter(Boolean);
            if (allowed.length && allowed.indexOf(ext) === -1) {
                return 'Allowed file types: ' + allowed.join(', ').toUpperCase() + '.';
            }
            var max = parseInt($el.data('max-bytes'), 10);
            if (max && file.size > max) {
                return 'The file is too large (maximum ' + formatBytes(max) + ').';
            }
            if (file.size === 0) {
                return 'The file is empty.';
            }
            return '';
        }

        if (el.type === 'checkbox') {
            if (el.required && !el.checked) {
                return $el.data('msg-required') || 'This box must be checked.';
            }
            return '';
        }

        var value = $.trim($el.val() || '');
        var label = $el.data('label') || 'This field';

        if (value === '') {
            return el.required ? ($el.data('msg-required') || label + ' is required.') : '';
        }

        var min = parseInt($el.attr('minlength'), 10);
        var max2 = parseInt($el.attr('maxlength'), 10);
        if (min && value.length < min) {
            return label + ' must contain at least ' + min + ' characters.';
        }
        if (max2 && value.length > max2) {
            return label + ' must contain at most ' + max2 + ' characters.';
        }
        if (el.type === 'email') {
            var emailMsg = rules.email(value);
            if (emailMsg) { return emailMsg; }
        }
        var match = $el.data('match');
        if (match && $el.val() !== $(match).val()) {
            return 'The two passwords do not match.';
        }
        var rule = $el.data('rule');
        if (rule && rules[rule]) {
            var msg = rules[rule](value);
            if (msg) { return msg; }
        }
        if (el.tagName === 'SELECT' && el.required && !value) {
            return label + ' is required.';
        }
        return '';
    }

    function errorBox($el) {
        var id = $el.attr('id');
        var $box = id ? $('#' + id + '-error') : $();
        if (!$box.length) {
            $box = $el.closest('.field, fieldset').find('.field-error').first();
        }
        return $box;
    }

    function showResult($el, message) {
        $el.toggleClass('is-invalid', !!message).attr('aria-invalid', message ? 'true' : null);
        errorBox($el).text(message);
        $el.closest('.field').toggleClass('has-error', !!message);
    }

    function checkField(el) {
        var message = validateField(el);
        el.setCustomValidity(message);
        showResult($(el), message);
        return message === '';
    }

    function checkGroup(fieldset) {
        var $fs = $(fieldset);
        if ($fs.closest('[hidden]').length) {
            return true;
        }
        var $boxes = $fs.find('input[type="checkbox"]');
        var ok = !$boxes.length || $boxes.filter(':checked').length > 0;
        var message = ok ? '' : ($fs.data('msg') || 'Select at least one option.');
        if ($boxes.length) {
            $boxes[0].setCustomValidity(message);
        }
        $fs.toggleClass('has-error', !ok);
        $fs.find('.group-error').first().text(message);
        return ok;
    }

    function fieldsOf($form) {
        return $form.find('input, select, textarea')
            .not('[type="hidden"], [type="submit"], [type="button"], [data-required-group] input');
    }

    function validateForm($form) {
        var ok = true;
        fieldsOf($form).each(function () {
            if (!checkField(this)) { ok = false; }
        });
        $form.find('[data-required-group]').each(function () {
            if (!checkGroup(this)) { ok = false; }
        });
        return ok;
    }

    function focusFirstError($form) {
        var $first = $form.find('.is-invalid, [data-required-group].has-error input').first();
        if ($first.length) {
            $first.trigger('focus');
        }
    }

    $(function () {
        $('form[data-validate]').each(function () {
            var $form = $(this);
            var form = this;

            // Validate a field once the user has left it, then live while typing.
            $form.on('blur change', 'input, select, textarea', function () {
                if ($(this).closest('[data-required-group]').length) {
                    checkGroup($(this).closest('[data-required-group]')[0]);
                    return;
                }
                $(this).data('touched', true);
                checkField(this);
            });
            // Re-check a confirmation field when the value it must match changes.
            $form.on('input change', 'input', function () {
                var $el = $(this);
                $form.find('[data-match]').each(function () {
                    if ($el.is($(this).data('match')) && ($(this).data('touched') || $(this).hasClass('is-invalid'))) {
                        checkField(this);
                    }
                });
            });
            $form.on('input', 'input, textarea', function () {
                if ($(this).data('touched') || $(this).hasClass('is-invalid')) {
                    checkField(this);
                }
            });

            // Run every check before the browser's native validation, so both
            // the native bubble and the inline messages are shown.
            $form.on('click', '[type="submit"]', function () {
                validateForm($form);
            });

            // Native "invalid" events do not bubble: listen in the capture phase.
            form.addEventListener('invalid', function (e) {
                var $t = $(e.target);
                var $group = $t.closest('[data-required-group]');
                if ($group.length) {
                    checkGroup($group[0]);
                } else {
                    showResult($t, e.target.validationMessage);
                }
            }, true);

            $form.on('submit', function (e) {
                if (!validateForm($form)) {
                    e.preventDefault();
                    focusFirstError($form);
                    return;
                }
                // Prevent double submission.
                $form.find('[type="submit"]').prop('disabled', true).addClass('is-loading');
            });
        });

        // Re-enable buttons when returning with the browser's back button.
        $(window).on('pageshow', function () {
            $('form[data-validate] [type="submit"]').prop('disabled', false).removeClass('is-loading');
        });
    });

    // Small public API for page scripts (e.g. registration form).
    window.FormValidation = {
        checkField: checkField,
        checkGroup: checkGroup,
        validateForm: validateForm
    };
})(jQuery);
