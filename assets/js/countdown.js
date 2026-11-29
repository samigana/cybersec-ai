/* Dynamic countdown to the conference start (§3.1): days, hours, minutes. */
(function ($) {
    'use strict';

    $(function () {
        var $box = $('#countdown');
        var startAttr = $box.data('start');
        if (!$box.length || !startAttr) {
            return;
        }

        var start = new Date(startAttr).getTime();
        var endAttr = $box.data('end');
        var end = endAttr ? new Date(endAttr).getTime() : null;
        if (isNaN(start)) {
            return;
        }

        var $days = $box.find('[data-unit="days"]');
        var $hours = $box.find('[data-unit="hours"]');
        var $minutes = $box.find('[data-unit="minutes"]');
        var $title = $box.find('.countdown-title');
        var $status = $box.find('.countdown-status');
        var lastAnnounced = '';
        var timer = null;

        function pad(n) {
            return n < 10 ? '0' + n : String(n);
        }

        function finish(message) {
            $box.addClass('is-finished');
            $box.find('.countdown-units').remove();
            $title.text(message);
            $status.removeClass('visually-hidden').text('');
            if (timer) {
                clearInterval(timer);
            }
        }

        function tick() {
            var now = Date.now();
            var diff = start - now;

            if (diff <= 0) {
                if (end !== null && now > end) {
                    finish('The conference has ended. Thank you!');
                } else {
                    finish('The conference is under way!');
                }
                return;
            }

            var totalMinutes = Math.floor(diff / 60000);
            var days = Math.floor(totalMinutes / 1440);
            var hours = Math.floor((totalMinutes % 1440) / 60);
            var minutes = totalMinutes % 60;

            $days.text(days);
            $hours.text(pad(hours));
            $minutes.text(pad(minutes));

            // Screen readers: announce at most once per minute.
            var label = days + ' days, ' + hours + ' hours and ' + minutes + ' minutes remaining';
            if (label !== lastAnnounced) {
                $status.text(label);
                lastAnnounced = label;
            }
        }

        tick();
        timer = setInterval(tick, 1000);
    });
})(jQuery);
