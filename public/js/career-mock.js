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
        var authUser = global.EWF_CAREER_AUTH_USER;
        if (authUser && authUser.email) {
            return String(authUser.email).trim().toLowerCase();
        }
        var current = readStore('session', null);
        return current && current.email ? String(current.email).trim().toLowerCase() : null;
    }

    function notifyMockChange() {
        global.dispatchEvent(new CustomEvent('ewf:career-mock-updated'));
    }

    function dateOnly(date) {
        return date.toISOString().slice(0, 10);
    }

    var MINIMUM_PASSWORD_LENGTH = 8;
    var EWF_PASSWORD_POLICY = Object.freeze({
        minimumLength: MINIMUM_PASSWORD_LENGTH,
        checks: Object.freeze({
            minimumLength: function (password) { return password.length >= MINIMUM_PASSWORD_LENGTH; },
            uppercase: function (password) { return /[A-Z]/.test(password); },
            number: function (password) { return /\d/.test(password); },
            symbol: function (password) { return /[^A-Za-z0-9\s]/.test(password); }
        }),
        isDifferentFromCurrent: function (currentPassword, newPassword) {
            return newPassword !== currentPassword;
        }
    });

    global.EWF_PASSWORD_POLICY = EWF_PASSWORD_POLICY;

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
            },

            isComplete: function (email) {
                var profile = EwfCareerMock.profile.get(email) || {};
                var bio = profile.bio || {};
                var isValidNik = /^\d{16}$/.test(String(bio.nik || ''));
                var education = Array.isArray(profile.edu) ? profile.edu : [];
                var hasCurrentMagangEducation = profile.track !== 'magang'
                    || !education.some(function (item) {
                        var semester = Number(item.semester);
                        return item.now
                            && (!item.nim || !Number.isInteger(semester) || semester < 1 || semester > 14);
                    });

                return profile.selesai === true
                    && (profile.track === 'magang' || profile.track === 'kerja')
                    && isValidNik
                    && !!bio.tempatLahir
                    && !!bio.alamat
                    && hasCurrentMagangEducation;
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

            setStatus: function (jobId, status, email) {
                var targetEmail = resolveEmail(email);
                var allowedStatuses = Object.keys(EWF_APPLICATION_STATUSES);
                if (!targetEmail || allowedStatuses.indexOf(status) === -1) {
                    return null;
                }

                var allApps = readStore('applications', {});
                var list = allApps[targetEmail] || [];
                var application = list.find(function (item) {
                    return String(item.jobId) === String(jobId);
                });
                if (!application) {
                    return null;
                }

                application.status = status;
                allApps[targetEmail] = list;
                writeStore('applications', allApps);

                if (status !== 'accepted') {
                    var allDocuments = readStore('issuedDocuments', {});
                    allDocuments[targetEmail] = (allDocuments[targetEmail] || []).filter(function (document) {
                        return String(document.application_id) !== String(jobId);
                    });
                    writeStore('issuedDocuments', allDocuments);
                }

                notifyMockChange();
                return application;
            },

            cycleLastStatus: function (email) {
                var applications = EwfCareerMock.applications.list(email);
                if (!applications.length) {
                    return null;
                }

                var lastApplication = applications[0];
                var statuses = Object.keys(EWF_APPLICATION_STATUSES);
                var currentIndex = statuses.indexOf(lastApplication.status);
                var nextStatus = statuses[(currentIndex + 1 + statuses.length) % statuses.length];

                return EwfCareerMock.applications.setStatus(lastApplication.jobId, nextStatus, email);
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

        // GANTI DENGAN BACKEND; diterbitkan admin, file disimpan di penyimpanan private.
        issuedDocuments: {
            list: function (type, email) {
                var targetEmail = resolveEmail(email);
                if (!targetEmail) {
                    return [];
                }

                var acceptedApplications = EwfCareerMock.applications.list(targetEmail).filter(function (application) {
                    return application.status === 'accepted'
                        && application.snapshot
                        && application.snapshot.tipe === 'magang';
                });
                var acceptedById = {};
                acceptedApplications.forEach(function (application) {
                    acceptedById[String(application.jobId)] = application;
                });

                var allDocuments = readStore('issuedDocuments', {});
                return (allDocuments[targetEmail] || []).filter(function (document) {
                    var application = acceptedById[String(document.application_id)];
                    return document.status === 'issued'
                        && application
                        && (!type || document.type === type)
                        && (document.type !== 'sertifikat'
                            || (document.placement && document.placement.status === 'completed'));
                }).map(function (document) {
                    var application = acceptedById[String(document.application_id)];
                    return Object.assign({}, document, {
                        snapshot: application.snapshot
                    });
                });
            },

            hasLoa: function (email) {
                return EwfCareerMock.issuedDocuments.list('loa', email).length > 0;
            },

            simulateAcceptance: function (email) {
                var applications = EwfCareerMock.applications.list(email);
                var application = applications.find(function (item) {
                    return item.snapshot
                        && item.snapshot.tipe === 'magang';
                });
                if (!application) {
                    return { ok: false, reason: 'no_magang_application' };
                }

                var acceptedApplication = EwfCareerMock.applications.setStatus(
                    application.jobId,
                    'accepted',
                    email
                );
                if (!acceptedApplication) {
                    return { ok: false, reason: 'application_not_found' };
                }

                var existing = EwfCareerMock.issuedDocuments.list('loa', email).find(function (document) {
                    return String(document.application_id) === String(application.jobId);
                });
                if (existing) {
                    return { ok: true, document: existing };
                }

                var startDate = new Date();
                var endDate = new Date(startDate);
                endDate.setMonth(endDate.getMonth() + 3);
                var timestamp = Date.now();
                var document = {
                    application_id: application.jobId,
                    placement_id: application.jobId,
                    template_id: null,
                    issued_by: null,
                    issuer_label: 'Admin (simulasi)',
                    type: 'loa',
                    doc_number: 'EWF-LOA/DEMO/' + timestamp,
                    status: 'issued',
                    file_path: null,
                    requested_at: null,
                    issued_at: new Date().toISOString(),
                    placement: {
                        division: null,
                        mentor_name: null,
                        start_date: dateOnly(startDate),
                        end_date: dateOnly(endDate),
                        status: 'active'
                    }
                };
                var targetEmail = resolveEmail(email);
                var allDocuments = readStore('issuedDocuments', {});
                allDocuments[targetEmail] = allDocuments[targetEmail] || [];
                allDocuments[targetEmail].unshift(document);
                writeStore('issuedDocuments', allDocuments);
                notifyMockChange();

                return { ok: true, document: document };
            },

            simulateCompletion: function (email) {
                var loa = EwfCareerMock.issuedDocuments.list('loa', email)[0];
                if (!loa) {
                    return { ok: false, reason: 'loa_required' };
                }

                var application = EwfCareerMock.applications.find(loa.application_id, email);
                if (!application || application.status !== 'accepted') {
                    return { ok: false, reason: 'accepted_application_required' };
                }

                var targetEmail = resolveEmail(email);
                var allDocuments = readStore('issuedDocuments', {});
                var documents = allDocuments[targetEmail] || [];
                documents.forEach(function (document) {
                    if (String(document.application_id) === String(loa.application_id)) {
                        document.placement = Object.assign({}, document.placement, {
                            end_date: dateOnly(new Date()),
                            status: 'completed'
                        });
                    }
                });

                var existingCertificate = documents.find(function (document) {
                    return String(document.application_id) === String(loa.application_id)
                        && document.type === 'sertifikat';
                });
                if (!existingCertificate) {
                    documents.unshift({
                        application_id: loa.application_id,
                        placement_id: loa.placement_id,
                        template_id: null,
                        issued_by: null,
                        issuer_label: 'Admin (simulasi)',
                        type: 'sertifikat',
                        doc_number: 'EWF-SERT/DEMO/' + Date.now(),
                        status: 'issued',
                        file_path: null,
                        requested_at: null,
                        issued_at: new Date().toISOString(),
                        placement: Object.assign({}, loa.placement, {
                            end_date: dateOnly(new Date()),
                            status: 'completed'
                        })
                    });
                }

                allDocuments[targetEmail] = documents;
                writeStore('issuedDocuments', allDocuments);
                notifyMockChange();

                return { ok: true };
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
            removeStore('issuedDocuments');
            removeStore('flash');
            notifyMockChange();
        }
    };

    global.EwfCareerMock = EwfCareerMock;
})(window);
