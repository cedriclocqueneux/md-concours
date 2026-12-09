/* MD Concours – éditeur d'actions (écran d'édition d'un concours) */
(function () {
	'use strict';

	var D = window.MDC_ADMIN;
	if (!D) { return; }
	var L = D.i18n || {};

	/* Affichage des champs selon le type de concours */
	var mode = document.getElementById('mdc-mode');
	function syncMode() {
		var cal = mode && mode.value === 'calendar';
		document.querySelectorAll('.mdc-only-calendar').forEach(function (el) { el.style.display = cal ? '' : 'none'; });
		document.querySelectorAll('.mdc-only-classic').forEach(function (el) { el.style.display = cal ? 'none' : ''; });
	}
	if (mode) { mode.addEventListener('change', syncMode); syncMode(); }

	var root = document.getElementById('mdc-builder');
	var input = document.getElementById('mdc-actions-json');
	var select = document.getElementById('mdc-add-type');
	var addBtn = document.getElementById('mdc-add-btn');
	if (!root || !input) { return; }

	var list = Array.isArray(D.actions) ? D.actions : [];
	var open = {};

	var FIELDS = {
		visit: [
			{ k: 'url', t: 'url', l: L.url, ph: 'https://' },
			{ k: 'wait', t: 'number', l: L.wait }
		],
		video: [
			{ k: 'url', t: 'url', l: L.video_url, ph: 'https://www.youtube.com/watch?v=…' },
			{ k: 'wait', t: 'number', l: L.video_wait }
		],
		share: [
			{ k: 'url', t: 'url', l: L.share_url, help: L.share_help },
			{ k: 'text', t: 'textarea', l: L.share_text, only: ['x_tweet'] }
		],
		refer: [
			{ k: 'max', t: 'number', l: L.max }
		],
		question: [
			{ k: 'question', t: 'textarea', l: L.question },
			{ k: 'min', t: 'number', l: L.min }
		],
		poll: [
			{ k: 'question', t: 'textarea', l: L.question },
			{ k: 'options', t: 'textarea', l: L.options },
			{ k: 'multiple', t: 'checkbox', l: L.multiple }
		],
		newsletter: [
			{ k: 'provider', t: 'provider', l: L.provider },
			{ k: 'list_id', t: 'list', l: L.list },
			{ k: 'consent', t: 'textarea', l: L.consent },
			{ k: 'doi', t: 'checkbox', l: L.doi },
			{ k: 'template_id', t: 'number', l: L.template, help: L.template_help, provider: 'brevo' },
			{ k: 'redirect', t: 'url', l: L.redirect, help: L.redirect_help, provider: 'brevo' }
		]
	};

	var DEFAULTS = {
		visit: { wait: 5 },
		video: { wait: 30 },
		share: {},
		refer: { max: 10 },
		question: { min: 2 },
		poll: { options: '', multiple: 0 },
		newsletter: { provider: 'brevo', list_id: '', consent: D.consent, doi: 0 }
	};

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

	function newId() { return 'a' + Math.random().toString(36).slice(2, 10).padEnd(8, '0'); }
	function kindOf(a) { return D.types[a.type] ? D.types[a.type].kind : ''; }
	function save() { input.value = JSON.stringify(list); }

	/* Liste des types disponibles */
	Object.keys(D.types).forEach(function (key) {
		select.appendChild(h('option', { value: key, text: D.types[key].label }));
	});

	addBtn.addEventListener('click', function () {
		var type = select.value, T = D.types[type];
		if (!T) { return; }
		if (T.kind === 'refer' && list.some(function (a) { return kindOf(a) === 'refer'; })) {
			window.alert(L.one_refer);
			return;
		}
		var a = { id: newId(), type: type, title: T.title, desc: '', points: T.kind === 'refer' ? 3 : 1, mandatory: 0 };
		Object.keys(DEFAULTS[T.kind] || {}).forEach(function (k) { a[k] = DEFAULTS[T.kind][k]; });
		list.push(a);
		open[a.id] = true;
		render();
	});

	function field(a, f, kind) {
		var id = 'mdc-f-' + a.id + '-' + f.k;
		var val = a[f.k] === undefined ? '' : a[f.k];
		var ctl;
		function set(v) { a[f.k] = v; save(); }

		if (f.t === 'checkbox') {
			ctl = h('input', { type: 'checkbox', id: id, checked: !!val, onchange: function () { set(this.checked ? 1 : 0); } });
			return h('p', { class: 'mdc-f mdc-f--check' }, [h('label', { for: id }, [ctl, ' ' + f.l])]);
		}
		if (f.t === 'textarea') {
			ctl = h('textarea', { id: id, rows: f.k === 'options' ? 5 : 2, class: 'large-text', oninput: function () { set(this.value); } });
			ctl.value = val;
		} else if (f.t === 'provider') {
			ctl = h('select', { id: id, onchange: function () { set(this.value); a.list_id = ''; render(); } });
			Object.keys(D.providers).forEach(function (p) {
				var P = D.providers[p];
				ctl.appendChild(h('option', { value: p, selected: p === val, text: P.label + (P.configured ? '' : ' ' + L.no_key) }));
			});
		} else if (f.t === 'list') {
			var P = D.providers[a.provider || 'brevo'] || { lists: [] };
			if (P.lists && P.lists.length) {
				ctl = h('select', { id: id, onchange: function () { set(this.value); } }, [h('option', { value: '', text: L.choose_list })]);
				P.lists.forEach(function (l) {
					ctl.appendChild(h('option', { value: l.id, selected: String(l.id) === String(val), text: l.name + ' (' + l.id + ')' }));
				});
			} else {
				ctl = h('input', { type: 'text', id: id, value: val, class: 'regular-text', placeholder: a.provider === 'mailchimp' ? L.audience_id : L.list_id, oninput: function () { set(this.value.trim()); } });
			}
		} else {
			ctl = h('input', { type: f.t, id: id, value: val, class: f.t === 'number' ? 'small-text' : 'regular-text', placeholder: f.ph || null, min: f.t === 'number' ? 0 : null, oninput: function () { set(f.t === 'number' ? parseInt(this.value || '0', 10) : this.value); } });
		}
		return h('p', { class: 'mdc-f' }, [
			h('label', { for: id, text: f.l }),
			ctl,
			f.help ? h('span', { class: 'description', text: f.help }) : null
		]);
	}

	function card(a, i) {
		var T = D.types[a.type];
		if (!T) { return h('div'); }
		var kind = T.kind;
		var brand = D.brands[T.brand] || ['#666', '•'];
		var isOpen = !!open[a.id];

		var titleSpan = h('span', { class: 'mdc-card-title', text: a.title || T.title });
		var head = h('div', { class: 'mdc-card-head' }, [
			h('span', { class: 'mdc-badge', style: 'background:' + brand[0], text: brand[1] }),
			h('button', { type: 'button', class: 'mdc-card-toggle', 'aria-expanded': String(isOpen), onclick: function () { open[a.id] = !open[a.id]; render(); } }, [
				titleSpan,
				h('span', { class: 'mdc-card-type', text: T.label + ' · +' + a.points + (kind === 'refer' ? ' ' + L.per_friend : '') + (a.mandatory ? ' · ' + L.mandatory_tag : '') })
			]),
			h('span', { class: 'mdc-card-tools' }, [
				h('button', { type: 'button', class: 'button-link', title: L.up, disabled: i === 0, onclick: function () { move(i, -1); }, text: '↑' }),
				h('button', { type: 'button', class: 'button-link', title: L.down, disabled: i === list.length - 1, onclick: function () { move(i, 1); }, text: '↓' }),
				h('button', { type: 'button', class: 'button-link mdc-danger', title: L['delete'], onclick: function () {
					if (window.confirm(L.confirm_del)) { list.splice(i, 1); render(); }
				}, text: '✕' })
			])
		]);

		var body = null;
		if (isOpen) {
			var fields = [
				field(a, { k: 'title', t: 'text', l: L.title }, kind),
				field(a, { k: 'desc', t: 'textarea', l: L.desc }, kind),
				field(a, { k: 'points', t: 'number', l: kind === 'refer' ? L.points_refer : L.points }, kind)
			];
			(FIELDS[kind] || []).forEach(function (f) {
				if (f.only && f.only.indexOf(a.type) < 0) { return; }
				if (f.provider && (a.provider || 'brevo') !== f.provider) { return; }
				fields.push(field(a, f, kind));
			});
			if (kind !== 'refer' && kind !== 'newsletter') {
				fields.push(field(a, { k: 'mandatory', t: 'checkbox', l: L.mandatory }, kind));
			}
			if (kind === 'newsletter') {
				fields.push(h('p', { class: 'description', text: L.gdpr }));
			}
			body = h('div', { class: 'mdc-card-body' }, fields);
			body.addEventListener('input', function (e) {
				if (e.target && e.target.id === 'mdc-f-' + a.id + '-title') { titleSpan.textContent = e.target.value || T.title; }
			});
		}
		return h('div', { class: 'mdc-acard' + (isOpen ? ' is-open' : '') }, [head, body]);
	}

	function move(i, d) {
		var j = i + d;
		if (j < 0 || j >= list.length) { return; }
		var tmp = list[i]; list[i] = list[j]; list[j] = tmp;
		render();
	}

	function render() {
		root.innerHTML = '';
		if (!list.length) {
			root.appendChild(h('p', { class: 'mdc-empty', text: L.empty }));
		}
		list.forEach(function (a, i) { root.appendChild(card(a, i)); });
		save();
	}

	render();
})();

