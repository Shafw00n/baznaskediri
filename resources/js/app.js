import Alpine from 'alpinejs';
import Swal from 'sweetalert2';

// Expose tools ke global window
window.Swal = Swal;
window.Alpine = Alpine;

// Helper global untuk Alert/Confirm dengan tema BAZNAS Kediri
window.confirmLogout = function(formId = 'logout-form') {
    Swal.fire({
        title: 'Keluar dari Portal?',
        text: 'Sesi Anda saat ini akan diakhiri secara aman.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626', // red-600
        cancelButtonColor: '#f8fafc', // slate-50
        confirmButtonText: 'Ya, Keluar Portal',
        cancelButtonText: '<span style="color: #475569; font-weight: 600;">Batal</span>',
        reverseButtons: true, // Tombol batal di sebelah kiri
        customClass: {
            popup: 'rounded-[1.5rem] shadow-2xl border border-slate-100 pb-2',
            title: 'font-display font-extrabold text-slate-800 text-2xl mt-4',
            htmlContainer: 'text-sm text-slate-500 font-medium',
            confirmButton: 'rounded-xl font-semibold px-6 py-3 shadow-lg shadow-red-600/20 transition-all hover:shadow-xl hover:-translate-y-0.5',
            cancelButton: 'rounded-xl font-semibold px-6 py-3 border border-slate-200 transition-all hover:bg-slate-100',
            actions: 'gap-3 w-full justify-center mt-6',
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Loading state saat submit
            Swal.fire({
                title: 'Mengakhiri Sesi...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            const form = document.getElementById(formId);
            if (form) {
                form.submit();
            }
        }
    });
};

window.confirmDelete = function(form, message = 'Yakin ingin menghapus?') {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        cancelButtonColor: '#f8fafc',
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: '<span style="color: #475569; font-weight: 600;">Tidak</span>',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-[1.5rem] shadow-2xl border border-slate-100 pb-2',
            title: 'font-display font-extrabold text-slate-800 text-2xl mt-4',
            htmlContainer: 'text-sm text-slate-500 font-medium',
            confirmButton: 'rounded-xl font-semibold px-6 py-3 shadow-lg shadow-red-600/20 transition-all hover:shadow-xl hover:-translate-y-0.5',
            cancelButton: 'rounded-xl font-semibold px-6 py-3 border border-slate-200 transition-all hover:bg-slate-100',
            actions: 'gap-3 w-full justify-center mt-6',
        }
    }).then((result) => {
        // Klik "Tidak" / tutup -> batal, tidak melakukan apa-apa
        if (!result.isConfirmed) return;

        // Kirim via method form asli (POST + _method=DELETE dalam FormData) agar redirect 302 Laravel diikuti sebagai GET, bukan DELETE berulang.
        const method = (form.getAttribute('method') || form.method || 'POST').toUpperCase();
        const body = new FormData(form);
        const token = document.querySelector('meta[name="csrf-token"]')?.content;

        Swal.fire({
            title: 'Menghapus...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading(),
        });

        fetch(form.action, {
            method,
            body,
            headers: token ? { 'X-CSRF-TOKEN': token } : {},
            redirect: 'follow',
        })
            .then((res) => {
                if (!res.ok) throw new Error('Gagal menghapus.');
                return Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Dihapus',
                    text: 'Data telah berhasil dihapus.',
                    confirmButtonColor: '#047857',
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'rounded-[1.5rem] shadow-2xl border border-slate-100',
                        title: 'font-display font-extrabold text-slate-800 text-2xl mt-4',
                        confirmButton: 'rounded-xl font-semibold px-6 py-3 bg-emerald-700 shadow-lg shadow-emerald-700/20',
                    },
                });
            })
            .then(() => window.location.reload())
            .catch(() => Swal.fire({
                icon: 'error',
                title: 'Gagal Menghapus',
                text: 'Terjadi kesalahan saat menghapus data. Coba lagi.',
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'rounded-[1.5rem] shadow-2xl border border-slate-100',
                    title: 'font-display font-extrabold text-slate-800 text-2xl mt-4',
                },
            }));
    });
};

Alpine.start();
