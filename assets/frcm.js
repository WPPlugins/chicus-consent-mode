/*! Chicus Consent Mode 1.1.0 (made by chicus.ro) – cookie banner, Consent Mode v2, script unblocking. */
(function (w, d) {
	'use strict';
	var C = w.FRCM_CFG;
	if (!C || w.ChicusConsentMode) { return; }
	var T = C.t || {};
	(function () {
		var pl = String(d.documentElement.getAttribute('lang') || '').slice(0, 2).toLowerCase();
		if (C.tAll && pl && pl !== C.lang) {
			var pick = C.tAll[pl] ? pl : 'en';
			if (C.tAll[pick]) { T = C.tAll[pick]; C.lang = pick; }
		}
	})();
	var state = w.FRCM_STATE || null; // {r, c:{p,s,m}, id, t}
	var listeners = [];
	var root, bannerEl, reopenEl;
	var CATS = ['preferences', 'statistics', 'marketing'];
	var KEY = { preferences: 'p', statistics: 's', marketing: 'm' };

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function uid() {
		if (w.crypto && w.crypto.randomUUID) { return w.crypto.randomUUID(); }
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });
	}
	function granted(cat) { return !!(state && state.c && state.c[KEY[cat]]); }

	/* ---------- cookies ---------- */
	function setCookie(name, val, days) {
		var exp = new Date(Date.now() + days * 864e5).toUTCString();
		d.cookie = name + '=' + encodeURIComponent(val) + '; expires=' + exp + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
	}
	function delCookie(name) {
		var host = location.hostname, parts = host.split('.'), domains = [''], i;
		for (i = 0; i < parts.length - 1; i++) { domains.push('.' + parts.slice(i).join('.')); }
		d.cookie.split(';').forEach(function (kv) {
			var n = kv.split('=')[0].trim();
			var match = name.slice(-1) === '*' ? n.indexOf(name.slice(0, -1)) === 0 : n === name;
			if (!match) { return; }
			domains.forEach(function (dom) {
				d.cookie = n + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (dom ? '; domain=' + dom : '');
			});
		});
	}

	/* ---------- vendor signals ---------- */
	function signal(c, isUpdate) {
		var map = w.FRCM_MAP(c);
		if (typeof w.gtag === 'function') {
			w.gtag('consent', 'update', map);
			if (C.redact) { w.gtag('set', 'ads_data_redaction', !c.m); }
		}
		try { w.clarity('consentv2', { ad_Storage: c.m ? 'granted' : 'denied', analytics_Storage: c.s ? 'granted' : 'denied' }); } catch (e) {}
		var free = C.free || [];
		try { if (free.indexOf('bing') < 0) { w.uetq = w.uetq || []; w.uetq.push('consent', 'update', { ad_storage: c.m ? 'granted' : 'denied' }); } } catch (e) {}
		try { if (free.indexOf('meta') < 0 && typeof w.fbq === 'function') { w.fbq('consent', c.m ? 'grant' : 'revoke'); } } catch (e) {}
		try { if (free.indexOf('tiktok') < 0 && w.ttq) { if (c.m && w.ttq.grantConsent) { w.ttq.grantConsent(); } else if (!c.m && w.ttq.revokeConsent) { w.ttq.revokeConsent(); } } } catch (e) {}
		var dl = w.dataLayer = w.dataLayer || [];
		dl.push({ event: isUpdate ? 'frcm_consent_update' : 'frcm_consent_ready', frcm_consent: { preferences: !!c.p, statistics: !!c.s, marketing: !!c.m } });
		if (C.compat) {
			if (c.p) { dl.push({ event: 'cookie_consent_preferences' }); }
			if (c.s) { dl.push({ event: 'cookie_consent_statistics' }); }
			if (c.m) { dl.push({ event: 'cookie_consent_marketing' }); }
			dl.push({ event: 'cookie_consent_update' });
		}
		try { w.dispatchEvent(new CustomEvent('frcm:consent', { detail: { preferences: !!c.p, statistics: !!c.s, marketing: !!c.m, update: !!isUpdate } })); } catch (e) {}
		listeners.forEach(function (fn) { try { fn(api.get()); } catch (e) {} });
	}

	/* ---------- unblocking ---------- */
	function catAllowed(cat) { return cat === 'necessary' || granted(cat); }
	function runScripts() {
		var list = Array.prototype.slice.call(d.querySelectorAll('script[type="text/plain"][data-frcm-category]'));
		var queue = list.filter(function (s) { return catAllowed(s.getAttribute('data-frcm-category')) && !s.getAttribute('data-frcm-done'); });
		function next() {
			var old = queue.shift();
			if (!old) { return; }
			old.setAttribute('data-frcm-done', '1');
			var s = d.createElement('script');
			var origType = old.getAttribute('data-frcm-type');
			Array.prototype.forEach.call(old.attributes, function (a) {
				if (/^(type|data-frcm-|src$|data-src$)/.test(a.name)) { return; }
				s.setAttribute(a.name, a.value);
			});
			if (origType && origType !== 'litespeed/javascript') { s.type = origType; }
			var src = old.getAttribute('data-frcm-src') || old.getAttribute('data-src');
			if (src) {
				var done = false, fin = function () { if (!done) { done = true; next(); } };
				s.onload = fin; s.onerror = fin; setTimeout(fin, 2500);
				s.src = src;
				old.parentNode.insertBefore(s, old.nextSibling);
			} else {
				s.text = old.text;
				old.parentNode.insertBefore(s, old.nextSibling);
				next();
			}
		}
		next();
		loadEmbeds(false);
	}

	function loadEmbed(f) {
		var ph = f.previousElementSibling;
		if (ph && ph.className === 'frcm-embed') { ph.parentNode.removeChild(ph); }
		f.style.display = f.getAttribute('data-frcm-display') || '';
		f.setAttribute('src', f.getAttribute('data-frcm-src'));
		f.removeAttribute('data-frcm-src');
	}
	function loadEmbeds(placeholders) {
		Array.prototype.forEach.call(d.querySelectorAll('iframe[data-frcm-src]'), function (f) {
			if (catAllowed(f.getAttribute('data-frcm-category'))) { loadEmbed(f); return; }
			if (!placeholders || f.getAttribute('data-frcm-ph')) { return; }
			f.setAttribute('data-frcm-ph', '1');
			var ph = d.createElement('div');
			ph.className = 'frcm-embed';
			var wdt = f.getAttribute('width'), hgt = f.getAttribute('height');
			ph.style.width = wdt && !/%/.test(wdt) ? wdt + 'px' : '100%';
			ph.style.minHeight = (hgt && !/%/.test(hgt) ? hgt : 240) + 'px';
			ph.innerHTML = '<div>' + esc((T.embed || '%s').replace('%s', f.getAttribute('data-frcm-host') || '')) + '</div><button type="button">' + esc(T.embed_btn || 'Load') + '</button>';
			ph.querySelector('button').addEventListener('click', function () { loadEmbed(f); });
			f.setAttribute('data-frcm-display', f.style.display || '');
			f.style.display = 'none';
			f.parentNode.insertBefore(ph, f);
		});
	}

	/* ---------- save ---------- */
	function save(c, action) {
		var prev = state && state.c ? state.c : null;
		state = { r: C.rev, c: { p: c.p ? 1 : 0, s: c.s ? 1 : 0, m: c.m ? 1 : 0 }, id: (state && state.id) || uid(), t: Date.now() };
		w.FRCM_STATE = state;
		setCookie(C.cookie, JSON.stringify(state), C.life);
		signal(state.c, true);
		if (C.log && C.rest) {
			var body = JSON.stringify({ id: state.id, a: action, c: state.c, r: C.rev, l: C.lang, u: location.href.split('?')[0] });
			try { fetch(C.rest, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true, credentials: 'omit' }); } catch (e) {}
		}
		var downgraded = prev && ((prev.p && !c.p) || (prev.s && !c.s) || (prev.m && !c.m));
		if (downgraded) {
			[['p', 'preferences'], ['s', 'statistics'], ['m', 'marketing']].forEach(function (x) {
				if (prev[x[0]] && !c[x[0]]) { (C.del[x[1]] || []).forEach(delCookie); }
			});
			setTimeout(function () { location.reload(); }, 300);
			return;
		}
		runScripts();
	}

	/* ---------- UI ---------- */
	function ensureRoot() {
		if (root) { return root; }
		root = d.createElement('div');
		root.id = 'frcm-root';
		d.body.appendChild(root);
		return root;
	}
	function hide() {
		if (bannerEl) { bannerEl.parentNode.removeChild(bannerEl); bannerEl = null; }
		var ov = root && root.querySelector('.frcm-overlay');
		if (ov) { ov.parentNode.removeChild(ov); }
		showReopen();
	}
	function catRow(cat) {
		var on = granted(cat);
		return '<div class="frcm-cat"><div class="frcm-cat-h"><span>' + esc(T[cat]) + '</span>' +
			'<label class="frcm-switch"><input type="checkbox" data-cat="' + cat + '"' + (on ? ' checked' : '') + ' aria-label="' + esc(T[cat]) + '"><span></span></label></div>' +
			'<div class="frcm-cat-d">' + esc(T[cat + '_d']) + '</div></div>';
	}
	function render(showSettings) {
		ensureRoot();
		if (bannerEl) { bannerEl.parentNode.removeChild(bannerEl); }
		var pos = showSettings && C.pos === 'bar' ? 'modal' : C.pos;
		if (pos === 'modal' && !root.querySelector('.frcm-overlay')) {
			var ov = d.createElement('div'); ov.className = 'frcm-overlay'; root.appendChild(ov);
		}
		var policy = C.policy ? ' <a href="' + esc(C.policy) + '">' + esc(T.policy) + '</a>' : '';
		var credit = C.credit ? '<span class="frcm-credit">made by <a href="https://chicus.ro" target="_blank" rel="noopener">chicus.ro</a></span>' : '';
		var cats = '';
		if (showSettings) {
			cats = '<div class="frcm-cats"><div class="frcm-cat"><div class="frcm-cat-h"><span>' + esc(T.necessary) + '</span><span class="frcm-always">' + esc(T.always_on) + '</span></div><div class="frcm-cat-d">' + esc(T.necessary_d) + '</div></div>' +
				CATS.map(catRow).join('') + '</div>';
		}
		var buttons = showSettings
			? '<button type="button" class="frcm-btn" data-act="reject">' + esc(T.reject) + '</button><button type="button" class="frcm-btn" data-act="save">' + esc(T.save) + '</button><button type="button" class="frcm-btn" data-act="accept">' + esc(T.accept) + '</button>'
			: '<button type="button" class="frcm-btn" data-act="reject">' + esc(T.reject) + '</button><button type="button" class="frcm-btn" data-act="accept">' + esc(T.accept) + '</button><button type="button" class="frcm-link" data-act="settings">' + esc(T.settings) + '</button>';
		bannerEl = d.createElement('div');
		bannerEl.className = 'frcm-banner frcm-pos-' + pos;
		bannerEl.setAttribute('role', 'dialog');
		bannerEl.setAttribute('aria-modal', pos === 'modal' ? 'true' : 'false');
		bannerEl.setAttribute('aria-labelledby', 'frcm-title');
		bannerEl.innerHTML = '<div class="frcm-main"><div class="frcm-text"><p class="frcm-title" id="frcm-title">' + esc(T.title) + '</p><p class="frcm-body">' + esc(T.body) + policy + '</p>' + cats + credit + '</div><div class="frcm-row">' + buttons + '</div></div>';
		root.appendChild(bannerEl);
		bannerEl.addEventListener('click', function (e) {
			var a = e.target.getAttribute && e.target.getAttribute('data-act');
			if (!a) { return; }
			if (a === 'settings') { render(true); return; }
			if (a === 'accept') { save({ p: 1, s: 1, m: 1 }, 'accept_all'); }
			if (a === 'reject') { save({ p: 0, s: 0, m: 0 }, 'reject_all'); }
			if (a === 'save') {
				var c = {};
				Array.prototype.forEach.call(bannerEl.querySelectorAll('input[data-cat]'), function (i) { c[KEY[i.getAttribute('data-cat')]] = i.checked ? 1 : 0; });
				var all = c.p && c.s && c.m, none = !c.p && !c.s && !c.m;
				save(c, all ? 'accept_all' : (none ? 'reject_all' : 'custom'));
			}
			hide();
		});
		var first = bannerEl.querySelector('button');
		if (first && first.focus) { try { first.focus({ preventScroll: true }); } catch (e) {} }
		if (reopenEl) { reopenEl.style.display = 'none'; }
	}
	function showReopen() {
		if (!C.reopen) { return; }
		ensureRoot();
		if (!reopenEl) {
			reopenEl = d.createElement('button');
			reopenEl.type = 'button';
			reopenEl.className = 'frcm-reopen frcm-' + C.reopenPos;
			reopenEl.setAttribute('aria-label', T.reopen || 'Cookie settings');
			reopenEl.title = T.reopen || 'Cookie settings';
			reopenEl.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 10 10 3 3 0 0 1-3-3 3 3 0 0 1-3-3 3 3 0 0 1-2-3.8A10 10 0 0 0 12 2zm-4 7a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm2 6a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm6 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm-3-4a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>';
			reopenEl.addEventListener('click', function () { render(true); });
			root.appendChild(reopenEl);
		}
		reopenEl.style.display = '';
	}

	/* ---------- public API ---------- */
	var api = w.ChicusConsentMode = {
		open: function () { render(true); },
		get: function () { return state ? { preferences: !!state.c.p, statistics: !!state.c.s, marketing: !!state.c.m, id: state.id } : null; },
		has: function (cat) { return cat === 'necessary' || granted(cat); },
		accept: function () { save({ p: 1, s: 1, m: 1 }, 'accept_all'); hide(); },
		reject: function () { save({ p: 0, s: 0, m: 0 }, 'reject_all'); hide(); },
		onChange: function (fn) { if (typeof fn === 'function') { listeners.push(fn); } }
	};

	// Optional implied consent: the first click outside the banner or a scroll counts as acceptance.
	function impliedConsent() {
		var done = false;
		function give() {
			if (done || state) { return; }
			done = true;
			save({ p: 1, s: 1, m: 1 }, 'implied');
			hide();
		}
		d.addEventListener('click', function (e) {
			var t = e.target;
			if (root && t && root.contains(t)) { return; }
			give();
		}, true);
		w.addEventListener('scroll', function () {
			if ((w.pageYOffset || d.documentElement.scrollTop) > 250) { give(); }
		}, { passive: true });
	}

	function boot() {
		if (C.test) {
			ensureRoot();
			var b = d.createElement('div'); b.className = 'frcm-test'; b.textContent = 'Chicus Consent Mode – TEST MODE'; root.appendChild(b);
		}
		loadEmbeds(true);
		if (C.scan) { runScripts(); return; }
		if (state) {
			signal(state.c, false);
			runScripts();
			showReopen();
		} else {
			render(false);
			if (C.implied) { impliedConsent(); }
		}
		d.addEventListener('click', function (e) {
			var t = e.target && e.target.closest ? e.target.closest('.frcm-open,[href="#frcm-settings"]') : null;
			if (t) { e.preventDefault(); render(true); }
		});
	}
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})(window, document);
