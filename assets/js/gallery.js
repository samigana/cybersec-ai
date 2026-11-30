/*
 * Gallery (§3.6): category filter + accessible lightbox (jQuery).
 * - Without JavaScript, each thumbnail is a plain link to the full image.
 * - Lightbox: Esc closes, ←/→ navigate, focus is trapped inside the dialog
 *   and returned to the thumbnail on close.
 */
(function ($) {
    'use strict';

    $(function () {
        var $gallery = $('#gallery');
        var $box = $('#lightbox');
        if (!$gallery.length || !$box.length) {
            return;
        }

        var $img = $box.find('.lightbox-figure img');
        var $text = $box.find('.lightbox-text');
        var $counter = $box.find('.lightbox-counter');
        var $filters = $('.gallery-filters');
        var current = 0;
        var $opener = null;

        /* ---------------------------------------------------- filtering */
        $filters.removeAttr('hidden');
        $filters.on('click', 'button', function () {
            var filter = $(this).data('filter');
            $filters.find('button').attr('aria-pressed', 'false');
            $(this).attr('aria-pressed', 'true');
            $gallery.children('li').each(function () {
                var show = filter === 'all' || $(this).data('category') === filter;
                $(this).prop('hidden', !show);
            });
        });

        /* ----------------------------------------------------- lightbox */
        function visibleLinks() {
            return $gallery.children('li:not([hidden])').find('.gallery-open');
        }

        function show(index) {
            var $links = visibleLinks();
            if (!$links.length) {
                return;
            }
            current = (index + $links.length) % $links.length;
            var $link = $links.eq(current);
            $img.attr({ src: $link.attr('href'), alt: $link.find('img').attr('alt') });
            $text.text($link.data('caption'));
            $counter.text((current + 1) + ' / ' + $links.length);
        }

        function open($link) {
            $opener = $link;
            show(visibleLinks().index($link));
            $box.prop('hidden', false);
            $('body').addClass('has-lightbox');
            window.requestAnimationFrame(function () {
                $box.addClass('is-visible');
            });
            $box.find('.lightbox-close').trigger('focus');
        }

        function close() {
            $box.removeClass('is-visible').prop('hidden', true);
            $('body').removeClass('has-lightbox');
            if ($opener) {
                $opener.trigger('focus');
            }
        }

        $gallery.on('click', '.gallery-open', function (e) {
            e.preventDefault();
            open($(this));
        });
        $box.on('click', '.lightbox-close', close);
        $box.on('click', '.lightbox-prev', function () { show(current - 1); });
        $box.on('click', '.lightbox-next', function () { show(current + 1); });
        // Click on the dark backdrop closes the viewer.
        $box.on('click', function (e) {
            if (e.target === this) {
                close();
            }
        });

        $(document).on('keydown', function (e) {
            if ($box.prop('hidden')) {
                return;
            }
            if (e.key === 'Escape') {
                close();
            } else if (e.key === 'ArrowLeft') {
                show(current - 1);
            } else if (e.key === 'ArrowRight') {
                show(current + 1);
            } else if (e.key === 'Tab') {
                // Keep keyboard focus inside the dialog.
                var $focusable = $box.find('button');
                var first = $focusable.get(0);
                var last = $focusable.get($focusable.length - 1);
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });
    });
})(jQuery);
