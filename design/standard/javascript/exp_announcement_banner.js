/*!
 * exp_announcement_banner: draws the site's announcement banners into the region of the page.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version), see LICENSE
 *
 * The region (design:exp_announcement_banner/region.tpl) carries the endpoint, the page's path string and the words.
 * The script reads the cached list of live banners for the siteaccess, keeps those meant for this page and not
 * dismissed in their current version, and draws them. A dismissal is stored per banner as "<object id>.<version>":
 * when an editor publishes a new version, the token changes and the banner shows again to everyone.
 *
 * Keyboard: every dismiss button is a real button (Tab, Enter, Space); Escape inside a dismissible banner dismisses
 * it. Focus then moves to the next banner, else to the region, and a polite status line says it was dismissed.
 * No inline styles: state is classes and the hidden attribute only.
 */
(function (window, document) {
    'use strict';

    var STORE_KEY = 'exp-announcement-dismissed';
    var COOKIE = 'exp_ab_dismissed';
    var COOKIE_DAYS = 365;

    function cookieRead() {
        var parts = document.cookie ? document.cookie.split(';') : [];
        for (var i = 0; i < parts.length; i++) {
            var p = parts[i].replace(/^\s+/, '');
            if (p.indexOf(COOKIE + '=') === 0) {
                var map = {};
                var items = decodeURIComponent(p.substring(COOKIE.length + 1)).split(',');
                for (var j = 0; j < items.length; j++) {
                    var kv = items[j].split(':');
                    if (kv.length === 2 && /^\d+$/.test(kv[0])) { map[kv[0]] = kv[1]; }
                }
                return map;
            }
        }
        return {};
    }

    function cookieWrite(map) {
        var items = [];
        for (var id in map) {
            if (Object.prototype.hasOwnProperty.call(map, id)) { items.push(id + ':' + map[id]); }
        }
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = COOKIE + '=' + encodeURIComponent(items.join(',')) + '; Max-Age=' + (COOKIE_DAYS * 86400) +
            '; Path=/; SameSite=Lax' + secure;
    }

    /** Storage of dismissals: localStorage when allowed and asked for, else a first-party cookie. */
    function makeStore(kind) {
        var useLocal = kind !== 'cookie';
        if (useLocal) {
            try {
                window.localStorage.setItem(STORE_KEY + '-probe', '1');
                window.localStorage.removeItem(STORE_KEY + '-probe');
            } catch (e) {
                useLocal = false;
            }
        }
        return {
            read: function () {
                if (!useLocal) { return cookieRead(); }
                try {
                    var map = JSON.parse(window.localStorage.getItem(STORE_KEY) || '{}');
                    return map && typeof map === 'object' ? map : {};
                } catch (e) {
                    return {};
                }
            },
            write: function (map) {
                if (!useLocal) { cookieWrite(map); return; }
                try { window.localStorage.setItem(STORE_KEY, JSON.stringify(map)); } catch (e) { cookieWrite(map); }
            }
        };
    }

    function isForPath(banner, pagePath) {
        if (!banner.paths || !banner.paths.length) { return true; }
        if (!pagePath) { return false; }
        for (var i = 0; i < banner.paths.length; i++) {
            if (banner.paths[i] && pagePath.indexOf(banner.paths[i]) === 0) { return true; }
        }
        return false;
    }

    function isLive(banner, serverNow) {
        if (banner.start && serverNow < banner.start) { return false; }
        if (banner.end && serverNow >= banner.end) { return false; }
        return true;
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined && text !== null) { node.textContent = text; }
        return node;
    }

    /** The same markup as banner.tpl, built with textContent only (no HTML from the server is parsed). */
    function build(banner, labels) {
        var box = el('div', 'exp-ab exp-ab--' + banner.severity);
        box.setAttribute('data-id', String(banner.id));
        box.setAttribute('data-token', banner.token);
        if (banner.severity === 'critical') { box.setAttribute('role', 'alert'); }

        var icon = el('span', 'exp-ab__icon');
        icon.setAttribute('aria-hidden', 'true');
        box.appendChild(icon);

        var body = el('div', 'exp-ab__body');
        var heading = el('p', 'exp-ab__heading');
        heading.appendChild(el('span', 'exp-ab__label', (labels[banner.severity] || banner.severity) + ':'));
        heading.appendChild(document.createTextNode(' '));
        heading.appendChild(el('strong', 'exp-ab__title', banner.title));
        body.appendChild(heading);

        if (banner.message) {
            var message = el('p', 'exp-ab__message');
            var lines = banner.message.split('\n');
            for (var i = 0; i < lines.length; i++) {
                if (i > 0) { message.appendChild(document.createElement('br')); }
                message.appendChild(document.createTextNode(lines[i]));
            }
            body.appendChild(message);
        }
        if (banner.link && banner.link.url) {
            var more = el('p', 'exp-ab__more');
            var a = el('a', 'exp-ab__link', banner.link.text || labels.more);
            a.setAttribute('href', banner.link.url);
            more.appendChild(a);
            body.appendChild(more);
        }
        box.appendChild(body);

        if (banner.dismissible) {
            var close = el('button', 'exp-ab__close');
            close.setAttribute('type', 'button');
            close.setAttribute('aria-label', labels.dismiss + ': ' + banner.title);
            var x = el('span', '', '×');
            x.setAttribute('aria-hidden', 'true');
            close.appendChild(x);
            box.appendChild(close);
        }
        return box;
    }

    function Region(root) {
        this.root = root;
        this.list = root.querySelector('.exp-ab-list');
        this.status = root.querySelector('.exp-ab-status');
        this.store = makeStore(root.getAttribute('data-storage') || 'local');
        this.labels = {
            info: root.getAttribute('data-label-info') || 'Information',
            warning: root.getAttribute('data-label-warning') || 'Warning',
            critical: root.getAttribute('data-label-critical') || 'Critical',
            dismiss: root.getAttribute('data-label-dismiss') || 'Dismiss announcement',
            dismissed: root.getAttribute('data-label-dismissed') || 'Announcement dismissed.',
            more: root.getAttribute('data-label-more') || 'Read more'
        };
    }

    Region.prototype.dismissed = function () {
        return this.store.read();
    };

    Region.prototype.dismiss = function (box) {
        var id = box.getAttribute('data-id');
        var token = box.getAttribute('data-token');
        var map = this.dismissed();
        map[id] = token;
        this.store.write(map);

        var next = box.nextElementSibling || box.previousElementSibling;
        box.parentNode.removeChild(box);
        this.update();
        if (this.status) { this.status.textContent = this.labels.dismissed; }
        // Focus never falls back to <body>: the next banner's dismiss button, else the region itself (tabindex=-1)
        var nextButton = next ? next.querySelector('.exp-ab__close') : null;
        (nextButton || this.root).focus();
    };

    /** Marks the region empty or not, so the stylesheet can collapse it. */
    Region.prototype.update = function () {
        var has = !!this.list.querySelector('.exp-ab');
        this.root.className = this.root.className.replace(/\s*\bexp-ab-region--has-banners\b/g, '') +
            (has ? ' exp-ab-region--has-banners' : '');
    };

    Region.prototype.wire = function () {
        var self = this;
        this.root.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('.exp-ab__close') : null;
            if (button && self.root.contains(button)) {
                self.dismiss(button.closest('.exp-ab'));
            }
        });
        this.root.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' && event.key !== 'Esc') { return; }
            var box = event.target.closest ? event.target.closest('.exp-ab') : null;
            if (box && box.querySelector('.exp-ab__close')) {
                event.preventDefault();
                self.dismiss(box);
            }
        });
    };

    /** Banners drawn by server.tpl: drop the ones dismissed in their current version, keep the rest. */
    Region.prototype.hydrate = function () {
        var map = this.dismissed();
        var boxes = this.list.querySelectorAll('.exp-ab');
        for (var i = 0; i < boxes.length; i++) {
            var id = boxes[i].getAttribute('data-id');
            if (map[id] && map[id] === boxes[i].getAttribute('data-token') && boxes[i].querySelector('.exp-ab__close')) {
                boxes[i].parentNode.removeChild(boxes[i]);
            }
        }
        this.update();
    };

    Region.prototype.render = function (data) {
        var map = this.dismissed();
        var pagePath = this.root.getAttribute('data-path') || '';
        var skew = (data.now || 0) - Math.floor(Date.now() / 1000);
        var serverNow = Math.floor(Date.now() / 1000) + skew;
        var keep = {};
        var banners = data.banners || [];
        for (var i = 0; i < banners.length; i++) {
            var b = banners[i];
            keep[b.id] = true;
            if (!isForPath(b, pagePath) || !isLive(b, serverNow)) { continue; }
            if (b.dismissible && map[b.id] === b.token) { continue; }
            this.list.appendChild(build(b, this.labels));
        }
        // Forget dismissals of banners that are gone, so the stored list stays small
        var changed = false;
        for (var id in map) {
            if (Object.prototype.hasOwnProperty.call(map, id) && !keep[id]) { delete map[id]; changed = true; }
        }
        if (changed) { this.store.write(map); }
        this.update();
    };

    Region.prototype.load = function () {
        var self = this;
        var url = this.root.getAttribute('data-exp-announcements');
        if (!url) { return; }
        var xhr = new XMLHttpRequest();
        xhr.open('GET', url, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.onload = function () {
            if (xhr.status !== 200) { return; }
            try { self.render(JSON.parse(xhr.responseText)); } catch (e) { /* a broken answer draws nothing */ }
        };
        xhr.send();
    };

    function start() {
        var regions = document.querySelectorAll('[data-exp-announcements]');
        for (var i = 0; i < regions.length; i++) {
            var root = regions[i];
            if (root.getAttribute('data-exp-ab-ready')) { continue; }
            root.setAttribute('data-exp-ab-ready', '1');
            var region = new Region(root);
            region.wire();
            if (root.getAttribute('data-rendered') === 'server') { region.hydrate(); } else { region.load(); }
        }
    }

    window.expAnnouncementBanner = { start: start, isForPath: isForPath, isLive: isLive };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}(window, document));
