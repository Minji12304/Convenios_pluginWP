/* CIMA Convenios — búsqueda por nombre en el navegador (sin dependencias) */
(function () {
	'use strict';
	function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, ' ').trim(); }
	function init(root) {
		var form = root.querySelector('.cv-bar'), input = root.querySelector('.cv-input'), empty = root.querySelector('.cv-empty'), sr = root.querySelector('.cv-sr');
		var cards = [].slice.call(root.querySelectorAll('.cv-card')).map(function (el) { return { el: el, n: norm(el.getAttribute('data-n')), c: ' ' + (el.getAttribute('data-cats') || '') + ' ' }; });
		var chips = [].slice.call(root.querySelectorAll('.cv-chip')), cat = '';
		function apply() {
			var t = norm(input.value).split(' ').filter(Boolean), shown = 0;
			cards.forEach(function (c) {
				var ok = t.every(function (w) { return c.n.indexOf(w) !== -1; }) && (!cat || c.c.indexOf(' ' + cat + ' ') !== -1);
				c.el.hidden = !ok; if (ok) { shown++; }
			});
			empty.hidden = shown > 0;
			sr.textContent = t.length ? shown + (shown === 1 ? ' convenio encontrado' : ' convenios encontrados') : '';
		}
		chips.forEach(function (ch) {
			ch.addEventListener('click', function () {
				cat = ch.getAttribute('data-cat') || '';
				chips.forEach(function (o) { var on = o === ch; o.classList.toggle('is-active', on); o.setAttribute('aria-pressed', on ? 'true' : 'false'); });
				apply();
			});
		});
		input.addEventListener('input', apply);
		form.addEventListener('submit', function (e) { e.preventDefault(); apply(); });
		try { var q = new URLSearchParams(location.search).get('q'); if (q) { input.value = q; } } catch (e) {}
		apply();
	}
	function boot() { [].forEach.call(document.querySelectorAll('.cima-cv[data-cv]'), init); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
