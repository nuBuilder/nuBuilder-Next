	// =================================================================== error collection (shown to globeadmin)
	function reportError(msg, where) {
		N.jsErrors.push((where ? where + ': ' : '') + msg);
		var b = g('nuJsErrors');
		if (b) { b.classList.remove('d-none'); b.querySelector('span').textContent = (M.js_errors || 'JS errors') + ' (' + N.jsErrors.length + ')'; }
	}
	// "ResizeObserver loop completed with undelivered notifications" only says a size changed again within one frame – the browser
	// draws the next frame as usual; not an error of the form's code
	window.addEventListener('error', function (e) {
		if (/^ResizeObserver loop/.test(String(e.message || ''))) return;
		reportError(e.message + (e.lineno ? ' (line ' + e.lineno + ')' : ''), '');
	});
	window.addEventListener('unhandledrejection', function (e) { reportError(String(e.reason && e.reason.message || e.reason), 'promise'); });

