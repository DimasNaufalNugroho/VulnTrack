/* ==========================================================================
   VulnTrack - halaman laporan: petunjuk jumlah temuan mengikuti target yang dipilih.
   ========================================================================== */
(function () {
    'use strict';

    var select = document.querySelector('[data-report-target]');
    if (!select) { return; }

    var hints = document.querySelectorAll('[data-target-hint]');

    function showHint() {
        for (var i = 0; i < hints.length; i++) {
            hints[i].hidden = hints[i].getAttribute('data-target-hint') !== select.value;
        }
    }

    select.addEventListener('change', showHint);
    showHint();
})();
