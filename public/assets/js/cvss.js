/* ==========================================================================
   VulnTrack - Kalkulator CVSS v3.1 di sisi browser (vanilla JavaScript).
   Rumus sama persis dengan App\Models\CvssCalculator (referensi: FIRST.org,
   "CVSS v3.1 Specification Document" dan kalkulator resmi cvsscalc31.js).

   Pemakaian:
     - Letakkan 8 <select name="AV|AC|PR|UI|S|C|I|A"> atau <input type="radio" name="...">
       di dalam elemen [data-cvss-picker].
     - Elemen [data-cvss-score], [data-cvss-severity], [data-cvss-vector], [data-cvss-impact],
       [data-cvss-exploitability] akan diperbarui otomatis setiap ada perubahan.
     - [data-cvss-desc="AV"] menerima penjelasan nilai terpilih, [data-cvss-use-link="URL"]
       diisi tautan "pakai vektor ini", [data-cvss-reset="VEKTOR"] mereset pilihan, dan
       [data-cvss-vector-input] adalah kotak tempel vektor.
     - window.Cvss.calculate({AV:'N',...}) tersedia untuk pemakaian langsung.
   ========================================================================== */
(function () {
    'use strict';

    var METRICS = ['AV', 'AC', 'PR', 'UI', 'S', 'C', 'I', 'A'];

    // Bobot nilai metrik (CVSS v3.1 Specification, bagian 8.1)
    var WEIGHTS = {
        AV: { N: 0.85, A: 0.62, L: 0.55, P: 0.2 },
        AC: { L: 0.77, H: 0.44 },
        PR: { U: { N: 0.85, L: 0.62, H: 0.27 }, C: { N: 0.85, L: 0.68, H: 0.5 } },
        UI: { N: 0.85, R: 0.62 },
        CIA: { H: 0.56, L: 0.22, N: 0 }
    };

    function roundup(x) {
        var intInput = Math.round(x * 100000);
        if (intInput % 10000 === 0) { return intInput / 100000; }
        return (Math.floor(intInput / 10000) + 1) / 10;
    }

    /** Hitung skor dari objek metrik {AV:'N', AC:'L', ...}. Mengembalikan null jika metrik tidak lengkap. */
    function calculate(m) {
        for (var i = 0; i < METRICS.length; i++) {
            if (!m || !m[METRICS[i]]) { return null; }
        }

        var scopeChanged = m.S === 'C';
        var iss = Math.min(1 - (1 - WEIGHTS.CIA[m.C]) * (1 - WEIGHTS.CIA[m.I]) * (1 - WEIGHTS.CIA[m.A]), 0.915);
        var impact = scopeChanged
            ? 7.52 * (iss - 0.029) - 3.25 * Math.pow(iss - 0.02, 15)
            : 6.42 * iss;
        var exploitability = 8.22 * WEIGHTS.AV[m.AV] * WEIGHTS.AC[m.AC] * WEIGHTS.PR[m.S][m.PR] * WEIGHTS.UI[m.UI];

        var base = 0;
        if (impact > 0) {
            base = scopeChanged
                ? roundup(Math.min(1.08 * (impact + exploitability), 10))
                : roundup(Math.min(impact + exploitability, 10));
        }

        return {
            score: base,
            severity: severityFromScore(base),
            impact: roundup(impact),
            exploitability: roundup(exploitability),
            vector: buildVector(m)
        };
    }

    function severityFromScore(score) {
        if (score === 0) { return 'info'; }
        if (score <= 3.9) { return 'low'; }
        if (score <= 6.9) { return 'medium'; }
        if (score <= 8.9) { return 'high'; }
        return 'critical';
    }

    function buildVector(m) {
        var parts = ['CVSS:3.1'];
        for (var i = 0; i < METRICS.length; i++) {
            if (m[METRICS[i]]) { parts.push(METRICS[i] + ':' + m[METRICS[i]]); }
        }
        return parts.join('/');
    }

    /** Baca metrik dari <select> atau <input type="radio"> di dalam container. */
    function readMetrics(container) {
        var metrics = {};
        for (var i = 0; i < METRICS.length; i++) {
            var name = METRICS[i];
            var select = container.querySelector('select[name="' + name + '"]');
            var radio = container.querySelector('input[type="radio"][name="' + name + '"]:checked');
            metrics[name] = select ? select.value : (radio ? radio.value : '');
        }
        return metrics;
    }

    /** Isi satu metrik (untuk tempel vektor dan reset). */
    function setMetric(container, name, value) {
        var select = container.querySelector('select[name="' + name + '"]');
        if (select) {
            select.value = value;
            return;
        }
        var radios = container.querySelectorAll('input[type="radio"][name="' + name + '"]');
        for (var i = 0; i < radios.length; i++) {
            radios[i].checked = radios[i].value === value;
        }
    }

    /** Ubah teks vektor menjadi objek metrik; null jika formatnya tidak dikenal. */
    function parseVector(text) {
        var parts = String(text || '').trim().toUpperCase().split('/');
        if (parts.length !== 9 || parts[0].trim() !== 'CVSS:3.1') { return null; }

        var metrics = {};
        for (var i = 1; i < parts.length; i++) {
            var pair = parts[i].trim().split(':');
            if (pair.length !== 2) { return null; }
            if (METRICS.indexOf(pair[0]) === -1 || metrics[pair[0]]) { return null; }
            metrics[pair[0]] = pair[1];
        }
        return Object.keys(metrics).length === 8 ? metrics : null;
    }

    var SEVERITY_LABEL = { critical: 'Critical', high: 'High', medium: 'Medium', low: 'Low', info: 'Info / None' };
    var VECTOR_INVALID = 'Vektor tidak dikenal. Gunakan format CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:N/I:N/A:N.';

    function setText(root, attribute, text) {
        var nodes = root.querySelectorAll('[' + attribute + ']');
        for (var i = 0; i < nodes.length; i++) { nodes[i].textContent = text; }
    }

    /** Terapkan vektor ke pilihan metrik; tampilkan pesan kesalahan bila tidak valid. */
    function applyVector(picker, text) {
        var metrics = parseVector(text);
        var error = picker.querySelector('[data-cvss-vector-error]');
        var valid = metrics !== null;

        // Setiap nilai harus tersedia sebagai pilihan di form (mis. hanya N/A/L/P untuk AV).
        for (var i = 0; valid && i < METRICS.length; i++) {
            var options = picker.querySelectorAll('[name="' + METRICS[i] + '"]');
            var known = false;
            for (var j = 0; j < options.length; j++) {
                known = known || options[j].value === metrics[METRICS[i]];
            }
            valid = known;
        }

        if (!valid) {
            if (error) { error.textContent = VECTOR_INVALID; }
            return false;
        }

        for (i = 0; i < METRICS.length; i++) {
            setMetric(picker, METRICS[i], metrics[METRICS[i]]);
        }
        if (error) { error.textContent = ''; }
        return true;
    }

    function refresh(picker) {
        var result = calculate(readMetrics(picker));
        if (!result) { return; }
        var i;

        setText(picker, 'data-cvss-score', result.score.toFixed(1));
        setText(picker, 'data-cvss-vector', result.vector);
        setText(picker, 'data-cvss-impact', result.impact.toFixed(1));
        setText(picker, 'data-cvss-exploitability', result.exploitability.toFixed(1));

        // Kelas sev-* dipasang pada badge tingkat dan angka skor agar warnanya ikut berubah.
        var toneTargets = [];
        var toneNodes = picker.querySelectorAll('[data-cvss-severity], [data-cvss-score]');
        for (i = 0; i < toneNodes.length; i++) { toneTargets.push(toneNodes[i]); }
        for (i = 0; i < toneTargets.length; i++) {
            var el = toneTargets[i];
            ['critical', 'high', 'medium', 'low', 'info'].forEach(function (level) {
                el.classList.toggle('sev-' + level, level === result.severity);
            });
        }

        // Badge dengan titik warna menyimpan labelnya di anak [data-sev-label] agar titik tidak terhapus.
        var badged = picker.querySelectorAll('[data-cvss-severity]');
        for (i = 0; i < badged.length; i++) {
            var labelNode = badged[i].querySelector('[data-sev-label]');
            (labelNode || badged[i]).textContent = SEVERITY_LABEL[result.severity];
        }

        setText(picker, 'data-cvss-scope-value', result.vector.indexOf('/S:C/') !== -1 ? 'Changed' : 'Unchanged');
        setText(picker, 'data-cvss-severity-range', picker.getAttribute('data-sev-range-' + result.severity) || '');
        setText(picker, 'data-cvss-announce', 'Skor ' + result.score.toFixed(1) + ' dari 10, tingkat ' + SEVERITY_LABEL[result.severity] + '.');

        var markers = picker.querySelectorAll('[data-cvss-marker]');
        for (i = 0; i < markers.length; i++) {
            markers[i].style.left = (result.score * 10) + '%';
        }

        // Tandai opsi radio terpilih (cadangan untuk browser tanpa dukungan :has()).
        var radios = picker.querySelectorAll('input[type="radio"]');
        for (i = 0; i < radios.length; i++) {
            var option = radios[i].closest('.metric-option');
            if (option) { option.classList.toggle('selected', radios[i].checked); }
        }

        // Penjelasan tiap metrik mengikuti nilai yang sedang dipilih.
        var descriptions = picker.querySelectorAll('[data-cvss-desc]');
        for (i = 0; i < descriptions.length; i++) {
            var name = descriptions[i].getAttribute('data-cvss-desc');
            var select = picker.querySelector('select[name="' + name + '"]');
            var radio = picker.querySelector('input[type="radio"][name="' + name + '"]:checked');
            var text = radio ? (radio.getAttribute('data-desc') || '')
                : (select ? (select.options[select.selectedIndex].getAttribute('data-desc') || '') : '');
            if (text) { descriptions[i].textContent = text; }
        }

        // Form kerentanan dan form kalkulator menyimpan vektor final di input tersembunyi bernama cvss_vector.
        var form = picker.closest('form');
        var hidden = form ? form.querySelector('input[type="hidden"][name="cvss_vector"]') : null;
        if (hidden) { hidden.value = result.vector; }

        // Tombol "salin" memakai vektor terbaru.
        var copy = picker.querySelector('[data-copy-target]');
        if (copy) { copy.setAttribute('data-copy', result.vector); }

        // Tautan "pakai untuk kerentanan baru" membawa vektor terbaru.
        var links = picker.querySelectorAll('[data-cvss-use-link]');
        for (i = 0; i < links.length; i++) {
            var base = links[i].getAttribute('data-cvss-use-link');
            links[i].setAttribute('href', base + (base.indexOf('?') === -1 ? '?' : '&') + 'vector=' + encodeURIComponent(result.vector));
        }

        picker.dispatchEvent(new CustomEvent('cvss:change', { detail: result }));
    }

    function init() {
        var pickers = document.querySelectorAll('[data-cvss-picker]');
        for (var i = 0; i < pickers.length; i++) {
            (function (picker) {
                picker.addEventListener('change', function () { refresh(picker); });

                // Reset ke vektor awal yang ditentukan server.
                var reset = picker.querySelector('[data-cvss-reset]');
                if (reset) {
                    reset.addEventListener('click', function () {
                        applyVector(picker, reset.getAttribute('data-cvss-reset') || '');
                        refresh(picker);
                    });
                }

                // Tempel vektor: terapkan langsung tanpa mengirim form (form tetap bisa dikirim tanpa JavaScript).
                var importInput = picker.querySelector('[data-cvss-vector-input]');
                if (importInput) {
                    var submitHandler = function (event) {
                        event.preventDefault();
                        if (importInput.value.trim() === '') {
                            refresh(picker);
                        } else if (applyVector(picker, importInput.value)) {
                            importInput.value = '';
                            refresh(picker);
                        }
                    };
                    picker.addEventListener('submit', submitHandler);
                    importInput.addEventListener('keydown', function (event) {
                        if (event.key === 'Enter') { submitHandler(event); }
                    });
                }

                refresh(picker);
            })(pickers[i]);
        }
    }

    window.Cvss = { calculate: calculate, buildVector: buildVector, severityFromScore: severityFromScore, METRICS: METRICS };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
