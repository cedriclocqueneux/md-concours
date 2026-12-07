/* MD Concours – mise en avant : compte à rebours des cartes. Aucune dépendance. */
(function () {
	'use strict';

	function pad(n) { return (n < 10 ? '0' : '') + n; }

	function start(el) {
		var target = +el.getAttribute('data-mdc-cd') * 1000;
		// Décalage entre l'horloge du serveur (au moment du rendu) et celle du visiteur.
		var offset = (+el.getAttribute('data-now') || 0) * 1000 ? (+el.getAttribute('data-now') * 1000 - Date.now()) : 0;
		// Page servie depuis un cache : l'heure du rendu peut être ancienne, on ne s'y fie que si elle est récente.
		if (Math.abs(offset) > 10 * 60 * 1000) { offset = 0; }
		var u = {};
		['d', 'h', 'm', 's'].forEach(function (k) { u[k] = el.querySelector('[data-u="' + k + '"]'); });
		function tick() {
			var left = Math.max(0, Math.floor((target - Date.now() - offset) / 1000));
			if (left === 0) {
				el.innerHTML = '';
				el.appendChild(document.createTextNode(el.getAttribute('data-ended') || ''));
				el.classList.add('is-over');
				return false;
			}
			var d = Math.floor(left / 86400);
			u.d.textContent = d;
			u.h.textContent = pad(Math.floor((left % 86400) / 3600));
			u.m.textContent = pad(Math.floor((left % 3600) / 60));
			u.s.textContent = pad(left % 60);
			el.classList.toggle('is-soon', left < 86400);
			return true;
		}
		if (tick()) {
			var t = window.setInterval(function () { if (!tick()) { window.clearInterval(t); } }, 1000);
		}
	}

	function boot() {
		document.querySelectorAll('[data-mdc-cd]').forEach(function (el) {
			if (!el.mdcCd) { el.mdcCd = true; start(el); }
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
