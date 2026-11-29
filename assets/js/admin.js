/* Organizer area behaviour (jQuery). */
(function ($) {
    'use strict';

    $(function () {
        // Confirmation before destructive actions (delete, reject...).
        $(document).on('submit', 'form[data-confirm]', function (e) {
            if (!window.confirm($(this).data('confirm'))) {
                e.preventDefault();
            }
        });

        // Mobile sidebar.
        var $toggle = $('.admin-menu-toggle');
        var $sidebar = $('#admin-sidebar');
        $toggle.on('click', function () {
            var open = $toggle.attr('aria-expanded') === 'true';
            $toggle.attr('aria-expanded', String(!open));
            $sidebar.toggleClass('is-open', !open);
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && $sidebar.hasClass('is-open')) {
                $toggle.attr('aria-expanded', 'false').trigger('focus');
                $sidebar.removeClass('is-open');
            }
        });

        // Auto-submit filter selects on the registrations list.
        $('.filters select').on('change', function () {
            $(this).closest('form').trigger('submit');
        });

        // Prevent double submission of organizer forms.
        $('form.admin-form').on('submit', function () {
            $(this).find('[type="submit"]').prop('disabled', true);
        });
        $(window).on('pageshow', function () {
            $('form.admin-form [type="submit"]').prop('disabled', false);
        });

        // Preview a selected photo before upload.
        $('input[type="file"][data-preview]').on('change', function () {
            var file = this.files && this.files[0];
            var $img = $($(this).data('preview'));
            if (file && /^image\//.test(file.type) && window.URL) {
                $img.attr('src', URL.createObjectURL(file)).prop('hidden', false);
            }
        });
    });
})(jQuery);
