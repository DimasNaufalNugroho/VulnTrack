/* ==========================================================================
   VulnTrack - interaksi dasar (vanilla JavaScript, tanpa pustaka eksternal)
   Modul: sidebar mobile, dropdown, flash, dialog konfirmasi, show/hide sandi,
          filter otomatis, salin ke clipboard, toast.
   ========================================================================== */
(function () {
    'use strict';

    var $ = function (selector, root) { return (root || document).querySelector(selector); };
    var $$ = function (selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); };

    // ------------------------------------------------------------ Toast
    var ICONS = {
        success: '<polyline points="20 6 9 17 4 12"/>',
        error: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        info: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>'
    };

    function iconSvg(name, size) {
        return '<svg class="icon" width="' + (size || 18) + '" height="' + (size || 18) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || ICONS.info) + '</svg>';
    }

    /** Tampilkan pesan singkat di pojok kanan bawah. type: success | error | info */
    function showToast(message, type) {
        var stack = $('#toastStack');
        if (!stack) { return; }
        type = type || 'success';

        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.innerHTML = iconSvg(type) + '<span></span>';
        toast.querySelector('span').textContent = message;
        stack.appendChild(toast);

        setTimeout(function () {
            toast.classList.add('leaving');
            setTimeout(function () { toast.remove(); }, 220);
        }, 3200);
    }

    window.showToast = showToast;

    // ------------------------------------------------------------ Sidebar (mobile)
    var sidebar = $('#sidebar');
    var backdrop = $('#sidebarBackdrop');
    var menuToggle = $('#menuToggle');

    function closeSidebar() {
        if (sidebar) { sidebar.classList.remove('open'); }
        if (backdrop) { backdrop.hidden = true; }
    }

    if (menuToggle && sidebar && backdrop) {
        menuToggle.addEventListener('click', function () {
            var isOpen = sidebar.classList.toggle('open');
            backdrop.hidden = !isOpen;
        });
        backdrop.addEventListener('click', closeSidebar);
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1024) { closeSidebar(); }
        });
    }

    // ------------------------------------------------------------ Dropdown
    function closeDropdowns(except) {
        $$('.dropdown.open').forEach(function (dropdown) {
            if (dropdown !== except) { dropdown.classList.remove('open'); }
        });
    }

    $$('[data-dropdown-toggle]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.stopPropagation();
            var dropdown = button.closest('.dropdown');
            var willOpen = !dropdown.classList.contains('open');
            closeDropdowns();
            dropdown.classList.toggle('open', willOpen);
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.dropdown')) { closeDropdowns(); }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeDropdowns();
            closeSidebar();
            closeConfirm();
        }
    });

    // ------------------------------------------------------------ Flash (pesan sekali-pakai)
    $$('.flash').forEach(function (flash) {
        var close = function () { flash.remove(); };
        var button = $('.flash-close', flash);
        if (button) { button.addEventListener('click', close); }
        var isSticky = flash.classList.contains('flash-error') || flash.classList.contains('flash-warning');
        setTimeout(close, isSticky ? 9000 : 6000);
    });

    // ------------------------------------------------------------ Dialog konfirmasi
    var confirmBackdrop = $('#confirmBackdrop');
    var confirmTitle = $('#confirmTitle');
    var confirmMessage = $('#confirmMessage');
    var confirmOk = $('#confirmOk');
    var confirmCancel = $('#confirmCancel');
    var pendingAction = null;

    function openConfirm(options) {
        if (!confirmBackdrop) {
            // Tidak ada dialog di halaman ini: langsung lanjutkan aksinya.
            if (typeof options.action === 'function') { options.action(); }
            return;
        }
        confirmTitle.textContent = options.title || 'Konfirmasi Tindakan';
        confirmMessage.textContent = options.message || 'Apakah Anda yakin?';
        pendingAction = options.action;
        confirmBackdrop.hidden = false;
        var modal = $('.modal', confirmBackdrop);
        if (modal) { modal.setAttribute('aria-hidden', 'false'); }
        confirmOk.focus();
    }

    function closeConfirm() {
        if (confirmBackdrop && !confirmBackdrop.hidden) {
            confirmBackdrop.hidden = true;
            pendingAction = null;
        }
    }

    if (confirmBackdrop) {
        confirmOk.addEventListener('click', function () {
            var action = pendingAction;
            closeConfirm();
            if (typeof action === 'function') { action(); }
        });
        confirmCancel.addEventListener('click', closeConfirm);
        confirmBackdrop.addEventListener('click', function (event) {
            if (event.target === confirmBackdrop) { closeConfirm(); }
        });
    }

    /**
     * Form dengan data-confirm="pesan" akan dimintai konfirmasi sebelum dikirim.
     * Tombol dengan data-confirm dan data-target="#idForm" mengirim form yang ditunjuk.
     */
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) { return; }
        event.preventDefault();
        var form = event.target;
        openConfirm({
            title: form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
            message: form.getAttribute('data-confirm-message') || form.getAttribute('data-confirm') || '',
            action: function () {
                form.removeAttribute('data-confirm'); // sudah disetujui: jangan tanya dua kali
                form.submit();
            }
        });
    });

    $$('[data-confirm][data-target]').forEach(function (button) {
        button.addEventListener('click', function () {
            var form = $(button.getAttribute('data-target'));
            if (!form) { return; }
            openConfirm({
                title: button.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
                message: button.getAttribute('data-confirm'),
                action: function () { form.submit(); }
            });
        });
    });

    // ------------------------------------------------------------ Tampilkan / sembunyikan kata sandi
    $$('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.classList.toggle('active', show);
            button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    // ------------------------------------------------------------ Filter yang langsung mengirim form saat diubah
    $$('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            var form = select.closest('form');
            if (!form) { return; }
            var page = $('input[name="page"]', form);
            if (page) { page.value = ''; } // ganti filter mulai lagi dari halaman 1
            form.submit();
        });
    });

    // ------------------------------------------------------------ Tombol Cetak (halaman laporan)
    $$('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () { window.print(); });
    });

    // ------------------------------------------------------------ Salin ke clipboard
    $$('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var text = button.getAttribute('data-copy');
            if (!text) {
                var source = $(button.getAttribute('data-copy-target'));
                text = source ? source.textContent.trim() : '';
            }
            if (!text) { return; }

            var done = function () { showToast('Berhasil disalin ke clipboard.', 'success'); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, function () { fallbackCopy(text, done); });
            } else {
                fallbackCopy(text, done);
            }
        });
    });

    function fallbackCopy(text, done) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        try { document.execCommand('copy'); done(); } catch (error) { showToast('Gagal menyalin.', 'error'); }
        area.remove();
    }
})();
