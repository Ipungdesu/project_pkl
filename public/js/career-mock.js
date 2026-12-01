/**
 * ============================================================================
 * LAPISAN MOCK API KARIR (BERBASIS localStorage)
 * ============================================================================
 * Seluruh akses penyimpanan sementara (sesi contoh, profil per email, dan
 * lamaran) dipusatkan di file ini.
 * Halaman Blade dan modul UI TIDAK boleh mengakses localStorage secara langsung.
 * ============================================================================
 */
(function (global) {
    'use strict';

    var STORAGE_PREFIX = 'ewf_karir_';

    function readStore(key, fallback) {
        try {
            var raw = global.localStorage.getItem(STORAGE_PREFIX + key);
            return raw ? JSON.parse(raw) : fallback;
        } catch (err) {
            return fallback;
        }
    }

    function writeStore(key, value) {
        try {
            global.localStorage.setItem(STORAGE_PREFIX + key, JSON.stringify(value));
        } catch (err) {
            // Abaikan error kuota penyimpanan pada mode privat/terbatas
        }
    }

    function removeStore(key) {
        try {
            global.localStorage.removeItem(STORAGE_PREFIX + key);
        } catch (err) {
            // Abaikan error penyimpanan
        }
    }

    function resolveEmail(email) {
        if (email) {
            return String(email).trim().toLowerCase();
        }
        var current = readStore('session', null);
        return current && current.email ? String(current.email).trim().toLowerCase() : null;
    }

    var EWF_APPLICATION_STATUSES = Object.freeze({
        draft: { label: 'Draft', classes: 'bg-gray-50 text-gray-600 border-gray-200' },
        submitted: { label: 'Menunggu Hasil', classes: 'bg-amber-50 text-amber-700 border-amber-200' },
        in_review: { label: 'Dalam Peninjauan', classes: 'bg-blue-50 text-blue-700 border-blue-200' },
        interview: { label: 'Wawancara', classes: 'bg-violet-50 text-violet-700 border-violet-200' },
        accepted: { label: 'Diterima', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
        rejected: { label: 'Tidak Lolos', classes: 'bg-rose-50 text-rose-700 border-rose-200' }
    });

    global.EWF_APPLICATION_STATUSES = EWF_APPLICATION_STATUSES;

    var EwfCareerMock = {
        /**
         * Manajemen sesi pengguna sementara (tanpa halaman login).
         */
        session: {
            // GANTI DENGAN BACKEND: Ambil user login aktif dari Laravel Auth (Auth::user())
            get: function () {
                return readStore('session', null);
            },

            // GANTI DENGAN BACKEND: Diisi otomatis oleh sistem autentikasi Laravel
            setUser: function (userData) {
                var email = userData && userData.email ? String(userData.email).trim().toLowerCase() : 'pelamar@ewf-surabaya.id';
                var nama = userData && userData.nama ? String(userData.nama).trim() : email.split('@')[0];
                var foto = userData && userData.foto ? userData.foto : null;
                var sessionPayload = {
                    email: email,
                    nama: nama,
                    foto: foto,
                    loggedInAt: new Date().toISOString()
                };
                writeStore('session', sessionPayload);
                return sessionPayload;
            },

            // GANTI DENGAN BACKEND: Kirim POST ke route logout Laravel
            clear: function () {
                removeStore('session');
            }
        },

        /**
         * Manajemen profil pelamar tersimpan per email.
         */
        profile: {
            // GANTI DENGAN BACKEND: GET /api/karir/profil
            get: function (email) {
                var targetEmail = resolveEmail(email);
                if (!targetEmail) {
                    return {};
                }
                var allProfiles = readStore('profiles', {});
                return allProfiles[targetEmail] || {};
            },

            // GANTI DENGAN BACKEND: PUT/PATCH /api/karir/profil/draft
            saveDraft: function (data, email) {
                var targetEmail = resolveEmail(email);
                if (!targetEmail) {
                    return null;
                }
                var allProfiles = readStore('profiles', {});
                var existing = allProfiles[targetEmail] || {};
                var merged = Object.assign({}, existing, data || {}, {
                    updatedAt: new Date().toISOString()
                });
                allProfiles[targetEmail] = merged;
                writeStore('profiles', allProfiles);
                return merged;
            },

            // GANTI DENGAN BACKEND: POST /api/karir/profil/selesai
            complete: function (data, email) {
                var targetEmail = resolveEmail(email);
                if (!targetEmail) {
                    return null;
                }
                var saved = EwfCareerMock.profile.saveDraft(
                    Object.assign({}, data || {}, { selesai: true }),
                    targetEmail
                );
                return saved;
            }
        },

        /**
         * Manajemen lamaran pelamar tersimpan per email.
         */
        applications: {
            // GANTI DENGAN BACKEND: GET /api/karir/lamaran
            list: function (email) {
                var targetEmail = resolveEmail(email);
                if (!targetEmail) {
                    return [];
                }
                var allApps = readStore('applications', {});
                return allApps[targetEmail] || [];
            },

            find: function (jobId, email) {
                if (jobId === null || typeof jobId === 'undefined') {
                    return null;
                }
                var apps = EwfCareerMock.applications.list(email);
                for (var i = 0; i < apps.length; i++) {
                    if (String(apps[i].jobId) === String(jobId)) {
                        return apps[i];
                    }
                }
                return null;
            },

            // Nanti jadi tabel applications (milik admin) dengan FK ke job_openings.
            apply: function (jobId, snapshot, jalurPelamar, email) {
                var targetEmail = resolveEmail(email);
                if (!targetEmail || jobId === null || typeof jobId === 'undefined') {
                    return { ok: false, message: 'Sesi pengguna atau lowongan tidak valid.' };
                }

                var existing = EwfCareerMock.applications.find(jobId, targetEmail);
                if (existing) {
                    return { ok: false, alreadyApplied: true, data: existing };
                }

                var allApps = readStore('applications', {});
                var list = allApps[targetEmail] || [];
                var entry = {
                    jobId: jobId,
                    snapshot: {
                        judul: String(snapshot && snapshot.judul ? snapshot.judul : ''),
                        tipe: String(snapshot && snapshot.tipe ? snapshot.tipe : '')
                    },
                    jalurPelamar: jalurPelamar || null,
                    tanggalDilamar: new Date().toISOString(),
                    status: 'submitted'
                };
                list.unshift(entry);
                allApps[targetEmail] = list;
                writeStore('applications', allApps);
                return { ok: true, data: entry };
            }
        },

        /**
         * Pesan flash sementara lintas halaman.
         */
        flash: {
            // GANTI DENGAN BACKEND: Gunakan Laravel session()->flash(...)
            set: function (message) {
                writeStore('flash', message || '');
            },

            // GANTI DENGAN BACKEND: Baca dari session('status') Blade
            consume: function () {
                var msg = readStore('flash', null);
                if (msg) {
                    removeStore('flash');
                }
                return msg;
            }
        },

        /**
         * Reset seluruh data demo di localStorage.
         */
        // GANTI DENGAN BACKEND: Hapus helper reset ini saat rilis produksi
        resetAll: function () {
            removeStore('session');
            removeStore('profiles');
            removeStore('applications');
            removeStore('flash');
        }
    };

    global.EwfCareerMock = EwfCareerMock;
})(window);
