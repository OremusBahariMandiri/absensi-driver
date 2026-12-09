{{-- =====================================================================
     Modal konfirmasi hapus generik — pengganti native confirm()/alert()
     browser, supaya tampilannya konsisten di semua halaman (sama seperti
     modal konfirmasi "Absen Pulang" & peringatan jam di absensi-driver/
     create.blade.php).

     Cara pakai di form hapus biasa (SUBMIT langsung):
         <form action="..." method="POST"
               onsubmit="event.preventDefault(); bukaModalKonfirmasiHapus(this, 'Pesan konfirmasi di sini?'); return false;">
             @csrf @method('DELETE')
             <button type="submit">Hapus</button>
         </form>

     Cara pakai untuk aksi via tombol biasa (bukan form, mis. versi mobile
     yang isi action ke hidden form lalu submit):
         <button type="button"
             onclick="bukaModalKonfirmasiHapusAksi('Pesan konfirmasi?', function () { ...submit logic... })">
             Hapus
         </button>

     HANYA SATU modal ini perlu disertakan sekali per halaman (@include),
     dipakai bersama oleh semua tombol/form hapus di halaman tersebut.
===================================================================== --}}
<div class="modal fade" id="modalKonfirmasiHapus" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:18px; border:none;">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center pt-0">
                <i class="fas fa-trash-can fa-3x text-danger mb-3"></i>
                <h5 class="fw-semibold mb-2">Konfirmasi Hapus</h5>
                <p class="text-muted mb-0" id="modalKonfirmasiHapusPesan">Apakah Anda yakin ingin menghapus data ini?</p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger px-4 rounded-pill" id="modalKonfirmasiHapusTombol">
                    <i class="fas fa-check me-1"></i> Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    (function () {
        var aksiTertunda = null;

        function pastikanListenerTerpasang() {
            var tombol = document.getElementById('modalKonfirmasiHapusTombol');
            if (!tombol || tombol.dataset.listenerTerpasang) return;
            tombol.dataset.listenerTerpasang = '1';

            tombol.addEventListener('click', function () {
                var modalEl = document.getElementById('modalKonfirmasiHapus');
                var modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();

                if (window.AppLoading) window.AppLoading.lock(tombol, 'Menghapus...');

                if (typeof aksiTertunda === 'function') {
                    var jalankan = aksiTertunda;
                    aksiTertunda = null;
                    jalankan();
                } else if (window.AppLoading) {
                    window.AppLoading.unlock(tombol);
                }
            });
        }

        // Tampilkan modal lalu, kalau user menekan "Ya, Hapus", jalankan
        // callback bebas (dipakai versi mobile: isi action hidden form lalu
        // submit, atau aksi lain yang bukan submit form langsung).
        window.bukaModalKonfirmasiHapusAksi = function (pesan, onConfirm) {
            pastikanListenerTerpasang();
            var pesanEl = document.getElementById('modalKonfirmasiHapusPesan');
            if (pesanEl) pesanEl.textContent = pesan || 'Apakah Anda yakin ingin menghapus data ini?';
            aksiTertunda = onConfirm;

            // Jaga-jaga: tombol "Ya, Hapus" dipakai bersama oleh semua
            // form/aksi hapus di halaman ini, pastikan tidak dalam kondisi
            // terkunci/loading dari pemakaian sebelumnya sebelum ditampilkan lagi.
            var tombolKonfirmasi = document.getElementById('modalKonfirmasiHapusTombol');
            if (window.AppLoading && tombolKonfirmasi) window.AppLoading.unlock(tombolKonfirmasi);

            var modalEl = document.getElementById('modalKonfirmasiHapus');
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        };

        // Tampilkan modal lalu, kalau user menekan "Ya, Hapus", submit form
        // yang diberikan. Dipakai di onsubmit form biasa (lihat contoh di
        // atas) — form.submit() native TIDAK memicu ulang event "submit",
        // jadi aman dari perulangan tak berujung.
        window.bukaModalKonfirmasiHapus = function (form, pesan) {
            window.bukaModalKonfirmasiHapusAksi(pesan, function () {
                var tombolForm = form.querySelector('button[type="submit"]');
                if (window.AppLoading && tombolForm) {
                    window.AppLoading.lock(tombolForm, 'Menghapus...');
                }
                form.submit();
            });
        };
    })();
</script>
@endpush
@endonce
