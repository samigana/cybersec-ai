/* CYBERSEC AI — shared public-site behaviour (jQuery). */
(function ($) {
    'use strict';

    // Subtle reveal-on-scroll animation. Content stays visible without
    // JavaScript, and when the user prefers reduced motion.
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if ('IntersectionObserver' in window && !reduceMotion) {
        document.documentElement.classList.add('js-reveal');
    }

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

        // Reveal elements as they enter the viewport.
        if (document.documentElement.classList.contains('js-reveal')) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
            var viewH = window.innerHeight || document.documentElement.clientHeight;
            $('[data-reveal]').each(function (i, el) {
                // Already on screen at load: show at once (no flash of hidden content).
                if (el.getBoundingClientRect().top < viewH) {
                    el.classList.add('is-visible');
                } else {
                    observer.observe(el);
                }
            });
            // Safety net: never leave content hidden (e.g. printing, odd browsers).
            window.setTimeout(function () {
                $('[data-reveal]').addClass('is-visible');
            }, 2500);
        }
    });
})(jQuery);
