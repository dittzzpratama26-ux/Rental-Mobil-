/**
 * js/script.js
 * Fitur:
 * - Konfirmasi sebelum hapus data (admin)
 * - Auto-hide alert (kecuali .persist)
 * - Form booking: validasi, estimasi harga, cek ketersediaan live
 */

// Lokasi folder root situs, diturunkan dari path script ini (aman untuk halaman admin & subfolder)
const SITE_BASE = (function () {
    const s = document.querySelector('script[src$="js/script.js"]');
    if (!s) return '';
    return s.getAttribute('src').replace(/js\/script\.js$/, '');
})();

document.addEventListener('DOMContentLoaded', function () {

    // Auto hide alert setelah 4 detik (alert .persist tetap tampil)
    document.querySelectorAll('.alert:not(.persist)').forEach(function (el) {
        if (el.id === 'infoKetersediaan') return;
        setTimeout(function () {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        }, 4000);
    });

    // Konfirmasi hapus data
    document.querySelectorAll('.btn-confirm-delete').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const nama = el.getAttribute('data-nama') || 'data ini';
            if (!confirm('Yakin ingin menghapus ' + nama + '?')) {
                e.preventDefault();
            }
        });
    });

    // ===== Form booking =====
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        const mobilSelect   = document.getElementById('mobil_id');
        const layananSelect = document.getElementById('layanan_id');
        const lamaSewaEl    = document.getElementById('lama_sewa');
        const tglRental     = document.getElementById('tgl_rental');
        const totalEl       = document.getElementById('estimasiTotal');
        const infoEl        = document.getElementById('infoKetersediaan');

        function hitungTotal() {
            const hargaMobil = mobilSelect && mobilSelect.selectedOptions[0] ? parseFloat(mobilSelect.selectedOptions[0].dataset.harga || 0) : 0;
            const lama = parseInt(lamaSewaEl.value) || 0;
            const hargaLayanan = layananSelect && layananSelect.selectedOptions[0] ? parseFloat(layananSelect.selectedOptions[0].dataset.harga || 0) : 0;
            totalEl.textContent = 'Rp ' + ((hargaMobil * lama) + hargaLayanan).toLocaleString('id-ID');
        }

        let timer = null;
        function cekKetersediaan() {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (!mobilSelect.value || !tglRental.value || !(parseInt(lamaSewaEl.value) > 0)) {
                    infoEl.style.display = 'none';
                    return;
                }
                const url = SITE_BASE + 'api/cek_ketersediaan.php?mobil_id=' + encodeURIComponent(mobilSelect.value)
                          + '&tgl=' + encodeURIComponent(tglRental.value) + '&lama=' + encodeURIComponent(lamaSewaEl.value);
                fetch(url, { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d.tersedia === null || d.tersedia === undefined) { infoEl.style.display = 'none'; return; }
                        infoEl.className = 'alert persist ' + (d.tersedia ? 'alert-success' : 'alert-error');
                        infoEl.textContent = (d.tersedia ? '✅ ' : '⚠️ ') + d.pesan;
                        infoEl.style.display = 'block';
                    })
                    .catch(function () { infoEl.style.display = 'none'; });
            }, 300);
        }

        [mobilSelect, lamaSewaEl, tglRental].forEach(function (el) {
            if (!el) return;
            el.addEventListener('change', function () { hitungTotal(); cekKetersediaan(); });
            el.addEventListener('input',  function () { hitungTotal(); cekKetersediaan(); });
        });
        if (layananSelect) layananSelect.addEventListener('change', hitungTotal);

        bookingForm.addEventListener('submit', function (e) {
            if (tglRental && new Date(tglRental.value) < new Date(new Date().toDateString())) {
                alert('Tanggal rental tidak boleh sebelum hari ini.');
                e.preventDefault();
                return;
            }
            if (lamaSewaEl && parseInt(lamaSewaEl.value) < 1) {
                alert('Lama sewa minimal 1 hari.');
                e.preventDefault();
            }
        });

        hitungTotal();
        cekKetersediaan();
    }

    // Toggle sidebar mobile (admin)
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            document.querySelector('.sidebar').classList.toggle('show');
        });
    }
});
