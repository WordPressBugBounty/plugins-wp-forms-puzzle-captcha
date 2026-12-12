/*
 * Puzzle slider based on SliderCaptcha by ArgoZhang (https://github.com/ArgoZhang/SliderCaptcha),
 * Apache License 2.0 (https://www.apache.org/licenses/LICENSE-2.0). Modified for WP Forms Puzzle Captcha: images load only from the plugin's own
 * bundled backgrounds; no remote image service is used.
 */

(function ($) {
    'use strict';

    var SliderCaptcha = function (element, options) {
        this.$element = $(element);
        this.options = $.extend({}, SliderCaptcha.DEFAULTS, options);
        this.$element.css({ 'position': 'relative', 'width': this.options.width + 'px', 'margin': '0 auto' });
        this.init();
    };

    SliderCaptcha.VERSION = '1.0';
    SliderCaptcha.Author = 'argo@163.com';
    SliderCaptcha.DEFAULTS = {
        width: 280,     // canvas width
        height: 155,    // canvas height
        PI: Math.PI,
        sliderL: 42,    // Slider side length
        sliderR: 9,     // Slider radius
        offset: 8,      // Fault tolerance (px), matches the server check
        loadingText: 'Loading...',
        failedText: 'Try It Again',
        barText: 'Drag to solve the Puzzle',
        repeatIcon: '',
        maxLoadCount: 3,
        localImages: function () {
			return wfpc_ajax.img_url + 'images/bg' + Math.floor(Math.random() * 3) + '.jpg';
        },
		setSrc: function () { // bundled background images
			return wfpc_ajax.img_url + 'images/bg' + Math.floor(Math.random() * 3) + '.jpg';
		},
        verify: function (arr, url) {
            var ret = false;
            $.ajax({
                url: url,
                data: JSON.stringify(arr),
                async: false,
                cache: false,
                type: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                success: function (result) {
                    ret = result;
                }
            });
            return ret;
        },
        remoteUrl: null
    };

    function Plugin(option) {
        return this.each(function () {
            var $this = $(this);
            var data = $this.data('lgb.SliderCaptcha');
            var options = typeof option === 'object' && option;

            if (data && !/reset/.test(option)) return;
            if (!data) $this.data('lgb.SliderCaptcha', data = new SliderCaptcha(this, options));
            if (typeof option === 'string') data[option]();
        });
    }

    $.fn.sliderCaptcha = Plugin;
    $.fn.sliderCaptcha.Constructor = SliderCaptcha;

    var _proto = SliderCaptcha.prototype;
    _proto.init = function () {
        this.initDOM();
        this.initImg();
        this.bindEvents();
    };

    _proto.initDOM = function () {
        var createElement = function (tagName, className) {
            var elment = document.createElement(tagName);
            elment.className = className;
            return elment;
        };

        var createCanvas = function (width, height) {
            var canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            return canvas;
        };

        var canvas = createCanvas(this.options.width - 2, this.options.height); // canvas
        var block = canvas.cloneNode(true); // Slider
        var sliderContainer = createElement('span', 'wpfc-sliderContainer');
        var refreshIcon = createElement('button', 'wpfc-refreshIcon ' + this.options.repeatIcon);
        refreshIcon.type = 'button';
        // Inline SVG icon (no CSS mask/transform, which can leave hairline edges on scaled displays).
        refreshIcon.innerHTML = '<svg class="wpfc-refreshSvg" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/></svg>';
        refreshIcon.setAttribute('aria-label', this.options.refreshLabel || 'Load a new puzzle');
        refreshIcon.setAttribute('title', this.options.refreshLabel || 'Load a new puzzle');
        var status = createElement('span', 'wpfc-status');
        status.setAttribute('aria-live', 'polite');
        var sliderMask = createElement('span', 'wpfc-sliderMask');
        var sliderbg = createElement('span', 'wpfc-sliderbg');
        var slider = createElement('span', 'wpfc-slider');
        var sliderIcon = createElement('i', 'wpfc-sliderIcon');
        var text = createElement('span', 'wpfc-sliderText');

        block.className = 'wpfc-block';
        text.innerHTML = this.options.barText;

        var el = this.$element;
        el.append($(canvas));
        el.parent('.wpfc-card-body').prev('.wpfc-card-header').append($(refreshIcon));
        el.append($(block));
        slider.appendChild(sliderIcon);
        sliderMask.appendChild(slider);
        sliderContainer.appendChild(sliderbg);
        sliderContainer.appendChild(sliderMask);
        sliderContainer.appendChild(text);
        el.append($(sliderContainer));
        el.append($(status));

        var _canvas = {
            canvas: canvas,
            block: block,
            sliderContainer: $(sliderContainer),
            refreshIcon: refreshIcon,
            slider: slider,
            sliderMask: sliderMask,
            sliderIcon: sliderIcon,
            text: $(text),
            status: $(status),
            canvasCtx: canvas.getContext('2d'),
            blockCtx: block.getContext('2d')
        };

        if ($.isFunction(Object.assign)) {
            Object.assign(this, _canvas);
        }
        else {
            $.extend(this, _canvas);
        }
    };

    _proto.initImg = function () {
        var that = this;
        var isIE = window.navigator.userAgent.indexOf('Trident') > -1;
        var L = this.options.sliderL + this.options.sliderR * 2 + 3; // Slider actual side length
        var drawImg = function (ctx, operation) {
            var l = that.options.sliderL;
            var r = that.options.sliderR;
            var PI = that.options.PI;
            var x = that.x;
            var y = that.y;
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.arc(x + l / 2, y - r + 2, r, 0.72 * PI, 2.26 * PI);
            ctx.lineTo(x + l, y);
            ctx.arc(x + l + r - 2, y + l / 2, r, 1.21 * PI, 2.78 * PI);
            ctx.lineTo(x + l, y + l);
            ctx.lineTo(x, y + l);
            ctx.arc(x + r - 2, y + l / 2, r + 0.4, 2.76 * PI, 1.24 * PI, true);
            ctx.lineTo(x, y);
            ctx.lineWidth = 2;
            ctx.fillStyle = 'rgba(0, 0, 0, 0.45)';
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.85)';
            ctx.stroke();
            ctx[operation]();
            ctx.globalCompositeOperation = isIE ? 'xor' : 'destination-over';
        };

        var getRandomNumberByRange = function (start, end) {
            return Math.round(Math.random() * (end - start) + start);
        };
        var img = new Image();
        img.crossOrigin = "Anonymous";
        var loadCount = 0;
        img.onload = function () {
            var L = that.options.sliderL + that.options.sliderR * 2 + 3;
            that.block.width = L;
            that.canvasCtx.clearRect(0, 0, that.canvas.width, that.canvas.height);
            that.blockCtx.clearRect(0, 0, that.block.width, that.block.height);
            that.canvasCtx.drawImage(img, 0, 0, that.options.width - 2, that.options.height);
            if (that.pieceImg && that.pieceImg.complete && that.pieceImg.naturalWidth) {
                that.blockCtx.drawImage(that.pieceImg, 0, 0, L, that.options.height);
            }
            that.text.text(that.text.attr('data-text'));
        };
        img.onerror = function () {
            loadCount++;
            if (window.location.protocol === 'file:') {
                loadCount = that.options.maxLoadCount;
                console.error("can't load pic resource file from File protocal. Please try http or https");
            }
            if (loadCount >= that.options.maxLoadCount) {
                that.text.text('Failed to load').addClass('wpfc-text-danger');
                return;
            }
            that.text.text('Failed to load').addClass('wpfc-text-danger');
        };
        that.pieceImg = new Image();
        that.pieceImg.onload = function () {
            if (img.complete && img.naturalWidth) {
                var L = that.options.sliderL + that.options.sliderR * 2 + 3;
                that.block.width = L;
                that.blockCtx.clearRect(0, 0, that.block.width, that.block.height);
                that.blockCtx.drawImage(that.pieceImg, 0, 0, L, that.options.height);
            }
        };

        img.setSrc = function () {
            var src = '';
            loadCount = 0;
            that.text.removeClass('wpfc-text-danger');
            src = that.options.backgroundImage || '';
            if (that.options.pieceImage) {
                that.pieceImg.src = that.options.pieceImage;
            }
            if (!src) {
                that.text.text('Failed to load').addClass('wpfc-text-danger');
                return;
            }
            if (isIE) { // IE browser can not cross domain through img.crossOrigin, use ajax to get the image blob and then convert it to dataURL display
                var xhr = new XMLHttpRequest();
                xhr.onloadend = function (e) {
                    var file = new FileReader(); // FileReader only supports IE10 +
                    file.readAsDataURL(e.target.response);
                    file.onloadend = function (e) {
                        img.src = e.target.result;
                    };
                };
                xhr.open('GET', src);
                xhr.responseType = 'blob';
                xhr.send();
            } else img.src = src;
        };
        img.setSrc();
        this.text.attr('data-text', this.options.barText);
        this.text.text(this.options.loadingText);
        this.img = img;
    };

    _proto.clean = function () {
        this.canvasCtx.clearRect(0, 0, this.options.width, this.options.height);
        this.blockCtx.clearRect(0, 0, this.options.width, this.options.height);
        this.block.width = this.options.width;
    };

    _proto.bindEvents = function () {
        var that = this;
        this.$element.on('selectstart', function () {
            return false;
        });

        $(this.refreshIcon).on('click', function () {
            that.text.text(that.options.barText);
            that.reset();
            if ($.isFunction(that.options.onRefresh)) that.options.onRefresh.call(that.$element);
        });

        var originX, originY, trail = [],
            isMouseDown = false;

        var handleDragStart = function (e) {
            if (that.text.hasClass('text-danger') || that.sliderContainer.hasClass('wpfc-sliderContainer_success')) return;
            originX = e.clientX || e.touches[0].clientX;
            originY = e.clientY || e.touches[0].clientY;
            isMouseDown = true;
        };

        var handleDragMove = function (e) {
            e.preventDefault();
            if (!isMouseDown) return false;
            var eventX = e.clientX || e.touches[0].clientX;
            var eventY = e.clientY || e.touches[0].clientY;
            var moveX = eventX - originX;
            var moveY = eventY - originY;
            if (moveX < 0 || moveX + 40 > that.options.width) return false;
            that.slider.style.left = (moveX - 1) + 'px';
            var blockLeft = (that.options.width - 40 - 20) / (that.options.width - 40) * moveX;
            that.block.style.left = blockLeft + 'px';

            that.sliderContainer.addClass('wpfc-sliderContainer_active');
            that.sliderMask.style.width = (moveX + 4) + 'px';
            trail.push(moveY);
        };

        var handleDragEnd = function (e) {
            if (!isMouseDown) return false;
            isMouseDown = false;
            var eventX = e.clientX || e.changedTouches[0].clientX;
            if (eventX === originX) return false;
            that.sliderContainer.removeClass('wpfc-sliderContainer_active');
            that.trail = trail;
            var data = that.verify();
            if (data.spliced && data.verified) {
                that.sliderContainer.addClass('wpfc-sliderContainer_success');
                that.$element.addClass('wpfc-is-success');
                that.status.text(that.options.successText || '').removeClass('wpfc-status-error');
                if ($.isFunction(that.options.onSuccess)) that.options.onSuccess.call(that);
            } else {
                that.sliderContainer.addClass('wpfc-sliderContainer_fail');
                that.status.text(that.options.failedText).addClass('wpfc-status-error');
                if ($.isFunction(that.options.onFail)) that.options.onFail.call(that.$element);
                setTimeout(function () {
                    that.text.text(that.options.failedText);
                    that.sliderContainer.removeClass('wpfc-sliderContainer_active');
                    that.reset();
                }, 1000);
            }
        };

        this.slider.addEventListener('mousedown', handleDragStart);
        this.slider.addEventListener('touchstart', handleDragStart);
        document.addEventListener('mousemove', handleDragMove);
        document.addEventListener('touchmove', handleDragMove);
        document.addEventListener('mouseup', handleDragEnd);
        document.addEventListener('touchend', handleDragEnd);

        document.addEventListener('mousedown', function () { return false; });
        document.addEventListener('touchstart', function () { return false; });
        document.addEventListener('swipe', function () { return false; });
    };

    _proto.verify = function () {
        var arr = this.trail; // The moving distance of the y-axis when dragging
        var left = parseInt(this.block.style.left);
        var verified = false;
        if (this.options.remoteUrl !== null) {
            verified = this.options.verify(arr, this.options.remoteUrl);
        }
        else {
            var sum = function (x, y) { return x + y; };
            var square = function (x) { return x * x; };
            var average = arr.reduce(sum) / arr.length;
            var deviations = arr.map(function (x) { return x - average; });
            var stddev = Math.sqrt(deviations.map(square).reduce(sum) / arr.length);
            verified = stddev !== 0;
        }
        return {
            // The answer is not in the browser. The server checks the drop position.
            spliced: !isNaN(left),
            verified: verified
        };
    };

    _proto.reset = function () {
        this.sliderContainer.removeClass('wpfc-sliderContainer_fail wpfc-sliderContainer_success');
        this.$element.removeClass('wpfc-is-success');
        this.slider.style.left = 0;
        this.block.style.left = 0;
        this.sliderMask.style.width = 0;
        this.clean();
        this.text.attr('data-text', this.text.text());
        this.text.text(this.options.loadingText);
        this.img.setSrc();
		jQuery(".slidercaptcha").closest('form').find('input[type="submit"]').attr("disabled", true);
    };
})(jQuery);