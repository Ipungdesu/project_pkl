/**
 * ============================================================================
 * AUTH BRIDGE - PENGHUBUNG STATUS LOGIN UNTUK HALAMAN KARIR & NAVBAR
 * ============================================================================
 * Semua halaman karir dan komponen navbar HANYA memakai modul ini untuk
 * mengetahui apakah pelamar sedang masuk, mengambil data profil ringkas,
 * dan melakukan keluar (logout).
 * ============================================================================
 */
(function (global) {
    'use strict';

    function getAuthUser() {
        return global.EWF_CAREER_AUTH_USER || null;
    }

    function computeInitials(nama, email) {
        var source = (nama || email || 'P').trim();
        var parts = source.split(/\s+/).filter(Boolean);
        if (parts.length >= 2) {
            return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
        }
        return source.charAt(0).toUpperCase();
    }

    function allowedType() {
        var user = getAuthUser();
        if (user) {
            if (user.role === 'magang') {
                return 'magang';
            }

            return user.role === 'karyawan' ? 'kerja' : null;
        }

        return null;
    }

    var EwfCareerAuthBridge = {
        /**
         * Mengembalikan true jika pengguna saat ini berstatus login.
         */
        isLoggedIn: function () {
            return !!getAuthUser();
        },

        /**
         * Mengembalikan objek user { nama, email, foto, inisial } atau null jika belum login.
         */
        user: function () {
            var user = getAuthUser();
            if (user) {
                var name = user.nama || user.email.split('@')[0];

                return {
                    nama: name,
                    email: user.email,
                    foto: user.foto || null,
                    inisial: computeInitials(name, user.email)
                };
            }

            return null;
        },

        allowedType: allowedType,

        /**
         * Menghapus sesi pengguna aktif dan mengarahkan kembali ke beranda.
         */
        logout: function () {
            if (getAuthUser()) {
                var logoutForm = global.document.getElementById('ewfLogoutForm');
                if (!logoutForm) {
                    throw new Error('Form logout Laravel tidak tersedia.');
                }

                logoutForm.submit();

                return;
            }

            global.location.href = (global.EWF_CAREER_URLS || {}).beranda || '/';
        }
    };

    global.EwfCareerAuthBridge = EwfCareerAuthBridge;
})(window);
