/*
 * Seller reports: filter bar behaviour and a small dependency-free SVG chart.
 *
 * Each [data-chart] element reads its data from a <script type="application/json"> block:
 *   { labels: [...], series: { key: { label, format: 'money'|'number', values: [...] } } }
 * data-series lists the series keys to draw, data-kind is line | area | bar.
 * Tabs ([data-chart-tabs="<chart id>"] buttons with data-series / data-kind) switch series.
 */
(function () {
    'use strict';

    var SVG = 'http://www.w3.org/2000/svg';
    var COLORS = ['--series-1', '--series-2', '--series-3'];
    var money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var moneyShort = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', notation: 'compact', maximumFractionDigits: 1 });
    var count = new Intl.NumberFormat('en-PH');
    var countShort = new Intl.NumberFormat('en-PH', { notation: 'compact', maximumFractionDigits: 1 });

    function fmt(value, format, short) {
        if (value === null || value === undefined) return '—';
        if (format === 'money') return (short ? moneyShort : money).format(value);
        return (short ? countShort : count).format(value);
    }

    /** A "nice" axis maximum and step: 1, 2, 2.5 or 5 times a power of ten. */
    function niceScale(max, ticks) {
        if (!(max > 0)) return { max: ticks, step: 1 };
        var raw = max / ticks;
        var power = Math.pow(10, Math.floor(Math.log10(raw)));
        var steps = [1, 2, 2.5, 5, 10];
        var step = power;
        for (var i = 0; i < steps.length; i++) {
            if (steps[i] * power >= raw) { step = steps[i] * power; break; }
        }
        return { max: step * ticks, step: step };
    }

    function el(name, attrs, parent) {
        var node = document.createElementNS(SVG, name);
        for (var key in attrs) node.setAttribute(key, attrs[key]);
        if (parent) parent.appendChild(node);
        return node;
    }

    function Chart(box) {
        this.box = box;
        this.plot = box.querySelector('[data-chart-plot]');
        this.tip = box.querySelector('[data-chart-tip]');
        this.legend = box.querySelector('[data-chart-legend]');
        this.empty = box.querySelector('[data-chart-empty]');
        var source = document.getElementById(box.getAttribute('data-source'));
        this.data = source ? JSON.parse(source.textContent) : { labels: [], series: {} };
        this.keys = (box.getAttribute('data-series') || '').split(',').filter(Boolean);
        this.kind = box.getAttribute('data-kind') || 'line';
        this.active = -1;
        var style = getComputedStyle(box);
        this.colors = COLORS.map(function (name) { return style.getPropertyValue(name).trim() || '#0b8f16'; });
    }

    Chart.prototype.show = function (keys, kind) {
        this.keys = keys;
        this.kind = kind;
        this.active = -1;
        this.render();
    };

    Chart.prototype.series = function () {
        var self = this;
        return this.keys
            .filter(function (key) { return self.data.series[key]; })
            .map(function (key, i) {
                var s = self.data.series[key];
                return { key: key, label: s.label, format: s.format, values: s.values, color: self.colors[i % self.colors.length] };
            });
    };

    Chart.prototype.render = function () {
        var self = this;
        var series = this.series();
        var labels = this.data.labels || [];
        var n = labels.length;
        this.plot.textContent = '';
        this.tip.hidden = true;

        var hasData = series.some(function (s) { return s.values.some(function (v) { return v; }); });
        this.empty.hidden = hasData;

        // Legend only when there is more than one series.
        this.legend.textContent = '';
        if (series.length > 1) {
            series.forEach(function (s) {
                var item = document.createElement('span');
                var swatch = document.createElement('i');
                swatch.style.background = s.color;
                item.appendChild(swatch);
                item.appendChild(document.createTextNode(s.label));
                self.legend.appendChild(item);
            });
        }
        // An empty period shows only the message, not a flat line at zero.
        if (!n || !hasData) return;

        var width = Math.max(this.plot.clientWidth || 600, 280);
        var height = 260;
        var pad = { top: 12, right: 12, bottom: 28, left: 64 };
        var w = width - pad.left - pad.right;
        var h = height - pad.top - pad.bottom;
        var format = series.length ? series[0].format : 'number';

        var max = 0;
        series.forEach(function (s) { s.values.forEach(function (v) { if (v > max) max = v; }); });
        var scale = niceScale(max, 4);
        if (format === 'number' && scale.step < 1) scale = { max: 4, step: 1 };

        var svg = el('svg', { viewBox: '0 0 ' + width + ' ' + height, width: width, height: height, tabindex: '0', 'aria-hidden': 'true', focusable: 'true' });
        this.plot.appendChild(svg);
        var y = function (v) { return pad.top + h - (v / scale.max) * h; };
        var band = w / n;
        var x = function (i) { return pad.left + band * i + band / 2; };

        // Grid and y axis
        for (var t = 0; t <= scale.max + 1e-9; t += scale.step) {
            el('line', { x1: pad.left, x2: width - pad.right, y1: y(t), y2: y(t), class: 'chart-grid' }, svg);
            el('text', { x: pad.left - 8, y: y(t) + 4, 'text-anchor': 'end', class: 'chart-axis' }, svg).textContent = fmt(t, format, true);
        }

        // X labels, thinned so they never collide (~70px each)
        var every = Math.max(1, Math.ceil(n / Math.max(1, Math.floor(w / 70))));
        labels.forEach(function (label, i) {
            if (i % every !== 0 && i !== n - 1) return;
            if (i === n - 1 && i % every !== 0 && (n - 1) % every < every / 2) return;
            el('text', { x: x(i), y: height - 8, 'text-anchor': 'middle', class: 'chart-axis' }, svg).textContent = label;
        });

        if (this.kind === 'bar') {
            var groupWidth = Math.min(band * 0.7, 48);
            var barWidth = Math.max(2, (groupWidth - 2 * (series.length - 1)) / series.length);
            series.forEach(function (s, si) {
                s.values.forEach(function (v, i) {
                    if (!v) return;
                    var bx = x(i) - groupWidth / 2 + si * (barWidth + 2);
                    var by = y(v);
                    var bh = pad.top + h - by;
                    var r = Math.min(4, barWidth / 2, bh);
                    // Rounded top, square bottom on the baseline.
                    var d = 'M' + bx + ',' + (pad.top + h) + 'V' + (by + r) + 'Q' + bx + ',' + by + ' ' + (bx + r) + ',' + by +
                        'H' + (bx + barWidth - r) + 'Q' + (bx + barWidth) + ',' + by + ' ' + (bx + barWidth) + ',' + (by + r) + 'V' + (pad.top + h) + 'Z';
                    el('path', { d: d, fill: s.color }, svg);
                });
            });
        } else {
            series.forEach(function (s) {
                // Nulls (e.g. no paid orders for an average) break the line instead of dropping to zero.
                var segments = [[]];
                s.values.forEach(function (v, i) {
                    if (v === null || v === undefined) { if (segments[segments.length - 1].length) segments.push([]); return; }
                    segments[segments.length - 1].push([x(i), y(v)]);
                });
                segments.forEach(function (pts) {
                    if (!pts.length) return;
                    var line = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ',' + p[1].toFixed(1); }).join('');
                    if (self.kind === 'area' && series.length === 1 && pts.length > 1) {
                        el('path', { d: line + 'L' + pts[pts.length - 1][0] + ',' + (pad.top + h) + 'L' + pts[0][0] + ',' + (pad.top + h) + 'Z', fill: s.color, 'fill-opacity': '0.12' }, svg);
                    }
                    el('path', { d: line, fill: 'none', stroke: s.color, 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }, svg);
                    if (pts.length === 1 || n <= 31) {
                        pts.forEach(function (p) { el('circle', { cx: p[0], cy: p[1], r: n <= 31 ? 3 : 4, fill: s.color, stroke: '#fff', 'stroke-width': 2 }, svg); });
                    }
                });
            });
        }

        // Hover layer: crosshair + tooltip, also driven by arrow keys.
        var cross = el('line', { y1: pad.top, y2: pad.top + h, stroke: '#98a2b3', 'stroke-dasharray': '3 3', visibility: 'hidden' }, svg);
        var hit = el('rect', { x: pad.left, y: pad.top, width: w, height: h, fill: 'transparent' }, svg);

        var showAt = function (i) {
            if (i < 0 || i >= n) return;
            self.active = i;
            cross.setAttribute('x1', x(i));
            cross.setAttribute('x2', x(i));
            cross.setAttribute('visibility', 'visible');
            self.tip.textContent = '';
            var title = document.createElement('b');
            title.textContent = labels[i];
            self.tip.appendChild(title);
            series.forEach(function (s) {
                var row = document.createElement('div');
                var name = document.createElement('span');
                var dot = document.createElement('i');
                dot.style.background = s.color;
                name.appendChild(dot);
                name.appendChild(document.createTextNode(s.label));
                var value = document.createElement('em');
                value.textContent = fmt(s.values[i], s.format, false);
                row.appendChild(name);
                row.appendChild(value);
                self.tip.appendChild(row);
            });
            self.tip.hidden = false;
            var scaleX = self.plot.clientWidth / width;
            var left = x(i) * scaleX + self.plot.offsetLeft + 12;
            if (left + self.tip.offsetWidth > self.box.clientWidth) left = x(i) * scaleX + self.plot.offsetLeft - self.tip.offsetWidth - 12;
            self.tip.style.left = Math.max(0, left) + 'px';
            self.tip.style.top = (self.plot.offsetTop + pad.top) + 'px';
        };
        var hide = function () { cross.setAttribute('visibility', 'hidden'); self.tip.hidden = true; };

        hit.addEventListener('mousemove', function (e) {
            var rect = svg.getBoundingClientRect();
            var px = (e.clientX - rect.left) * (width / rect.width) - pad.left;
            showAt(Math.min(n - 1, Math.max(0, Math.floor(px / band))));
        });
        hit.addEventListener('mouseleave', hide);
        svg.addEventListener('blur', hide);
        svg.addEventListener('focus', function () { showAt(self.active >= 0 ? self.active : n - 1); });
        svg.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                showAt(Math.min(n - 1, Math.max(0, (self.active < 0 ? n - 1 : self.active) + (e.key === 'ArrowRight' ? 1 : -1))));
            } else if (e.key === 'Escape') {
                hide();
            }
        });
    };

    function initCharts() {
        document.querySelectorAll('[data-chart]').forEach(function (box) {
            var chart = new Chart(box);
            chart.render();

            var tabs = document.querySelector('[data-chart-tabs="' + box.id + '"]');
            if (tabs) {
                tabs.querySelectorAll('button[data-series]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        tabs.querySelectorAll('button').forEach(function (b) {
                            b.classList.toggle('is-on', b === button);
                            b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
                        });
                        chart.show(button.getAttribute('data-series').split(','), button.getAttribute('data-kind') || 'line');
                    });
                });
            }

            var lastWidth = box.clientWidth;
            if ('ResizeObserver' in window) {
                new ResizeObserver(function () {
                    if (Math.abs(box.clientWidth - lastWidth) > 4) { lastWidth = box.clientWidth; chart.render(); }
                }).observe(box);
            }
        });
    }

    function initFilters() {
        var form = document.querySelector('[data-report-filters]');
        if (form) {
            var range = form.querySelector('[data-range]');
            var custom = form.querySelector('[data-custom-range]');
            range.addEventListener('change', function () {
                if (range.value === 'custom') {
                    custom.hidden = false;
                    custom.querySelector('input').focus();
                } else {
                    form.submit();
                }
            });
            form.querySelectorAll('input[name="group"]').forEach(function (radio) {
                radio.addEventListener('change', function () { form.submit(); });
            });
        }
        document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
            select.addEventListener('change', function () { select.form.submit(); });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initFilters(); initCharts(); });
    } else {
        initFilters();
        initCharts();
    }
})();
