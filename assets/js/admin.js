(function () {
	'use strict';

	if (typeof kanxeyReactionAdmin === 'undefined') {
		return;
	}

	var nepaliDigits = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];
	var packs = kanxeyReactionAdmin.packs || {};
	var defaults = kanxeyReactionAdmin.defaults || {};

	function toNum(val, useNe) {
		var s = String(val);
		if (!useNe) return s;
		return s.replace(/\d/g, function (d) { return nepaliDigits[Number(d)]; });
	}

	function fmtStat(c, p, useNe, mode) {
		var cs = toNum(c, useNe);
		var ps = toNum(p, useNe);
		if (mode === 'count') return cs;
		if (mode === 'percent') return ps + '%';
		return cs + ' (' + ps + '%)';
	}

	document.addEventListener('DOMContentLoaded', function () {
		var box = document.querySelector('#kx-ra-live-preview .kanxey-reaction-box');
		if (!box) return;

		var langSel = document.getElementById('kx-language');
		var numSel = document.getElementById('kx-number-format');
		var statSel = document.getElementById('kx-stat-mode');
		var presetSel = document.getElementById('kx-style-preset');
		var radiusInp = document.getElementById('kx-border-radius');
		var radiusVal = document.getElementById('kx-radius-val');
		var headingInp = document.getElementById('kx-heading');
		var thanksInp = document.getElementById('kx-thanks');
		var creditChk = document.querySelector('[data-kx-live="show_credit"]');
		var resetBtn = document.getElementById('kx-ra-reset-colors');

		function activeLang() {
			var v = langSel ? langSel.value : 'ne';
			return v === 'en' ? 'en' : 'ne';
		}

		function useNepaliNums() {
			var fmt = numSel ? numSel.value : 'auto';
			if (fmt === 'ne') return true;
			if (fmt === 'en') return false;
			return activeLang() === 'ne';
		}

		function refreshTextsAndStats() {
			var lang = activeLang();
			var pack = packs[lang] || packs.en;
			var useNe = useNepaliNums();
			var mode = statSel ? statSel.value : 'both';

			var headEl = box.querySelector('[data-preview-heading]');
			var thanksEl = box.querySelector('[data-preview-thanks]');
			if (headingInp) headingInp.placeholder = pack.heading;
			if (thanksInp) thanksInp.placeholder = pack.thanks;
			if (headEl) headEl.textContent = (headingInp && headingInp.value.trim()) ? headingInp.value.trim() : pack.heading;
			if (thanksEl) thanksEl.textContent = (thanksInp && thanksInp.value.trim()) ? thanksInp.value.trim() : pack.thanks;

			document.querySelectorAll('[data-kx-live-label]').forEach(function (inp) {
				var k = inp.getAttribute('data-kx-live-label');
				var fallback = (pack.labels && pack.labels[k]) ? pack.labels[k] : k;
				inp.placeholder = fallback;
				var lblEl = box.querySelector('[data-preview-label="' + k + '"]');
				if (lblEl) {
					lblEl.textContent = inp.value.trim() ? inp.value.trim() : fallback;
				}
			});

			box.querySelectorAll('[data-preview-card]').forEach(function (card) {
				var k = card.getAttribute('data-preview-card');
				var c = card.getAttribute('data-sample-count') || '0';
				var p = card.getAttribute('data-sample-pct') || '0';
				var st = box.querySelector('[data-preview-stat="' + k + '"]');
				if (st) st.textContent = fmtStat(c, p, useNe, mode);
			});
		}

		function refreshPreset() {
			if (!presetSel) return;
			box.classList.remove('kanxey-preset-clean', 'kanxey-preset-neobrutal', 'kanxey-preset-minimal');
			box.classList.add('kanxey-preset-' + presetSel.value);
		}

		[langSel, numSel, statSel, headingInp, thanksInp].forEach(function (el) {
			if (!el) return;
			el.addEventListener('input', refreshTextsAndStats);
			el.addEventListener('change', refreshTextsAndStats);
		});

		document.querySelectorAll('[data-kx-live-label]').forEach(function (inp) {
			inp.addEventListener('input', refreshTextsAndStats);
		});

		document.querySelectorAll('[data-kx-live-toggle]').forEach(function (chk) {
			chk.addEventListener('change', function () {
				var k = chk.getAttribute('data-kx-live-toggle');
				var card = box.querySelector('[data-preview-card="' + k + '"]');
				if (card) {
					card.style.setProperty('display', chk.checked ? 'flex' : 'none', 'important');
				}
			});
		});

		if (presetSel) {
			presetSel.addEventListener('change', refreshPreset);
		}

		if (radiusInp) {
			radiusInp.addEventListener('input', function () {
				box.style.setProperty('--kanxey-radius', radiusInp.value + 'px');
				if (radiusVal) radiusVal.textContent = radiusInp.value;
			});
		}

		if (creditChk) {
			creditChk.addEventListener('change', function () {
				var cr = box.querySelector('[data-preview-credit]');
				if (cr) cr.style.display = creditChk.checked ? '' : 'none';
			});
		}

		document.querySelectorAll('[data-kx-color-var]').forEach(function (inp) {
			inp.addEventListener('input', function () {
				var cssVar = inp.getAttribute('data-kx-color-var');
				box.style.setProperty(cssVar, inp.value);
				var codeEl = inp.parentElement.querySelector('code');
				if (codeEl) codeEl.textContent = inp.value;
			});
		});

		if (resetBtn) {
			resetBtn.addEventListener('click', function () {
				document.querySelectorAll('[data-kx-color-key]').forEach(function (inp) {
					var key = inp.getAttribute('data-kx-color-key');
					var defVal = defaults[key];
					if (defVal) {
						inp.value = defVal;
						inp.dispatchEvent(new Event('input', { bubbles: true }));
					}
				});
				if (radiusInp && typeof defaults.border_radius !== 'undefined') {
					radiusInp.value = defaults.border_radius;
					radiusInp.dispatchEvent(new Event('input', { bubbles: true }));
				}
			});
		}

		// Allow clicking preview cards to test active highlight state
		box.addEventListener('click', function (e) {
			var card = e.target.closest('.kanxey-card');
			if (!card) return;
			box.querySelectorAll('.kanxey-card').forEach(function (c) {
				c.classList.toggle('is-selected', c === card);
			});
		});
	});
})();
