{{--
    Skrip global toggle view-mode untuk SEMUA input password.
    Cara pakai: pada input tambahkan id, lalu tombol dengan atribut data-toggle-password="<id-input>".
    Menggunakan event delegation agar tetap bekerja untuk field yang ditambahkan dinamis (modal/Alpine/AJAX).
--}}
<script>
    (function () {
        if (window.__passwordToggleBound) {
            return;
        }
        window.__passwordToggleBound = true;

        document.addEventListener('click', function (event) {
            var btn = event.target.closest ? event.target.closest('[data-toggle-password]') : null;
            if (!btn) {
                return;
            }

            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) {
                return;
            }

            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            var icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !isHidden);
                icon.classList.toggle('fa-eye-slash', isHidden);
            }

            var label = isHidden ? 'Sembunyikan password' : 'Tampilkan password';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
        });
    })();
</script>
