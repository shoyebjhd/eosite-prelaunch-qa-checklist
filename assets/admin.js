(function () {
	'use strict';
	var root = document.querySelector('.lg-studio');
	if (!root) return;

	var toast = document.getElementById('lg-toast');
	function showToast(msg) {
		if (!toast) return;
		toast.textContent = msg;
		toast.classList.add('is-visible');
		setTimeout(function () { toast.classList.remove('is-visible'); }, 3200);
	}
	if (toast && toast.classList.contains('is-visible') && toast.textContent.trim()) {
		setTimeout(function () { toast.classList.remove('is-visible'); }, 3400);
	}

	root.querySelectorAll('.lg-filter').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var status = btn.getAttribute('data-status');
			root.querySelectorAll('.lg-filter').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
			root.querySelectorAll('#lg-checks-table tbody tr[data-status]').forEach(function (tr) {
				tr.style.display = (status === 'ALL' || tr.getAttribute('data-status') === status) ? '' : 'none';
			});
		});
	});

	var copyBtn = document.getElementById('lg-copy-md');
	if (copyBtn && navigator.clipboard && typeof LGATE_DATA !== 'undefined') {
		copyBtn.addEventListener('click', function () {
			navigator.clipboard.writeText(copyBtn.getAttribute('data-md') || '').then(function () {
				showToast(LGATE_DATA.copied);
			});
		});
	}

	var printBtn = document.getElementById('lg-print-cert');
	if (printBtn) {
		printBtn.addEventListener('click', function () { window.print(); });
	}

	var jsonBtn = document.getElementById('lg-export-json');
	if (jsonBtn) {
		jsonBtn.addEventListener('click', function () {
			var blob = new Blob([jsonBtn.getAttribute('data-json') || '[]'], { type: 'application/json' });
			var a = document.createElement('a');
			a.href = URL.createObjectURL(blob);
			a.download = 'launchgate-audit.json';
			a.click();
		});
	}
})();
