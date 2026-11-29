/* CyberSec 2027 — shared public-site behaviour (jQuery). */
(function ($) {
    'use strict';

    $(function () {
        // Responsive navigation toggle
        var $toggle = $('.nav-toggle');
        var $nav = $('#site-nav');

        $toggle.on('click', function () {
            var open = $(this).attr('aria-expanded') === 'true';
            $(this).attr('aria-expanded', String(!open));
            $nav.toggleClass('is-open', !open);
        });

        // Close the mobile menu with Escape
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $nav.hasClass('is-open')) {
                $toggle.attr('aria-expanded', 'false').trigger('focus');
                $nav.removeClass('is-open');
            }
        });
    });
})(jQuery);
