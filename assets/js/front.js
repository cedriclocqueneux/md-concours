/* MD Concours – widget public. Aucune dépendance. */
(function () {
	'use strict';

	var CONF = window.MDC_FRONT || {};
	var API = String(CONF.api || '').replace(/\/$/, '');
	var enc = encodeURIComponent;

	/* Texts in the page language (sent by PHP with each widget), locale for dates and plurals. */
	var I = {}, LANG = document.documentElement.lang || 'en', LOCALE = '';

	/* fmt('%1$s of %2$s', a, b) or fmt('%s', a): replaces %s, %d and %1$s… */
	function fmt(str) {
		var args = Array.prototype.slice.call(arguments, 1), i = 0;
		return String(str === undefined ? '' : str).replace(/%(?:(\d+)\$)?[sd]/g, function (m, n) {
			var v = n ? args[+n - 1] : args[i++];
			return v === undefined ? '' : String(v);
		});
	}

	/* ---------------------------------------------------------- Outils */

	function h(tag, attrs, kids) {
		var e = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			var v = attrs[k];
			if (v === null || v === undefined || v === false) { return; }
			if (k === 'class') { e.className = v; }
			else if (k === 'text') { e.textContent = v; }
			else if (k.indexOf('on') === 0) { e.addEventListener(k.slice(2), v); }
			else { e.setAttribute(k, v === true ? '' : v); }
		});
		(kids || []).forEach(function (c) {
			if (c === null || c === undefined || c === false) { return; }
			e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
		});
		return e;
	}

	function api(path, data) {
		if (LOCALE) { data.locale = LOCALE; }
		return fetch(API + path, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'omit',
			body: JSON.stringify(data)
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) {
					var err = new Error(j && j.message ? j.message : I.error);
					err.status = r.status;
					throw err;
				}
				return j;
			});
		}, function () {
			throw new Error(I.offline);
		});
	}

	var store = {
		get: function (k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
		set: function (k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* navigation privée */ } },
		del: function (k) { try { window.localStorage.removeItem(k); } catch (e) { /* rien */ } }
	};

	function plural(n) {
		var f = I.entries || { one: '%s', other: '%s' }, k = 'other';
		try { k = new Intl.PluralRules(LANG).select(n) === 'one' ? 'one' : 'other'; } catch (e) { k = n === 1 ? 'one' : 'other'; }
		return fmt(f[k], n);
	}
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function duration(d, short) {
		var j = Math.floor(d / 86400), hh = Math.floor((d % 86400) / 3600), m = Math.floor((d % 3600) / 60), s = d % 60;
		if (j > 0) { return short && I.duration_short ? fmt(I.duration_short, j, pad(hh)) : fmt(I.duration, j, pad(hh), pad(m)); }
		return pad(hh) + ':' + pad(m) + ':' + pad(s);
	}
	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(text); }
		return new Promise(function (resolve) {
			var t = h('textarea', { style: 'position:fixed;opacity:0' });
			t.value = text; document.body.appendChild(t); t.select();
			try { document.execCommand('copy'); } catch (e) { /* rien */ }
			document.body.removeChild(t); resolve();
		});
	}
	function dayLabel(iso) {
		var p = iso.split('-');
		var d = new Date(+p[0], +p[1] - 1, +p[2], 12);
		try { return d.toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }); } catch (e) { return iso; }
	}

	/* ---------------------------------------------------------- Widget */

	function Widget(root) {
		try { this.cfg = JSON.parse(root.getAttribute('data-mdc')); } catch (e) { return; }
		var self = this;
		if (this.cfg.i18n) { I = this.cfg.i18n; }
		if (this.cfg.lang) { LANG = this.cfg.lang; }
		if (this.cfg.locale) { LOCALE = this.cfg.locale; }
		this.root = root;
		this.id = this.cfg.id;
		this.key = 'mdc_t_' + this.id;
		this.body = root.querySelector('.mdc-body');
		this.loadedAt = Date.now();
		this.offset = 0;
		this.open = {};
		this.timers = {};
		this.drafts = {};
		this.notice = null;
		this.readHash();
		this.token = this.token || store.get(this.key);
		this.readRef();
		this.shareUrl = this.computeShareUrl();
		root.querySelectorAll('[data-mdc-rules]').forEach(function (el) {
			el.addEventListener('click', function (e) { if (self.showRules()) { e.preventDefault(); } });
		});
		this.refresh();
		window.setInterval(function () { self.tick(); }, 1000);
	}
	var P = Widget.prototype;

	/* Retour depuis le lien reçu par e-mail : #mdc-login=ID.JETON(.c) */
	P.readHash = function () {
		var m = window.location.hash.match(/mdc-login=(\d+)\.([a-f0-9]{40})(\.c)?/);
		if (!m || +m[1] !== this.id) { return; }
		this.token = m[2];
		store.set(this.key, m[2]);
		this.notice = { type: 'ok', text: m[3] ? I.confirmed : I.welcome_back };
		if (window.history && window.history.replaceState) {
			window.history.replaceState(null, '', window.location.pathname + window.location.search);
		}
		var root = this.root;
		window.setTimeout(function () { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 400);
	};

	/*
	 * Règlement dans une fenêtre : texte saisi, ou PDF si le navigateur sait l'afficher.
	 * Renvoie false quand le lien doit s'ouvrir normalement (page externe, PDF sur mobile).
	 */
	P.showRules = function () {
		var rules = this.cfg.rules || {};
		var pdf = rules.mode === 'pdf' && navigator.pdfViewerEnabled !== false && window.matchMedia('(min-width: 700px)').matches;
		if (rules.mode !== 'text' && !pdf) { return false; }
		if (typeof HTMLDialogElement !== 'function') { return false; }
		if (!this.dialog) {
			var tpl = this.root.querySelector('.mdc-rules-tpl');
			var content = h('div', { class: 'mdc-dialog-content' + (pdf ? ' is-pdf' : '') });
			if (pdf) {
				content.appendChild(h('iframe', { src: rules.url, title: I.rules }));
			} else if (tpl) {
				content.appendChild(document.importNode(tpl.content, true));
			}
			var dlg = h('dialog', { class: 'mdc-dialog', 'aria-labelledby': 'mdc-rules-title-' + this.id }, [
				h('div', { class: 'mdc-dialog-head' }, [
					h('h2', { class: 'mdc-dialog-title', id: 'mdc-rules-title-' + this.id, text: I.rules }),
					pdf ? h('a', { class: 'mdc-btn', href: rules.url, target: '_blank', rel: 'noopener', text: I.open_pdf }) : null,
					h('button', { type: 'button', class: 'mdc-btn', 'aria-label': I.close, text: '✕', onclick: function () { dlg.close(); } })
				]),
				content
			]);
			var bg = window.getComputedStyle(document.body).backgroundColor;
			dlg.style.background = (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') ? '#fff' : bg;
			dlg.style.color = window.getComputedStyle(this.root).color;
			dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
			this.root.appendChild(dlg);
			this.dialog = dlg;
		}
		this.dialog.showModal();
		return true;
	};

	P.readRef = function () {
		var m = window.location.search.match(/[?&]mdc_ref=([a-z0-9]+)/i);
		var k = 'mdc_r_' + this.id;
		if (m) { store.set(k, m[1].toLowerCase()); }
		this.ref = store.get(k) || '';
	};

	P.computeShareUrl = function () {
		if (this.cfg.share_url) { return this.cfg.share_url; }
		var c = document.querySelector('link[rel="canonical"]');
		if (c && c.href) { return c.href.split('#')[0]; }
		return window.location.origin + window.location.pathname;
	};

	P.refLink = function () {
		var me = this.state && this.state.me, u = this.shareUrl;
		if (!me || !me.ref) { return u; }
		return u + (u.indexOf('?') < 0 ? '?' : '&') + 'mdc_ref=' + me.ref;
	};

	P.refresh = function () {
		var self = this;
		return api('/state', { contest: this.id, token: this.token || '' }).then(function (s) {
			if (self.token && !s.me) { store.del(self.key); self.token = null; }
			self.setState(s);
		}).catch(function (e) {
			self.body.innerHTML = '';
			self.body.appendChild(h('p', { class: 'mdc-notice mdc-notice--error', text: e.message }));
		});
	};

	P.setState = function (s) {
		this.state = s;
		this.offset = s.now * 1000 - Date.now();
		this.render();
	};

	P.logout = function () {
		store.del(this.key);
		this.token = null;
		this.refresh();
	};

	/* Compte à rebours */
	P.tick = function () {
		var s = this.state;
		if (!s) { return; }
		var el = this.root.querySelector('[data-mdc-countdown]');
		var lab = this.root.querySelector('[data-mdc-countdown-label]');
		if (!el) { return; }
		var now = Date.now() + this.offset, target = 0, label = '';
		if (s.status === 'upcoming' && s.start) { target = s.start * 1000; label = I.before_start; }
		else if (s.status === 'running' && s.end) { target = s.end * 1000; label = I.time_left; }
		else if (s.status === 'running') { el.textContent = I.open; lab.textContent = I.contest; return; }
		else if (s.status === 'ended') { el.textContent = I.ended; lab.textContent = I.contest; return; }
		else { el.textContent = '–'; return; }
		var d = Math.max(0, Math.floor((target - now) / 1000));
		el.textContent = duration(d, this.root.offsetWidth < 520);
		lab.textContent = label;
		if (d === 0 && this.refreshedFor !== target) {
			this.refreshedFor = target;
			var self = this;
			window.setTimeout(function () { self.refresh(); }, 1500);
		}
	};

	/* ---------------------------------------------------------- Rendu */

	P.render = function () {
		var s = this.state, me = s.me, c = this.cfg;
		var mine = this.root.querySelector('[data-mdc-mine]');
		if (mine) { mine.textContent = me ? me.points : 0; }
		var tot = this.root.querySelector('[data-mdc-total]');
		if (tot && s.totals) { tot.textContent = s.totals.entries; }
		this.tick();

		var b = this.body;
		b.innerHTML = '';
		if (this.notice) {
			b.appendChild(h('p', { class: 'mdc-notice mdc-notice--' + this.notice.type, role: 'status', text: this.notice.text }));
			this.notice = null;
		}
		if (s.geo) { b.appendChild(this.geoWarning(s.geo)); }

		if (s.status === 'draft') { b.appendChild(h('p', { class: 'mdc-notice', text: I.draft })); }
		if (s.status === 'upcoming') { b.appendChild(h('p', { class: 'mdc-notice', text: I.upcoming })); }
		if (s.status === 'ended') { this.renderEnded(b); }

		var active = s.status === 'running' && !!me;
		if (s.status === 'running') { b.appendChild(me ? this.welcome() : this.form()); }
		if (c.mode === 'calendar') { b.appendChild(this.calendar(active)); }
		if (s.status !== 'ended') { b.appendChild(this.actionsList(active)); }
	};

	/* Visiteur qui semble se connecter depuis un pays hors zone : avertissement, sans blocage. */
	P.geoWarning = function (g) {
		return h('div', { class: 'mdc-geo-warn', role: 'alert' }, [
			h('p', { class: 'mdc-geo-warn-title', text: fmt(I.geo_title, g.zone) }),
			h('p', { text: g.message }),
			h('p', { class: 'mdc-geo-warn-small', text: fmt(I.geo_small, g.name) })
		]);
	};

	P.renderEnded = function (b) {
		var s = this.state, me = s.me;
		b.appendChild(h('p', { class: 'mdc-notice', text: I.thanks_all }));
		if (me && me.winner) {
			b.appendChild(h('p', { class: 'mdc-notice mdc-notice--ok', text: fmt(I.you_won, me.first_name) }));
		} else if (me) {
			b.appendChild(h('p', { class: 'mdc-muted', text: fmt(I.you_had, plural(me.points)) }));
		}
		if (this.cfg.mode !== 'calendar' && s.winners && s.winners.length) {
			b.appendChild(h('div', { class: 'mdc-winners' }, [
				h('h3', { text: s.winners.length > 1 ? I.winners : I.winner }),
				h('ul', {}, s.winners.map(function (w) { return h('li', { text: '🏆 ' + w.name }); }))
			]));
		}
	};

	P.welcome = function () {
		var me = this.state.me, self = this, kids = [];
		kids.push(h('p', { class: 'mdc-welcome-title', text: fmt(I.hello_in, me.first_name) }));
		kids.push(h('p', { text: fmt(I.you_have, plural(me.points)) + ' ' + (this.cfg.mode === 'calendar' ? I.more_cal : I.more) }));
		if (me.need_confirm) {
			kids.push(h('p', { class: 'mdc-notice mdc-notice--warn', text: I.need_confirm }));
		} else if (!me.eligible) {
			kids.push(h('p', { class: 'mdc-notice mdc-notice--warn', text: I.need_mandatory }));
		}
		kids.push(h('p', { class: 'mdc-muted' }, [
			I.not_you + ' ',
			h('button', { type: 'button', class: 'mdc-link', text: I['switch'], onclick: function () { self.logout(); } })
		]));
		return h('div', { class: 'mdc-welcome' }, kids);
	};

	P.form = function () {
		var self = this, c = this.cfg;
		var err = h('p', { class: 'mdc-error', role: 'alert', hidden: true });
		var first = h('input', { type: 'text', name: 'first_name', required: true, autocomplete: 'given-name', maxlength: '100' });
		var last = c.ask_lastname ? h('input', { type: 'text', name: 'last_name', required: true, autocomplete: 'family-name', maxlength: '100' }) : null;
		var email = h('input', { type: 'email', name: 'email', required: true, autocomplete: 'email', maxlength: '190' });
		var consent = h('input', { type: 'checkbox', name: 'consent', required: true });
		var hp = h('input', { type: 'text', name: 'website', tabindex: '-1', autocomplete: 'off' });
		var btn = h('button', { type: 'submit', class: 'mdc-btn mdc-btn--primary mdc-btn--lg', text: I.enter });

		function field(label, input) { return h('label', { class: 'mdc-field' }, [h('span', { text: label }), input]); }
		function fail(msg) { err.textContent = msg; err.hidden = false; }

		var consentKids = [consent, ' ', c.consent];
		var rules = c.rules || {};
		if (rules.mode === 'text') {
			consentKids.push(' ', h('button', { type: 'button', class: 'mdc-link', text: I.read_rules, onclick: function (e) { e.preventDefault(); self.showRules(); } }));
		} else if (rules.mode) {
			consentKids.push(' ', h('a', { href: rules.url, target: '_blank', rel: 'noopener', text: I.read_rules, onclick: function (e) { if (self.showRules()) { e.preventDefault(); } } }));
		}

		var intro = c.mode === 'calendar'
			? I.intro_cal
			: fmt(I.intro, plural(c.base_points));

		return h('form', {
			class: 'mdc-form',
			novalidate: true,
			onsubmit: function (e) {
				e.preventDefault();
				err.hidden = true;
				if (!first.value.trim()) { return fail(I.err_first); }
				if (last && !last.value.trim()) { return fail(I.err_last); }
				if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) { return fail(I.err_email); }
				if (!consent.checked) { return fail(I.err_consent); }
				btn.disabled = true;
				btn.textContent = I.sending;
				api('/enter', {
					contest: self.id,
					first_name: first.value.trim(),
					last_name: last ? last.value.trim() : '',
					email: email.value.trim(),
					consent: true,
					website: hp.value,
					elapsed: Date.now() - self.loadedAt,
					ref: self.ref,
					page_url: window.location.href.split('#')[0]
				}).then(function (r) {
					if (r.resume) {
						self.notice = { type: 'info', text: r.message };
						self.render();
						return;
					}
					self.token = r.token;
					store.set(self.key, r.token);
					self.notice = {
						type: 'ok',
						text: r.state.me && r.state.me.need_confirm
							? I.saved_confirm
							: I.saved
					};
					self.setState(r.state);
				}).catch(function (e2) {
					fail(e2.message);
					btn.disabled = false;
					btn.textContent = I.enter;
				});
			}
		}, [
			h('p', { class: 'mdc-form-intro', text: intro }),
			h('div', { class: 'mdc-row' }, [field(I.first_name, first), last ? field(I.last_name, last) : null]),
			field(I.email, email),
			h('label', { class: 'mdc-check' }, consentKids),
			h('div', { class: 'mdc-hp', 'aria-hidden': 'true' }, [h('label', {}, [I.honeypot + ' ', hp])]),
			err,
			btn
		]);
	};

	/* Calendrier : une case par jour */
	P.calendar = function (active) {
		var self = this, s = this.state, me = s.me, days = this.cfg.days || [];
		var opened = me ? me.days : [];
		var winners = {};
		(s.winners || []).forEach(function (w) { (winners[w.round] = winners[w.round] || []).push(w.name); });
		var grid = h('ol', { class: 'mdc-cal' });

		days.forEach(function (d) {
			var isToday = d.date === s.today, isPast = d.date < s.today, isOpened = opened.indexOf(d.date) >= 0;
			var cls = 'mdc-day' + (isToday ? ' is-today' : '') + (isPast ? ' is-past' : '') + (!isPast && !isToday ? ' is-future' : '') + (isOpened ? ' is-opened' : '');
			var kids = [
				h('div', { class: 'mdc-day-top' }, [
					h('span', { class: 'mdc-day-n', text: String(d.n) }),
					isToday ? h('span', { class: 'mdc-day-tag', text: I.today }) : null,
					isOpened && !isToday ? h('span', { class: 'mdc-day-check', title: I.in_day, text: '✓' }) : null
				]),
				h('span', { class: 'mdc-day-date', text: dayLabel(d.date) })
			];
			if (isPast || isToday) {
				if (d.prize) { kids.push(h('span', { class: 'mdc-day-prize', text: d.prize })); }
			} else {
				kids.push(h('span', { class: 'mdc-day-lock', text: I.surprise }));
			}
			if (isOpened && isToday) { kids.push(h('span', { class: 'mdc-day-state', text: I.in_day })); }
			else if (isToday && active) {
				var btn = h('button', {
					type: 'button', class: 'mdc-btn mdc-btn--primary', text: I.open_box,
					onclick: function () {
						btn.disabled = true;
						api('/day', { contest: self.id, token: self.token }).then(function (r) {
							self.notice = { type: 'ok', text: I.box_opened };
							self.setState(r.state);
						}).catch(function (e) { btn.disabled = false; self.notice = { type: 'error', text: e.message }; self.render(); });
					}
				});
				kids.push(btn);
			} else if (isToday && !me && s.status === 'running') {
				kids.push(h('span', { class: 'mdc-day-state', text: I.signup_to_open }));
			}
			if (winners[d.date]) { kids.push(h('span', { class: 'mdc-day-win', text: '🏆 ' + winners[d.date].join(', ') })); }
			grid.appendChild(h('li', { class: cls }, kids));
		});
		var head = [h('h3', { class: 'mdc-section-title', text: I.calendar })];
		if (me && days.length) {
			head.push(h('span', { class: 'mdc-cal-count', text: fmt(I.opened_count, opened.length, days.length) }));
		}
		return h('div', { class: 'mdc-cal-wrap' }, [h('div', { class: 'mdc-cal-head' }, head), grid]);
	};

	/* Actions bonus */
	P.actionsList = function (active) {
		var self = this, acts = this.cfg.actions || [];
		if (!acts.length) { return h('div'); }
		var me = this.state.me;
		var ul = h('ul', { class: 'mdc-actions' + (active ? '' : ' is-locked') });
		acts.forEach(function (a) { ul.appendChild(self.actionItem(a, active, me)); });
		return h('div', { class: 'mdc-actions-wrap' }, [
			h('h3', { class: 'mdc-section-title', text: active ? I.extra : I.extra_locked }),
			ul
		]);
	};

	P.actionItem = function (a, active, me) {
		var self = this;
		var done = a.kind !== 'refer' && !!(me && me.done && me.done[a.id]);
		var brand = (this.cfg.brands || {})[a.brand] || ['#888', '•'];
		var clickable = active && !done;
		var isOpen = clickable && !!this.open[a.id];
		var pts = done ? '✓' : (a.kind === 'refer' ? fmt(I.per_friend, a.points) : '+' + a.points);

		var li = h('li', { class: 'mdc-action' + (done ? ' is-done' : '') + (isOpen ? ' is-open' : ''), 'data-kind': a.kind });
		var headKids = [
			h('span', { class: 'mdc-badge', style: 'background:' + brand[0], 'aria-hidden': 'true', text: brand[1] }),
			h('span', { class: 'mdc-action-title' }, [a.title, a.mandatory ? h('span', { class: 'mdc-tag', text: I.required }) : null]),
			h('span', { class: 'mdc-points', text: pts })
		];
		var head = clickable
			? h('button', { type: 'button', class: 'mdc-action-head', 'aria-expanded': String(isOpen), onclick: function () {
				self.open[a.id] = !self.open[a.id];
				li.parentNode.replaceChild(self.actionItem(a, active, me), li);
			} }, headKids)
			: h('div', { class: 'mdc-action-head' }, headKids);
		li.appendChild(head);
		if (isOpen) { li.appendChild(this.panel(a)); }
		return li;
	};

	P.complete = function (a, extra) {
		var self = this;
		var data = { contest: this.id, token: this.token, action: a.id };
		Object.keys(extra || {}).forEach(function (k) { data[k] = extra[k]; });
		return api('/action', data).then(function (r) {
			self.open[a.id] = false;
			delete self.drafts[a.id];
			self.notice = { type: 'ok', text: fmt(I.thanks_points, plural(a.points)) };
			self.setState(r.state);
		}, function (e) {
			if (e.status === 401) { self.logout(); }
			throw e;
		});
	};

	P.shareLink = function (a) {
		var url = a.url || this.refLink();
		if (a.type === 'x_tweet') { return 'https://x.com/intent/tweet?text=' + enc(a.text || '') + '&url=' + enc(url); }
		if (a.type === 'fb_share') { return 'https://www.facebook.com/sharer/sharer.php?u=' + enc(url); }
		if (a.type === 'linkedin_share') { return 'https://www.linkedin.com/sharing/share-offsite/?url=' + enc(url); }
		return url;
	};

	P.panel = function (a) {
		var self = this;
		var p = h('div', { class: 'mdc-panel' });
		var err = h('p', { class: 'mdc-error', role: 'alert', hidden: true });
		function fail(msg) { err.textContent = msg; err.hidden = false; }
		function send(extra, btn) {
			btn.disabled = true;
			err.hidden = true;
			self.complete(a, extra).catch(function (e) { btn.disabled = false; fail(e.message); });
		}
		if (a.desc) { p.appendChild(h('p', { class: 'mdc-panel-desc', text: a.desc })); }

		if (a.kind === 'visit' || a.kind === 'share' || a.kind === 'video') {
			var wait = a.kind === 'share' ? 3 : (a.wait || 0);
			var validate = h('button', { type: 'button', class: 'mdc-btn mdc-btn--primary', onclick: function () { send({}, validate); } });
			var hint = h('span', { class: 'mdc-hint' });
			var update = function () {
				var t = self.timers[a.id];
				if (!t) {
					validate.disabled = true;
					validate.textContent = I.validate;
					hint.textContent = a.kind === 'video' ? I.hint_video : I.hint_link;
					return;
				}
				var left = Math.ceil((t - Date.now()) / 1000);
				hint.textContent = '';
				if (left > 0) {
					validate.disabled = true;
					validate.textContent = fmt(I.validate_wait, left);
					window.setTimeout(update, 500);
				} else {
					validate.disabled = false;
					validate.textContent = a.kind === 'video' ? I.watched : I.done;
				}
			};
			var start = function () {
				if (!self.timers[a.id]) { self.timers[a.id] = Date.now() + wait * 1000; }
				update();
			};

			if (a.kind === 'video' && a.video_id) {
				var box = h('div', { class: 'mdc-video' });
				var play = h('button', { type: 'button', class: 'mdc-btn mdc-video-play', text: '▶ ' + a.cta, onclick: function () {
					box.innerHTML = '';
					box.appendChild(h('iframe', {
						src: 'https://www.youtube-nocookie.com/embed/' + a.video_id + '?autoplay=1&rel=0',
						title: a.title, allow: 'autoplay; encrypted-media; picture-in-picture', allowfullscreen: true
					}));
					start();
				} });
				box.appendChild(play);
				p.appendChild(box);
				p.appendChild(h('div', { class: 'mdc-buttons' }, [validate, hint]));
			} else {
				var href = a.kind === 'share' ? this.shareLink(a) : a.url;
				var opener = h('a', { href: href, target: '_blank', rel: 'noopener', class: 'mdc-btn', text: a.cta, onclick: function (e) {
					if (a.kind === 'share') {
						e.preventDefault();
						var w = window.open(href, 'mdc_share', 'width=640,height=600');
						if (!w) { window.location.href = href; }
					}
					start();
				} });
				p.appendChild(h('div', { class: 'mdc-buttons' }, [opener, validate, hint]));
			}
			update();
		} else if (a.kind === 'refer') {
			var me = this.state.me;
			var link = this.refLink();
			var body = fmt(I.share_body, this.cfg.title, link);
			var copy = h('button', { type: 'button', class: 'mdc-btn mdc-btn--primary', text: I.copy, onclick: function () {
				copyText(link).then(function () {
					copy.textContent = I.copied;
					window.setTimeout(function () { copy.textContent = I.copy; }, 2000);
				});
			} });
			var field = h('input', { type: 'text', readonly: true, class: 'mdc-copy-input', value: link, onfocus: function () { this.select(); } });
			p.appendChild(h('p', { text: fmt(I.refer_text, plural(a.points), a.max) }));
			p.appendChild(h('div', { class: 'mdc-copy' }, [field, copy]));
			p.appendChild(h('div', { class: 'mdc-buttons' }, [
				h('a', { class: 'mdc-btn', href: 'mailto:?subject=' + enc(fmt(I.mail_subject, this.cfg.title)) + '&body=' + enc(body), text: I.by_email }),
				h('a', { class: 'mdc-btn', href: 'https://wa.me/?text=' + enc(body), target: '_blank', rel: 'noopener', text: 'WhatsApp' })
			]));
			p.appendChild(h('p', { class: 'mdc-muted', text: fmt(I.friends, me ? me.friends : 0, a.max) }));
		} else if (a.kind === 'question') {
			if (a.question) { p.appendChild(h('p', { class: 'mdc-question', text: a.question })); }
			var ta = h('textarea', { rows: '3', maxlength: '2000', 'aria-label': a.question || a.title, oninput: function () { self.drafts[a.id] = ta.value; } });
			ta.value = this.drafts[a.id] || '';
			var qbtn = h('button', { type: 'button', class: 'mdc-btn mdc-btn--primary', text: a.cta, onclick: function () {
				if (ta.value.trim().length < (a.min || 1)) { return fail(I.too_short); }
				send({ answer: ta.value }, qbtn);
			} });
			p.appendChild(ta);
			p.appendChild(h('div', { class: 'mdc-buttons' }, [qbtn]));
		} else if (a.kind === 'poll') {
			if (a.question) { p.appendChild(h('p', { class: 'mdc-question', text: a.question })); }
			var name = 'mdc_poll_' + this.id + '_' + a.id;
			var inputs = [];
			var fs = h('div', { class: 'mdc-poll', role: a.multiple ? 'group' : 'radiogroup' });
			(a.options || []).forEach(function (o, i) {
				var inp = h('input', { type: a.multiple ? 'checkbox' : 'radio', name: name, value: String(i) });
				inputs.push(inp);
				fs.appendChild(h('label', { class: 'mdc-check' }, [inp, ' ' + o]));
			});
			var pbtn = h('button', { type: 'button', class: 'mdc-btn mdc-btn--primary', text: a.cta, onclick: function () {
				var choices = inputs.filter(function (x) { return x.checked; }).map(function (x) { return +x.value; });
				if (!choices.length) { return fail(I.choose); }
				send({ choices: choices }, pbtn);
			} });
			p.appendChild(fs);
			p.appendChild(h('div', { class: 'mdc-buttons' }, [pbtn]));
		} else if (a.kind === 'newsletter') {
			var cb = h('input', { type: 'checkbox' });
			var nbtn = h('button', { type: 'button', class: 'mdc-btn mdc-btn--primary', text: a.cta, onclick: function () {
				if (!cb.checked) { return fail(I.tick_box); }
				send({ consent: true }, nbtn);
			} });
			p.appendChild(h('label', { class: 'mdc-check' }, [cb, ' ' + a.consent]));
			p.appendChild(h('div', { class: 'mdc-buttons' }, [nbtn]));
		}
		p.appendChild(err);
		return p;
	};

	function boot() {
		document.querySelectorAll('.mdc[data-mdc]').forEach(function (el) {
			if (!el.mdcWidget) { el.mdcWidget = new Widget(el); }
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
