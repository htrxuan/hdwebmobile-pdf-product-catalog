/* Print button, and the print dialog on open when the catalog was opened for saving as PDF. */
(function () {
	var button = document.querySelector('.hdcat-print-button');
	if (button) {
		button.addEventListener('click', function () { window.print(); });
	}
	if (window.hdcatPrint && Number(window.hdcatPrint.auto) === 1) {
		window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
	}
})();
