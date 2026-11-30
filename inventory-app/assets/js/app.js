/* =============================================================
   SI-INVENTORY - Script Utama (vanilla JavaScript, tanpa library)
   ============================================================= */
(function () {
    'use strict';

    /* ---------- 1. Sidebar responsif ---------- */
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const tombolMenu = document.getElementById('tombolMenu');

    function tutupSidebar() {
        if (sidebar) sidebar.classList.remove('terbuka');
        if (overlay) overlay.classList.remove('tampil');
    }

    if (tombolMenu && sidebar && overlay) {
        tombolMenu.addEventListener('click', function () {
            sidebar.classList.toggle('terbuka');
            overlay.classList.toggle('tampil');
        });
        overlay.addEventListener('click', tutupSidebar);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') tutupSidebar();
        });
    }

    /* ---------- 2. Tutup alert ---------- */
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alert = btn.closest('.alert');
            if (alert) {
                alert.style.transition = 'opacity .18s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 180);
            }
        });
    });

    /* ---------- 3. Konfirmasi sebelum aksi berbahaya ---------- */
    document.querySelectorAll('[data-konfirmasi]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const pesan = el.getAttribute('data-konfirmasi') || 'Lanjutkan aksi ini?';
            if (!window.confirm(pesan)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });

    /* ---------- 4. Isi otomatis akun demo di halaman login ---------- */
    document.querySelectorAll('.akun-demo-item').forEach(function (item) {
        item.addEventListener('click', function () {
            const u = document.getElementById('username');
            const p = document.getElementById('password');
            if (u) u.value = item.dataset.user || '';
            if (p) p.value = item.dataset.pass || '';
            if (p) p.focus();
        });
    });

    /* ---------- 5. Tampilkan / sembunyikan password ---------- */
    const tombolLiat = document.getElementById('tombolLiatPassword');
    if (tombolLiat) {
        tombolLiat.addEventListener('click', function () {
            const p = document.getElementById('password');
            if (!p) return;
            const liat = p.type === 'password';
            p.type = liat ? 'text' : 'password';
            tombolLiat.textContent = liat ? 'Sembunyi' : 'Lihat';
        });
    }

    /* ---------- 6. Penanda checkbox permission terpilih ---------- */
    document.querySelectorAll('.check-item input[type="checkbox"]').forEach(function (cb) {
        const label = cb.closest('.check-item');
        function sinkron() {
            if (label) label.classList.toggle('terpilih', cb.checked);
        }
        cb.addEventListener('change', sinkron);
        sinkron();
    });

    /* ---------- 7. Pilih / batal semua checkbox per blok ---------- */
    document.querySelectorAll('[data-pilih-semua]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const target = tombol.dataset.pilihSemua;
            const kotak = document.getElementById(target);
            if (!kotak) return;
            const semua = kotak.querySelectorAll('input[type="checkbox"]');
            const harusCentang = Array.from(semua).some(cb => !cb.checked);
            semua.forEach(function (cb) {
                cb.checked = harusCentang;
                cb.dispatchEvent(new Event('change'));
            });
        });
    });

    /* ---------- 8. Filter tabel cepat di sisi klien ---------- */
    document.querySelectorAll('[data-filter-tabel]').forEach(function (input) {
        input.addEventListener('input', function () {
            const kata = input.value.toLowerCase().trim();
            const tabel = document.querySelector(input.dataset.filterTabel);
            if (!tabel) return;
            tabel.querySelectorAll('tbody tr').forEach(function (tr) {
                tr.style.display = tr.textContent.toLowerCase().includes(kata) ? '' : 'none';
            });
        });
    });

    /* ---------- 9. Konfirmasi batch (checkbox pada tabel) ---------- */
    document.querySelectorAll('[data-cek-semua]').forEach(function (master) {
        master.addEventListener('change', function () {
            const tabel = master.closest('table');
            if (!tabel) return;
            tabel.querySelectorAll('tbody input[type="checkbox"]').forEach(function (cb) {
                cb.checked = master.checked;
            });
        });
    });
})();
