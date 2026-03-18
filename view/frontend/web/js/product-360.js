define([
    'jquery'
], function ($) {
    'use strict';

    return function (config, element) {
        var $element = $(element),
            $document = $(document),
            $image = $element.find('[data-role=frame]'),
            $counter = $element.closest('[data-role=product360-viewer]').find('[data-role=counter]'),
            $label = $element.closest('[data-role=product360-viewer]').find('[data-role=label]'),
            $prev = $element.find('[data-role=prev]'),
            $next = $element.find('[data-role=next]'),
            frames = Array.isArray(config.frames) ? config.frames : [],
            total = frames.length,
            activeIndex = 0,
            pointerStartX = null,
            isDragging = false,
            dragThreshold = 12,
            preloadImage;

        if (!total) {
            return;
        }

        preloadImage = function (index) {
            var image;

            if (!frames[index] || !frames[index].url) {
                return;
            }

            image = new window.Image();
            image.src = frames[index].url;
        };

        function render() {
            var frame = frames[activeIndex];

            if (!frame) {
                return;
            }

            $image.attr('src', frame.url);
            $image.attr('alt', frame.label || ('Product 360 frame ' + (activeIndex + 1)));
            $counter.text((activeIndex + 1) + ' / ' + total);
            $label.text(frame.label || '');

            preloadImage((activeIndex + 1) % total);
            preloadImage((activeIndex - 1 + total) % total);
        }

        function step(direction) {
            activeIndex = (activeIndex + direction + total) % total;
            render();
        }

        function getPointerClientX(event) {
            var originalEvent = event.originalEvent || event;

            if (originalEvent.touches && originalEvent.touches.length) {
                return originalEvent.touches[0].clientX;
            }

            if (originalEvent.changedTouches && originalEvent.changedTouches.length) {
                return originalEvent.changedTouches[0].clientX;
            }

            return originalEvent.clientX;
        }

        function stopDragging() {
            isDragging = false;
            pointerStartX = null;
            $element.removeClass('is-dragging');
        }

        $element.on('wheel', function (event) {
            if (total < 2) {
                return;
            }

            event.preventDefault();
            step(event.originalEvent.deltaY > 0 ? 1 : -1);
        });

        $prev.on('click', function () {
            step(-1);
        });

        $next.on('click', function () {
            step(1);
        });

        $element.on('mousedown touchstart', function (event) {
            if ($(event.target).closest('[data-role=prev], [data-role=next]').length) {
                return;
            }

            if (total < 2) {
                return;
            }

            isDragging = true;
            pointerStartX = getPointerClientX(event);
            $element.addClass('is-dragging');
        });

        $document.on('mousemove.product360 touchmove.product360', function (event) {
            var currentClientX;

            if (!isDragging || pointerStartX === null || total < 2) {
                return;
            }

            currentClientX = getPointerClientX(event);

            if (Math.abs(currentClientX - pointerStartX) < dragThreshold) {
                return;
            }

            step(currentClientX < pointerStartX ? 1 : -1);
            pointerStartX = currentClientX;
            event.preventDefault();
        });

        $document.on('mouseup.product360 touchend.product360 touchcancel.product360', function () {
            stopDragging();
        });

        $element.on('mouseleave', function () {
            if (!isDragging) {
                $element.removeClass('is-dragging');
            }
        });

        render();
    };
});