/* MD Concours – règlement : choix du type, modèle, PDF */
(function () {
	'use strict';

	var D = window.MDC_ADMIN || {};
	var L = D.i18n || {};
	var radios = document.querySelectorAll('input[name="mdc[rules_mode]"]');
	if (!radios.length) { return; }

	function current() {
		var v = '';
		radios.forEach(function (r) { if (r.checked) { v = r.value; } });
		return v;
	}
	function sync() {
		var m = current();
		document.querySelectorAll('.mdc-rules-pane').forEach(function (p) { p.hidden = p.getAttribute('data-rules') !== m; });
	}
	radios.forEach(function (r) { r.addEventListener('change', sync); });
	sync();

	/* Modèle de règlement */
	var tplBtn = document.getElementById('mdc-rules-template');
	if (tplBtn) {
		tplBtn.addEventListener('click', function () {
			var mode = document.getElementById('mdc-mode');
			var tpl = (D.rules_tpl || {})[mode && mode.value === 'calendar' ? 'calendar' : 'classic'] || '';
			var ed = window.tinymce && window.tinymce.get('mdcrulestext');
			var area = document.getElementById('mdcrulestext');
			var hasText = ed && !ed.isHidden() ? ed.getContent({ format: 'text' }).trim() !== '' : (area && area.value.trim() !== '');
			if (hasText && !window.confirm(L.replace_rules)) { return; }
			if (ed && !ed.isHidden()) { ed.setContent(tpl); ed.save(); }
			if (area && (!ed || ed.isHidden())) { area.value = tpl; }
		});
	}

	/* PDF depuis la médiathèque */
	var pdfBtn = document.getElementById('mdc-rules-pdf-btn');
	var pdfInput = document.getElementById('mdc-rules-pdf');
	var pdfName = document.getElementById('mdc-rules-pdf-name');
	var pdfClear = document.getElementById('mdc-rules-pdf-clear');
	var frame = null;
	if (pdfBtn && window.wp && window.wp.media) {
		pdfBtn.addEventListener('click', function () {
			if (!frame) {
				frame = window.wp.media({ title: L.pdf_title, button: { text: L.pdf_button }, library: { type: 'application/pdf' }, multiple: false });
				frame.on('select', function () {
					var f = frame.state().get('selection').first().toJSON();
					pdfInput.value = f.id;
					pdfName.href = f.url;
					pdfName.textContent = f.filename || f.title;
					pdfClear.hidden = false;
				});
			}
			frame.open();
		});
	}
	if (pdfClear) {
		pdfClear.addEventListener('click', function () {
			pdfInput.value = '0'; pdfName.textContent = ''; pdfName.removeAttribute('href'); pdfClear.hidden = true;
		});
	}
})();

