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

Alpine.start();
