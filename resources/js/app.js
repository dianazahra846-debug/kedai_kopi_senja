// Pasang interaksi umum setelah elemen halaman tersedia di DOM.
document.addEventListener('DOMContentLoaded', () => {
    const liveSearch = document.querySelector('[data-live-search]');

    // Kembalikan fokus ke kolom pencarian setelah formulir GET memuat ulang halaman.
    if (window.location.hash === '#live-search' && liveSearch) {
        liveSearch.focus();
        liveSearch.setSelectionRange(liveSearch.value.length, liveSearch.value.length);
    }

    // Form GET dengan kolom live-search dikirim otomatis setelah jeda ketikan.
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

        // Perubahan filter lain langsung menjalankan ulang pencarian.
        form.querySelectorAll('select, input[type="date"]').forEach((filter) => {
            filter.addEventListener('change', () => {
                window.clearTimeout(searchTimer);
                form.requestSubmit();
            });
        });
    });

    // Form dengan data-confirm meminta persetujuan sebelum aksi dikirim ke server.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Tombol aksesibilitas ini berganti antara menampilkan dan menyamarkan kata sandi.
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
