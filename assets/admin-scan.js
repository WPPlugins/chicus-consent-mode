/* Chicus Consent Mode – admin cookie scanner. Loads site pages in hidden iframes (scan mode = all accepted). */
(function () {
	'use strict';
	var S = window.FRCM_SCAN, btn = document.getElementById('frcm-scan'), st = document.getElementById('frcm-scan-status');
	if (!S || !btn) { return; }

	function vendorFor(host, url) {
		var keys = Object.keys(S.domains), i, j;
		for (i = 0; i < keys.length; i++) {
			var list = S.domains[keys[i]] || [];
			for (j = 0; j < list.length; j++) {
				if (list[j] && (host.indexOf(list[j]) !== -1 || url.indexOf(list[j]) !== -1)) { return keys[i]; }
			}
		}
		return null;
	}

	function scanPage(url) {
		return new Promise(function (resolve) {
			var f = document.createElement('iframe');
			f.style.cssText = 'position:absolute;left:-9999px;top:0;width:1280px;height:900px;border:0';
			f.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'frcm_scan=' + encodeURIComponent(S.token);
			var done = false;
			function collect() {
				if (done) { return; }
				done = true;
				var r = { cookies: [], storage: [], urls: [] };
				try {
					var doc = f.contentDocument, win = f.contentWindow;
					r.cookies = doc.cookie.split(';').map(function (c) { return c.split('=')[0].trim(); }).filter(Boolean);
					try { r.storage = Object.keys(win.localStorage); } catch (e) {}
					r.urls = win.performance.getEntriesByType('resource').map(function (e) { return e.name; });
				} catch (e) {}
				f.parentNode.removeChild(f);
				resolve(r);
			}
			f.onload = function () {
				try { f.contentWindow.scrollTo(0, 3000); } catch (e) {}
				setTimeout(collect, 8000);
			};
			setTimeout(collect, 25000);
			document.body.appendChild(f);
		});
	}

	btn.addEventListener('click', function () {
		btn.disabled = true;
		var cookies = {}, storage = {}, vendors = {}, hosts = {}, n = 0;
		var pages = S.pages.slice();
		function next() {
			var url = pages.shift();
			if (!url) { return finish(); }
			n++;
			st.textContent = 'Scanning page ' + n + ' of ' + S.pages.length + '…';
			scanPage(url).then(function (r) {
				r.cookies.forEach(function (c) { cookies[c] = 1; });
				r.storage.forEach(function (c) { storage[c] = 1; });
				r.urls.forEach(function (u) {
					var host;
					try { host = new URL(u).hostname; } catch (e) { return; }
					var v = vendorFor(host, u);
					if (v) { vendors[v] = 1; return; }
					if (host && host !== S.host && host.replace(/^www\./, '') !== S.host.replace(/^www\./, '') &&
						!/(^|\.)(gstatic\.com|googleapis\.com|cloudflare\.com|jsdelivr\.net|cdnjs\.cloudflare\.com|w\.org|wp\.com|gravatar\.com)$/.test(host)) {
						hosts[host] = 1;
					}
				});
				next();
			});
		}
		function finish() {
			st.textContent = 'Saving…';
			var body = new FormData();
			body.append('action', 'frcm_save_scan');
			body.append('nonce', S.nonce);
			body.append('data', JSON.stringify({ pages: n, cookies: Object.keys(cookies), storage: Object.keys(storage), vendors: Object.keys(vendors), hosts: Object.keys(hosts) }));
			fetch(S.ajax, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
				st.textContent = j && j.success ? 'Done: ' + j.data.found + ' known cookies, ' + j.data.unknown + ' unclassified. Reloading…' : 'Error while saving.';
				if (j && j.success) { setTimeout(function () { location.reload(); }, 1200); }
				btn.disabled = false;
			});
		}
		next();
	});
})();