/* Pays autorisés : case à cocher, étiquettes, ajout depuis la liste. */
(function () {
	'use strict';
	var L = (window.MDC_ADMIN || {}).i18n || {};
	var box = document.getElementById('mdc-geo');
	var limit = document.getElementById('mdc-geo-limit');
	if (!box || !limit) { return; }
	var chips = document.getElementById('mdc-geo-chips');
	var add = document.getElementById('mdc-geo-add');
	var drom = document.getElementById('mdc-geo-drom');
	var DROM = ['GP', 'MQ', 'GF', 'RE', 'YT', 'PM', 'BL', 'MF', 'WF', 'PF', 'NC'];

	function has(code) { return !!chips.querySelector('input[value="' + code + '"]'); }
	function nameOf(code) {
		var o = add.querySelector('option[value="' + code + '"]');
		return o ? o.textContent : code;
	}
	function addChip(code) {
		if (!code || has(code)) { return; }
		var name = nameOf(code);
		var span = document.createElement('span');
		span.className = 'mdc-chip';
		span.appendChild(document.createTextNode(name));
		var input = document.createElement('input');
		input.type = 'hidden'; input.name = 'mdc[geo_countries][]'; input.value = code;
		span.appendChild(input);
		var x = document.createElement('button');
		x.type = 'button'; x.className = 'mdc-chip-x'; x.textContent = '×';
		x.setAttribute('aria-label', String(L.remove || '%s').replace('%s', name));
		span.appendChild(x);
		chips.appendChild(span);
	}

	limit.addEventListener('change', function () {
		box.hidden = !limit.checked;
		if (limit.checked && !chips.querySelector('input')) { addChip('FR'); }
	});
	add.addEventListener('change', function () { addChip(add.value); add.value = ''; });
	drom.addEventListener('click', function () { DROM.forEach(addChip); });
	chips.addEventListener('click', function (e) {
		if (e.target.classList.contains('mdc-chip-x')) { e.target.parentNode.remove(); }
	});
})();

/* Participants : afficher ce qu'un participant a fait (clic sur le nom ou le nombre de participations). */
(function () {
	'use strict';
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.mdc-did-toggle') : null;
		if (!btn) { return; }
		var row = document.getElementById(btn.getAttribute('aria-controls'));
		if (!row) { return; }
		var open = row.hidden;
		row.hidden = !open;
		document.querySelectorAll('[aria-controls="' + row.id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', String(open)); });
		row.parentNode.classList.toggle('is-open', open);
	});
})();
