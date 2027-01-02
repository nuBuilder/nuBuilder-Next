/* Admin tools → Branding (pages/nubranding.php): live preview of logo, title, accent colour and environment label. */
(function () {
	'use strict';
	const $ = (id) => document.getElementById(id);
	const box = $('brandPreview');
	if (!box) return;

	const lum = (hex) => {
		const c = [1, 3, 5].map((i) => parseInt(hex.substr(i, 2), 16) / 255).map((v) => (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4)));
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	};
	// as NuBranding::onColor(): white text while the contrast is at least 3:1
	const onColor = (hex) => ((1.05) / (lum(hex) + 0.05) >= 3 ? '#fff' : '#000');

	function accent() {
		if (!$('accent_on')) return;                              // the accent colour is in the themes
		const on = $('accent_on').checked;
		const c = $('accent').value;
		$('accentHex').textContent = c;
		$('accent').disabled = !on;
		const set = (el, props) => Object.keys(props).forEach((k) => { el.style[k] = on ? props[k] : ''; });
		set($('prevBtn'), { backgroundColor: c, borderColor: c, color: onColor(c) });
		set($('prevBtnOutline'), { borderColor: c, color: c });
		set($('prevLink'), { color: c });
		set($('prevCheck'), { backgroundColor: c, borderColor: c });
	}

	const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
	// the nearest darker shade on which white text reaches 4.5 : 1 (as NuBranding::readable())
	const darker = (hex) => {
		for (let p = 0; p <= 1; p += 0.05) {
			const c = '#' + [1, 3, 5].map((i) => Math.round(parseInt(hex.substr(i, 2), 16) * (1 - p)).toString(16).padStart(2, '0')).join('');
			if (ratio(c, '#ffffff') >= 4.5) return c;
		}
		return '#000000';
	};
	/** Contrast of the label's text, and a darker shade while it is hard to read. */
	function envContrast() {
		const box = $('envContrast'), c = $('env_color').value, on = onColor(c) === '#fff' ? '#ffffff' : '#000000', r = ratio(c, on);
		if (!box) return;
		box.hidden = $('env_label').value.trim() === '';
		const low = r < 4.5, use = $('envShade');
		$('envRatio').textContent = (low ? box.dataset.low : box.dataset.ok).replace('%s', (Math.floor(r * 10) / 10).toLocaleString(document.documentElement.lang || 'en', {minimumFractionDigits: 1}) + ' : 1');
		box.classList.toggle('text-warning-emphasis', low);
		box.classList.toggle('text-body-secondary', !low);
		use.hidden = !low;
		if (low) { const d = darker(c); use.dataset.color = d; $('envShadeText').textContent = box.dataset.use.replace('%s', d); $('envShadeSw').style.backgroundColor = d; }
	}
	if ($('envShade')) $('envShade').addEventListener('click', () => {
		$('env_color').value = $('envShade').dataset.color;
		$('env_color').dispatchEvent(new Event('input', {bubbles: true}));
		$('env_color').focus();
	});

	function env() {
		const label = $('env_label').value.trim();
		const badge = $('prevEnv');
		badge.textContent = label;
		badge.hidden = label === '';
		badge.style.backgroundColor = $('env_color').value;
		badge.style.color = onColor($('env_color').value);
		envContrast();
	}

	function logo() {
		const input = $('logo_light');
		const remove = $('remove_light');
		const img = $('prevLogo');
		if (input.files && input.files[0]) {
			// as data: URL – the CSP allows img-src 'self' data:, not blob:
			const reader = new FileReader();
			reader.onload = () => { img.src = String(reader.result); };
			reader.readAsDataURL(input.files[0]);
		} else if (remove && remove.checked) {
			img.src = box.dataset.defaultLogo;
		} else {
			img.src = box.dataset.ownLogo || box.dataset.defaultLogo;
		}
	}

	// Show logo: the preview is the top bar – no logo there unless "everywhere"
	function logoShow() {
		$('prevLogo').hidden = $('logo_show').value !== 'all';
		const l = $('show_title_lbl');                     // "next to the logo" only while the logo is in the top bar
		if (l) l.textContent = l.getAttribute($('logo_show').value === 'all' ? 'data-logo' : 'data-bar');
	}
	$('logo_show').addEventListener('change', logoShow);
	logoShow();

	function title() {
		const t = $('prevTitle'), f = $('title');
		if (f) t.textContent = f.value.trim() || f.getAttribute('data-cfg') || '';
		t.hidden = !$('show_title').checked || t.textContent.trim() === '';
	}

	if ($('accent_on')) {
		['accent_on', 'accent'].forEach((id) => $(id).addEventListener('input', accent));
		$('accent_on').addEventListener('change', accent);
	}
	['env_label', 'env_color'].forEach((id) => $(id).addEventListener('input', env));
	$('logo_light').addEventListener('change', logo);
	if ($('remove_light')) $('remove_light').addEventListener('change', logo);
	$('show_title').addEventListener('change', title);
	if ($('title')) $('title').addEventListener('input', title);
	$('prevLink').addEventListener('click', (e) => e.preventDefault());
	accent(); env(); title();
}());
