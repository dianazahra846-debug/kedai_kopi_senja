// Pasang interaksi umum setelah elemen halaman sudah siap dipakai.
document.addEventListener('DOMContentLoaded', () => {
    const liveSearch = document.querySelector('[data-live-search]');

    // Setelah pencarian selesai, kembalikan kursor ke kolom pencarian.
    if (window.location.hash === '#live-search' && liveSearch) {
        liveSearch.focus();
        liveSearch.setSelectionRange(liveSearch.value.length, liveSearch.value.length);
    }

    // Form pencarian dikirim otomatis setelah pengguna selesai mengetik sebentar.
    document.querySelectorAll('form').forEach((form) => {
        if (form.method.toUpperCase() !== 'GET') {
            return;
        }

        const search = form.querySelector('[data-live-search]');

        if (!search) {
            return;
        }

        let searchTimer;

        search.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => {
                window.location.hash = 'live-search';
                form.requestSubmit();
            }, 400);
        });

        // Kalau filter lain diubah, pencarian langsung dijalankan ulang.
        form.querySelectorAll('select, input[type="date"]').forEach((filter) => {
            filter.addEventListener('change', () => {
                window.clearTimeout(searchTimer);
                form.requestSubmit();
            });
        });
    });

    // Sebelum aksi dikirim ke server, form yang punya data-confirm minta konfirmasi dulu.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Tombol mata ini bisa ganti tampilan password dari tersembunyi jadi terlihat.
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const password = document.getElementById(toggle.getAttribute('aria-controls'));

        if (!password) {
            return;
        }

        toggle.addEventListener('click', () => {
            const shouldShowPassword = password.type === 'password';
            password.type = shouldShowPassword ? 'text' : 'password';
            toggle.textContent = shouldShowPassword ? 'Sembunyikan' : 'Tampilkan';
            toggle.setAttribute('aria-label', shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password');
            toggle.setAttribute('aria-pressed', String(shouldShowPassword));
        });
    });
});
