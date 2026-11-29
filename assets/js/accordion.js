/* Accessible FAQ accordion (§3.5). Panels are open by default without JS. */
(function ($) {
    'use strict';

    $(function () {
        var $triggers = $('.accordion-trigger');
        if (!$triggers.length) {
            return;
        }

        // Enhance: collapse all panels once JS is available.
        $('.accordion').addClass('is-enhanced');
        $('.accordion-panel').hide();

        function setOpen($trigger, open, animate) {
            var $panel = $('#' + $trigger.attr('aria-controls'));
            $trigger.attr('aria-expanded', String(open));
            $trigger.closest('.accordion-item').toggleClass('is-open', open);
            if (animate) {
                open ? $panel.stop(true).slideDown(200) : $panel.stop(true).slideUp(200);
            } else {
                $panel.toggle(open);
            }
        }

        $triggers.on('click', function () {
            var $t = $(this);
            setOpen($t, $t.attr('aria-expanded') !== 'true', true);
        });

        // Arrow / Home / End keys move between questions.
        $triggers.on('keydown', function (e) {
            var index = $triggers.index(this);
            var next = null;
            if (e.key === 'ArrowDown') { next = (index + 1) % $triggers.length; }
            else if (e.key === 'ArrowUp') { next = (index - 1 + $triggers.length) % $triggers.length; }
            else if (e.key === 'Home') { next = 0; }
            else if (e.key === 'End') { next = $triggers.length - 1; }
            if (next !== null) {
                e.preventDefault();
                $triggers.eq(next).trigger('focus');
            }
        });

        // Open the first question of each category for a helpful first view.
        $('.accordion').each(function () {
            setOpen($(this).find('.accordion-trigger').first(), true, false);
        });
    });
})(jQuery);
