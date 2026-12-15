(function (global, doc) {
    'use strict';

    var MENU = {
        biodata: { title: 'Biodata', description: 'Identitas dan informasi kontak akunmu.', icon: 'M12 12a4 4 0 100-8 4 4 0 000 8zm7 9a7 7 0 10-14 0' },
        pendidikan: { title: 'Pendidikan', description: 'Riwayat pendidikan dan informasi studi.', icon: 'M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-10v5c3 3 9 3 12 0v-5' },
        keahlian: { title: 'Keahlian & Organisasi', description: 'Keahlian yang kamu kuasai dan pengalaman organisasi.', icon: 'M12 6v12m6-6H6m15 0a9 9 0 11-18 0 9 9 0 0118 0z' },
        pengalaman: { title: 'Riwayat Kerja', internTitle: 'Pengalaman', description: 'Opsional. Pengalaman kerja, magang, atau proyek.', icon: 'M3 7h18M5 7V5a2 2 0 012-2h10a2 2 0 012 2v2m-14 0v12h14V7' },
        sosial: { title: 'Media Sosial', description: 'Opsional. Tautan profil media sosialmu.', icon: 'M7 8a3 3 0 100-6 3 3 0 000 6zm10 14a3 3 0 100-6 3 3 0 000 6zM5 7l12 10' },
        dokumen: { title: 'Dokumen', description: 'Berkas yang akan digunakan untuk melamar.', icon: 'M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zm7 0v6h5' },
        loa: { title: 'LoA', description: 'Surat penerimaan magang yang diterbitkan setelah lamaranmu diterima.', icon: 'M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zm7 0v6h5m-5 6h6m-6 3h6' },
        sertifikat: { title: 'Sertifikat', description: 'Sertifikat magang yang diterbitkan setelah masa magang selesai.', icon: 'M12 3l3 2 4-1v5c0 4-2.5 7-7 9-4.5-2-7-5-7-9V4l4 1 3-2zm-3 8l2 2 4-4' },
    };

    var LEGACY_MENU = {
        bio: 'biodata',
        biodata: 'biodata',
        edu: 'pendidikan',
        pendidikan: 'pendidikan',
        skill: 'keahlian',
        keahlian: 'keahlian',
        work: 'pengalaman',
        pengalaman: 'pengalaman',
        'riwayat-kerja': 'pengalaman',
        social: 'sosial',
        sosial: 'sosial',
        docs: 'dokumen',
        dokumen: 'dokumen',
        loa: 'loa',
        sertifikat: 'sertifikat'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[character];
        });
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        var date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        }).format(date);
    }

    function maskNik(value) {
        var nik = String(value || '');
        return /^\d{16}$/.test(nik) ? nik.slice(0, 4) + '...' + nik.slice(-2) : '-';
    }

    function rows(data) {
        return '<dl class="divide-y divide-gray-100">' + data.map(function (row) {
            return '<div class="grid grid-cols-1 gap-1 py-3 text-sm sm:grid-cols-3 sm:gap-4">' +
                '<dt class="font-medium text-gray-500">' + escapeHtml(row[0]) + '</dt>' +
                '<dd class="break-words font-semibold text-gray-900 sm:col-span-2">' + escapeHtml(row[1] || '-') + '</dd>' +
                '</div>';
        }).join('') + '</dl>';
    }

    function profileUrl(menu, editing) {
        var params = new URLSearchParams();
        if (menu && menu !== 'biodata') {
            params.set('menu', menu);
        }
        if (editing) {
            params.set('mode', 'edit');
        }
        var query = params.toString();
        return (global.EWF_CAREER_URLS || {}).profil + (query ? '?' + query : '');
    }

    function cloneProfile(profile) {
        return JSON.parse(JSON.stringify(profile || {}));
    }

    function renderEmptyState(content, title, description, href, label) {
        content.innerHTML =
            '<div class="mx-auto max-w-2xl rounded-3xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center shadow-sm sm:px-10">' +
            '  <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-500">' +
            '    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>' +
            '  </div>' +
            '  <h2 class="mt-4 text-xl font-extrabold text-gray-900">' + escapeHtml(title) + '</h2>' +
            '  <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-gray-500">' + escapeHtml(description) + '</p>' +
            '  <a href="' + escapeHtml(href) + '" class="mt-6 inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-md transition hover:bg-orange-600">' + escapeHtml(label) + '</a>' +
            '</div>';
    }

    function initProfilePage() {
        var root = doc.getElementById('careerProfileContent');
        var bridge = global.EwfCareerAuthBridge;
        var mock = global.EwfCareerMock;
        var ui = global.EwfCareerUI;
        var wizard = global.EwfCareerWizard;
        if (!root || !bridge || !mock || !ui || !wizard) {
            return;
        }

        var state = {
            menu: 'biodata',
            editing: false,
            draft: null,
            itemForm: null,
            avatarError: '',
            issuedDocuments: null,
            issuedDocumentsLoading: false
        };

        function currentProfile() {
            return mock.profile.get() || {};
        }

        function normalizeMenu(value, track) {
            var menu = LEGACY_MENU[value] || 'biodata';
            if ((menu === 'loa' || menu === 'sertifikat') && track !== 'magang') {
                return 'biodata';
            }
            if (menu === 'pengalaman' && track === 'magang') {
                return 'pengalaman';
            }
            return MENU[menu] ? menu : 'biodata';
        }

        function updateAddress(menu, editing, replace) {
            var url = profileUrl(menu, editing);
            global.history[replace ? 'replaceState' : 'pushState']({}, '', url);
        }

        function parseAddress(replaceLegacy) {
            var params = new URLSearchParams(global.location.search);
            var profile = currentProfile();
            var legacyEdit = params.get('edit');
            var rawMenu = legacyEdit || params.get('menu') || 'biodata';
            var menu = normalizeMenu(rawMenu, profile.track);
            var editing = legacyEdit !== null || params.get('mode') === 'edit';
            if (legacyEdit !== null || menu !== rawMenu || (params.has('mode') && !editing)) {
                updateAddress(menu, editing, replaceLegacy !== false);
            }

            state.menu = menu;
            state.editing = editing;
            state.draft = editing ? cloneProfile(profile) : null;
            state.itemForm = null;
            state.avatarError = '';
        }

        function currentMenuTitle() {
            var menu = MENU[state.menu];
            if (state.menu === 'pengalaman' && currentProfile().track === 'magang') {
                return menu.internTitle;
            }
            return menu.title;
        }

        function renderListItems(key, items, config) {
            if (!items.length) {
                return '<div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50/70 p-5 text-sm text-gray-500">' + escapeHtml(config.empty) + '</div>';
            }

            return '<div class="space-y-3">' + items.map(function (item, index) {
                var heading = config.heading(item);
                var details = config.details(item);
                return '<article class="rounded-2xl border border-gray-100 bg-white p-4 sm:p-5">' +
                    '<div class="flex items-start justify-between gap-3">' +
                    '  <div class="min-w-0"><h3 class="font-extrabold text-gray-900">' + escapeHtml(heading) + '</h3>' +
                    '  <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-600">' + escapeHtml(details || '-') + '</p></div>' +
                    (state.editing
                        ? '<div class="flex shrink-0 gap-1"><button type="button" data-profile-item-edit="' + key + ':' + index + '" class="rounded-lg px-2 py-1 text-xs font-bold text-orange-600 hover:bg-orange-50">Ubah</button><button type="button" data-profile-item-delete="' + key + ':' + index + '" class="rounded-lg px-2 py-1 text-xs font-bold text-rose-600 hover:bg-rose-50">Hapus</button></div>'
                        : '') +
                    '</div></article>';
            }).join('') + '</div>';
        }

        function listConfig(key) {
            if (key === 'edu') {
                return {
                    max: 3,
                    title: 'Pendidikan',
                    empty: 'Belum ada data pendidikan.',
                    fields: wizard.fieldDefinitions.edu,
                    heading: function (item) { return item.inst || 'Pendidikan'; },
                    details: function (item) {
                        return [
                            [item.jenjang, item.prodi, item.kota].filter(Boolean).join(' / '),
                            (item.mulai || '-') + ' – ' + (item.now ? 'Saat ini' : (item.lulus || '-')) + ' • IPK ' + (item.ipk || '-'),
                            item.now && currentProfile().track === 'magang' ? 'NIM ' + (item.nim || '-') + ' • Semester ' + (item.semester || '-') : ''
                        ].filter(Boolean).join('\n');
                    },
                    validate: wizard.validateEducationPeriod
                };
            }
            if (key === 'org') {
                return {
                    max: 3,
                    title: 'Organisasi',
                    empty: 'Belum ada data organisasi.',
                    fields: wizard.fieldDefinitions.org,
                    heading: function (item) { return item.nama || 'Organisasi'; },
                    details: function (item) { return [item.jabatan, item.periode].filter(Boolean).join(' • '); }
                };
            }
            return {
                max: 3,
                title: currentProfile().track === 'magang' ? 'Pengalaman' : 'Pengalaman Kerja',
                empty: 'Belum ada data pengalaman.',
                fields: wizard.fieldDefinitions.work,
                heading: function (item) { return item.usaha || 'Pengalaman'; },
                details: function (item) {
                    return [item.posisi, (item.mulai || '-') + ' – ' + (item.now ? 'Saat ini' : (item.selesai || '-')), item.desk].filter(Boolean).join('\n');
                },
                validate: wizard.validateWorkPeriod
            };
        }

        function renderItemForm(key, config) {
            var list = state.draft[key] || [];
            var index = state.itemForm.index;
            var item = index >= 0 ? list[index] : {};
            return '<div class="profile-item-form mt-4 rounded-2xl border border-orange-200 bg-orange-50/40 p-4 sm:p-5" data-profile-item-form="' + key + '">' +
                '<h3 class="mb-4 font-extrabold text-gray-900">' + (index >= 0 ? 'Ubah ' : 'Tambah ') + escapeHtml(config.title) + '</h3>' +
                '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">' +
                config.fields.filter(function (field) {
                    return !field.track || field.track === currentProfile().track;
                }).map(function (field) {
                    return wizard.renderField(
                        field,
                        item[field.n],
                        field.skipIf && item[field.skipIf],
                        field.onlyIf && !item[field.onlyIf]
                    );
                }).join('') +
                '</div><div class="mt-4 flex flex-wrap gap-3">' +
                '<button type="button" data-profile-item-save="' + key + '" class="' + ui.buttonClass('primary') + '">Simpan</button>' +
                '<button type="button" data-profile-item-cancel class="' + ui.buttonClass('ghost') + '">Batal</button>' +
                '</div></div>';
        }

        function renderListMenu(key) {
            var config = listConfig(key);
            var items = (state.editing ? state.draft[key] : currentProfile()[key]) || [];
            var html = renderListItems(key, items, config);

            if (!state.editing) {
                return html;
            }

            if (state.itemForm && state.itemForm.key === key) {
                html += renderItemForm(key, config);
            } else if (items.length < config.max) {
                html += '<button type="button" data-profile-item-add="' + key + '" class="mt-4 ' + ui.buttonClass('ghost') + '">+ Tambah ' + escapeHtml(config.title) + '</button>';
            } else {
                html += '<p class="mt-3 text-xs text-gray-500">Batas maksimal ' + config.max + ' data tercapai.</p>';
            }
            return html;
        }

        function renderBiodata() {
            var profile = state.editing ? state.draft : currentProfile();
            var user = bridge.user() || {};
            var bio = profile.bio || {};
            var avatar = profile.avatar
                ? '<img src="' + escapeHtml(profile.avatar) + '" alt="Foto profil ' + escapeHtml(bio.nama || user.nama) + '" class="h-full w-full object-cover">'
                : '<span class="text-3xl font-extrabold text-orange-600" aria-hidden="true">' + escapeHtml(user.inisial || 'P') + '</span>';

            if (state.editing) {
                return '<div class="grid grid-cols-1 gap-6 md:grid-cols-12">' +
                    '<div class="md:col-span-4">' +
                    '<div class="mx-auto flex h-32 w-32 items-center justify-center overflow-hidden rounded-3xl border border-gray-200 bg-gray-100">' + avatar + '</div>' +
                    '<div class="mt-3 flex justify-center gap-2"><label for="careerProfileAvatar" class="' + ui.buttonClass('ghost') + ' px-4 py-2 text-xs">Pilih Foto</label>' +
                    (profile.avatar ? '<button type="button" data-profile-avatar-remove class="rounded-xl px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">Hapus</button>' : '') +
                    '</div><input id="careerProfileAvatar" type="file" accept="image/jpeg,image/png" class="sr-only">' +
                    '<p class="mt-2 text-center text-xs text-gray-500">JPG/PNG, maksimal 2MB.</p>' +
                    '<p data-profile-avatar-error class="mt-1 text-center text-xs text-rose-600" role="alert">' + escapeHtml(state.avatarError) + '</p>' +
                    '</div><div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:col-span-8">' +
                    '<div class="sm:col-span-2"><label for="careerProfileEmail" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-700">Email Akun</label>' +
                    '<input id="careerProfileEmail" type="email" value="' + escapeHtml(user.email) + '" readonly class="' + wizard.inputClass + ' cursor-not-allowed bg-gray-100 text-gray-500"></div>' +
                    wizard.fieldDefinitions.bio.map(function (field) {
                        var currentField = Object.assign({}, field);
                        if (field.n === 'nik' && profile.nikPersisted) {
                            currentField.req = false;
                            currentField.ph = 'Tersimpan: ' + (profile.maskedNik || '••••');
                        } else if (field.n === 'hp' && profile.phonePersisted) {
                            currentField.req = false;
                            currentField.ph = 'Tersimpan: ' + (profile.maskedPhone || '••••');
                        }
                        return wizard.renderField(currentField, bio[field.n]);
                    }).join('') +
                    '</div></div><div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">Pastikan data biodata sesuai dengan dokumen identitas. NIK ditampilkan tersamar saat mode lihat.</div>' +
                    '';
            }

            return '<div class="flex flex-col gap-6 sm:flex-row sm:items-start">' +
                '<div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-3xl border border-gray-200 bg-gray-100">' + avatar + '</div>' +
                '<div class="min-w-0 flex-1">' + rows([
                    ['Nama Lengkap', bio.nama],
                    ['Email', user.email],
                    ['Jenis Kelamin', bio.jk],
                    ['Tanggal Lahir', formatDate(bio.lahir)],
                    ['Tempat Lahir', bio.tempatLahir],
                    ['NIK', profile.maskedNik || maskNik(bio.nik)],
                    ['Nomor HP', profile.maskedPhone || bio.hp],
                    ['Alamat', bio.alamat],
                    ['Domisili', bio.kota],
                    ['Kontak Darurat', bio.daruratNama ? bio.daruratNama + ' (' + (bio.darurat || '-') + ')' : '-']
                ]) + '</div></div>';
        }

        function renderSkills() {
            var profile = state.editing ? state.draft : currentProfile();
            var skills = profile.skills || [];
            var chips = skills.length
                ? '<div class="flex flex-wrap gap-2">' + skills.map(function (skill, index) {
                    return '<span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-bold text-orange-700">' +
                        escapeHtml(skill) +
                        (state.editing ? '<button type="button" data-profile-skill-delete="' + index + '" aria-label="Hapus keahlian ' + escapeHtml(skill) + '" class="text-rose-600">&times;</button>' : '') +
                        '</span>';
                }).join('') + '</div>'
                : '<p class="text-sm text-gray-500">Belum ada keahlian.</p>';
            var html = '<div class="space-y-6"><section><h3 class="mb-3 text-sm font-extrabold text-gray-800">Keahlian</h3>' + chips;
            if (state.editing) {
                html += '<div class="mt-4 flex flex-col gap-2 sm:flex-row"><label for="careerProfileSkillInput" class="sr-only">Keahlian baru</label>' +
                    '<input id="careerProfileSkillInput" class="' + wizard.inputClass + '" maxlength="60" placeholder="Ketik keahlian lalu tekan Enter">' +
                    '<button type="button" data-profile-skill-add class="' + ui.buttonClass('dark') + ' shrink-0">Tambah</button></div>' +
                    '<p data-profile-skill-error class="mt-2 text-xs text-rose-600" role="alert"></p>';
            }
            html += '</section><section class="border-t border-gray-100 pt-5"><h3 class="mb-1 text-sm font-extrabold text-gray-800">Organisasi</h3>' +
                '<p class="mb-4 text-xs text-gray-500">Opsional, maksimal 3 data.</p>' + renderListMenu('org') + '</section></div>';
            return html;
        }

        function renderWork() {
            var profile = state.editing ? state.draft : currentProfile();
            var html = '';
            if (profile.track === 'kerja' && state.editing) {
                html += '<label class="mb-4 inline-flex items-center gap-2.5 rounded-2xl border border-gray-200 bg-gray-50/70 p-3.5 text-sm font-semibold text-gray-800">' +
                    '<input type="checkbox" name="profileNoWork" class="h-4 w-4 accent-orange-500" ' + (profile.noWork ? 'checked' : '') + '>' +
                    '<span>Belum ada pengalaman kerja</span></label>';
            }

            if (profile.track === 'kerja' && profile.noWork) {
                html += '<p class="text-sm text-gray-600">Belum ada pengalaman kerja.</p>';
            } else {
                html += renderListMenu('work');
            }
            return html;
        }

        function renderSocial() {
            var profile = state.editing ? state.draft : currentProfile();
            var social = profile.social || {};
            if (!state.editing) {
                return rows([
                    ['Instagram', social.ig],
                    ['X', social.x],
                    ['TikTok', social.tiktok],
                    ['LinkedIn', social.linkedin],
                    ['Facebook', social.facebook]
                ]);
            }

            return '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">' +
                wizard.fieldDefinitions.social.map(function (field) {
                    return wizard.renderField(field, social[field.n]);
                }).join('') + '</div>';
        }

        function renderDocuments() {
            var profile = currentProfile();
            if (!profile.track) {
                return '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">' +
                    '<p>Jalur karir belum dipilih. Pilih jalur terlebih dahulu sebelum melengkapi dokumen.</p>' +
                    '<a href="' + escapeHtml((global.EWF_CAREER_URLS || {}).profilLengkapi || '/profil/lengkapi') + '" class="mt-4 inline-flex rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-orange-600">Pilih Jalur Karir</a>' +
                    '</div>';
            }

            var documents = profile.documents || {};
            var documentTypes = profile.track === 'magang'
                ? [
                    ['cv', 'CV', true],
                    ['proposal_magang', 'Proposal Magang', true],
                    ['ktp', 'KTP', true],
                    ['surat_pengantar', 'Surat Pengantar Kampus', false]
                ]
                : [
                    ['cv', 'CV', true],
                    ['ktp', 'KTP', true]
                ];
            var rowsHtml = documentTypes.map(function (item) {
                var document = documents[item[0]] || {};
                return '<div class="flex flex-col gap-1 border-b border-gray-100 py-3 last:border-0 sm:flex-row sm:items-center sm:justify-between">' +
                    '<span class="font-semibold text-gray-800">' + escapeHtml(item[1]) + (item[2] ? ' <span class="text-rose-500">*</span>' : ' <span class="text-xs font-medium text-gray-500">(Opsional)</span>') + '</span>' +
                    '<span class="text-sm ' + (document.uploaded ? 'font-semibold text-emerald-700' : 'text-gray-500') + '">' +
                    escapeHtml(document.uploaded ? (document.original_name || 'Sudah diunggah') : 'Belum diunggah') + '</span></div>';
            }).join('');

            return '<div>' +
                '<div class="divide-y divide-gray-100">' + rowsHtml + '</div>' +
                '<a href="' + escapeHtml((global.EWF_CAREER_URLS || {}).profilLengkapi || '/profil/lengkapi') + '?edit=docs" class="mt-5 inline-flex rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-orange-600">Kelola Dokumen</a>' +
                '</div>';
        }

        function loadIssuedDocuments() {
            if (currentProfile().track !== 'magang' || state.issuedDocumentsLoading || state.issuedDocuments !== null) {
                return;
            }

            state.issuedDocumentsLoading = true;
            var urls = global.EWF_CAREER_URLS || {};
            if (!urls.issuedDocumentsRead) {
                state.issuedDocumentsLoading = false;
                return;
            }

            global.fetch(urls.issuedDocumentsRead, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Data LoA dan Sertifikat gagal dimuat.');
                }
                return response.json();
            }).then(function (data) {
                state.issuedDocuments = {
                    loa: Array.isArray(data.loa) ? data.loa : [],
                    sertifikat: Array.isArray(data.sertifikat) ? data.sertifikat : []
                };
                state.issuedDocumentsLoading = false;
                if (state.menu === 'loa' || state.menu === 'sertifikat') {
                    render();
                }
            }).catch(function () {
                state.issuedDocuments = { loa: [], sertifikat: [] };
                state.issuedDocumentsLoading = false;
                if (state.menu === 'loa' || state.menu === 'sertifikat') {
                    render();
                }
            });
        }

        function renderIssuedDocumentPreview(document) {
            var isLoa = document.type === 'loa';
            var title = isLoa ? 'LETTER OF ACCEPTANCE' : 'SERTIFIKAT MAGANG';
            var subtitle = isLoa ? 'Surat Penerimaan Magang' : 'Sertifikat Penyelesaian Magang';
            var period = document.period || 'Periode magang belum ditentukan';
            var recipient = document.recipientName || 'Peserta Magang';
            var position = document.position || 'Posisi Magang';

            return '<div class="mx-auto max-w-3xl rounded-xl border-4 border-double border-orange-200 bg-white p-5 sm:p-8 text-center shadow-sm">' +
                '<div class="text-xs font-extrabold tracking-[0.28em] text-orange-600">PT EQUITYWORLD FUTURES</div>' +
                '<div class="mx-auto mt-3 h-px w-24 bg-orange-300"></div>' +
                '<h2 class="mt-5 font-serif text-xl font-black tracking-wide text-gray-900 sm:text-3xl">' + escapeHtml(title) + '</h2>' +
                '<p class="mt-1 text-xs font-bold uppercase tracking-widest text-gray-500">' + escapeHtml(subtitle) + '</p>' +
                '<div class="mx-auto mt-6 max-w-xl text-sm leading-7 text-gray-700">' +
                (isLoa
                    ? '<p>Dengan ini menyatakan bahwa</p>'
                    : '<p>Diberikan kepada</p>') +
                '<p class="mt-2 text-xl font-extrabold text-gray-900 sm:text-2xl">' + escapeHtml(recipient) + '</p>' +
                '<p class="mt-3">' + (isLoa ? 'diterima untuk mengikuti program magang pada posisi' : 'atas penyelesaian program magang pada posisi') + '</p>' +
                '<p class="mt-1 text-base font-extrabold text-orange-700">' + escapeHtml(position) + '</p>' +
                '<p class="mt-3 text-xs text-gray-600">Periode: ' + escapeHtml(period) + '</p>' +
                '<p class="mt-2 text-xs text-gray-600">Nomor: ' + escapeHtml(document.docNumber || '-') + '</p>' +
                '</div>' +
                '<div class="mt-8 flex items-end justify-between gap-4 border-t border-gray-100 pt-5 text-left">' +
                '<div><p class="text-[10px] font-bold uppercase text-gray-400">Diterbitkan</p><p class="mt-1 text-xs font-semibold text-gray-700">' + escapeHtml(document.issuedAtFormatted || '-') + '</p></div>' +
                '<div class="text-right"><div class="mx-auto h-10 w-28 border-b border-gray-400"></div><p class="mt-2 text-[10px] font-bold uppercase text-gray-500">PT Equityworld Futures</p></div>' +
                '</div></div>';
        }

        function openIssuedDocument(document) {
            if (!document || !document.previewUrl) {
                ui.toast('Dokumen tidak dapat dibuka.');
                return;
            }

            global.fetch(document.previewUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Pratinjau tidak dapat dibuka.');
                }
                return response.json();
            }).then(function (payload) {
                var actions = payload.fileAvailable
                    ? [{
                        label: 'Unduh',
                        variant: 'primary',
                        href: payload.downloadUrl
                    }]
                    : [{
                        label: 'Unduh',
                        variant: 'primary',
                        onClick: function () {
                            ui.toast('File resmi belum tersedia.');
                            return false;
                        }
                    }];

                ui.modal({
                    lg: true,
                    title: payload.type === 'loa' ? 'Pratinjau LoA' : 'Pratinjau Sertifikat',
                    body: renderIssuedDocumentPreview(payload),
                    actions: actions
                });
            }).catch(function (error) {
                ui.toast(error.message || 'Pratinjau tidak dapat dibuka.');
            });
        }

        function renderIssuedDocuments(type) {
            if (state.issuedDocumentsLoading || state.issuedDocuments === null) {
                return '<div class="space-y-3" aria-busy="true">' +
                    '<div class="h-28 animate-pulse rounded-2xl bg-gray-100"></div>' +
                    '<div class="h-28 animate-pulse rounded-2xl bg-gray-100"></div>' +
                    '</div>';
            }

            var documents = state.issuedDocuments[type] || [];
            if (!documents.length) {
                return '<div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50/70 px-5 py-10 text-center">' +
                    '<p class="text-sm font-bold text-gray-700">' + escapeHtml(type === 'loa'
                        ? 'Belum ada LoA. LoA diterbitkan setelah lamaran magangmu diterima.'
                        : 'Sertifikat tersedia setelah masa magangmu selesai.') + '</p>' +
                    '</div>';
            }

            return '<div class="space-y-3">' + documents.map(function (document, index) {
                var period = document.period || '-';
                var statusLabel = type === 'loa' ? 'LoA diterbitkan' : 'Sertifikat diterbitkan';
                return '<article class="rounded-2xl border border-gray-100 bg-white p-4 sm:p-5">' +
                    '<div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">' +
                    '<div class="min-w-0"><div class="flex flex-wrap items-center gap-2">' +
                    '<h3 class="font-extrabold text-gray-900">' + escapeHtml(document.position || 'Posisi Magang') + '</h3>' +
                    '<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-extrabold text-emerald-700 ring-1 ring-emerald-100">' + escapeHtml(statusLabel) + '</span>' +
                    '</div><dl class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">' +
                    '<div><dt class="text-gray-500">' + (type === 'loa' ? 'Nomor surat' : 'Nomor sertifikat') + '</dt><dd class="mt-0.5 font-semibold text-gray-900">' + escapeHtml(document.docNumber || '-') + '</dd></div>' +
                    '<div><dt class="text-gray-500">Tanggal terbit</dt><dd class="mt-0.5 font-semibold text-gray-900">' + escapeHtml(document.issuedAtFormatted || '-') + '</dd></div>' +
                    '<div class="sm:col-span-2"><dt class="text-gray-500">Periode magang</dt><dd class="mt-0.5 font-semibold text-gray-900">' + escapeHtml(period) + '</dd></div>' +
                    '</dl></div>' +
                    '<div class="flex shrink-0 gap-2"><button type="button" data-issued-preview="' + type + ':' + index + '" class="' + ui.buttonClass('ghost') + '">Lihat</button>' +
                    (document.fileAvailable
                        ? '<a href="' + escapeHtml(document.downloadUrl) + '" class="' + ui.buttonClass('primary') + '">Unduh</a>'
                        : '<button type="button" data-issued-download-empty="' + type + ':' + index + '" class="' + ui.buttonClass('primary') + '">Unduh</button>') +
                    '</div></div></article>';
            }).join('') + '</div>';
        }

        function renderMenuContent() {
            switch (state.menu) {
            case 'biodata':
                return renderBiodata();
            case 'pendidikan':
                return renderListMenu('edu');
            case 'keahlian':
                return renderSkills();
            case 'pengalaman':
                return renderWork();
            case 'sosial':
                return renderSocial();
            case 'dokumen':
                return renderDocuments();
            case 'loa':
            case 'sertifikat':
                return renderIssuedDocuments(state.menu);
            default:
                return '';
            }
        }

        function render() {
            if (!bridge.isLoggedIn()) {
                renderEmptyState(
                    root,
                    'Masuk untuk melihat profil',
                    'Profil tersimpan pada akun pelamar. Masuk atau buat akun untuk melanjutkan.',
                    (global.EWF_CAREER_URLS || {}).login || '/login',
                    'Masuk'
                );
                root.setAttribute('aria-busy', 'false');
                return;
            }

            var profile = currentProfile();
            if (!mock.profile.isComplete()) {
                renderEmptyState(
                    root,
                    'Profil belum lengkap',
                    'Lengkapi profil agar biodata dan informasi pendukung tersimpan pada akunmu.',
                    (global.EWF_CAREER_URLS || {}).profilLengkapi || '/profil/lengkapi',
                    'Lengkapi Profil'
                );
                root.setAttribute('aria-busy', 'false');
                return;
            }

            var user = bridge.user() || {};
            var avatar = user.foto
                ? '<img src="' + escapeHtml(user.foto) + '" alt="Foto profil ' + escapeHtml(user.nama) + '" class="h-full w-full object-cover">'
                : '<span class="text-2xl font-extrabold text-orange-600" aria-hidden="true">' + escapeHtml(user.inisial || 'P') + '</span>';
            var menus = ['biodata', 'pendidikan', 'keahlian', 'pengalaman', 'sosial', 'dokumen'];
            if (profile.track === 'magang') {
                menus.push('loa', 'sertifikat');
            }
            var menuLinks = menus.map(function (key) {
                var config = MENU[key];
                var title = key === 'pengalaman' && profile.track === 'magang' ? config.internTitle : config.title;
                var active = state.menu === key;
                return '<a href="' + escapeHtml(profileUrl(key, false)) + '" data-profile-menu="' + key + '" aria-current="' + (active ? 'page' : 'false') + '" class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-3 text-sm font-bold transition ' +
                    (active ? 'bg-orange-50 text-orange-700 ring-1 ring-orange-100' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900') +
                    ' lg:w-full"><svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="' + config.icon + '"/></svg><span>' + escapeHtml(title) + '</span></a>';
            }).join('');
            var menu = MENU[state.menu];
            var canEdit = state.menu !== 'loa' && state.menu !== 'sertifikat';
            var editButton = canEdit && !state.editing
                ? '<button type="button" data-profile-edit class="' + ui.buttonClass('ghost') + '">Ubah Data</button>'
                : '';
            var menuContent = renderMenuContent();
            if (state.editing) {
                menuContent = '<form data-profile-form="' + state.menu + '" class="profile-edit-form" novalidate>' +
                    menuContent +
                    '<div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-gray-100 pt-5">' +
                    '<button type="button" data-profile-cancel class="' + ui.buttonClass('ghost') + '">Batal</button>' +
                    '<button type="submit" class="' + ui.buttonClass('primary') + '">Simpan Perubahan</button>' +
                    '</div></form>';
            }

            root.innerHTML =
                '<div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)] lg:gap-6">' +
                '<aside class="min-w-0 rounded-3xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5">' +
                '<div class="flex items-center gap-3"><div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-gray-200 bg-gray-100">' + avatar + '</div>' +
                '<div class="min-w-0"><h2 class="truncate text-sm font-extrabold text-gray-900">' + escapeHtml(user.nama || 'Pelamar') + '</h2>' +
                '<p class="mt-1 truncate text-xs text-gray-500">' + escapeHtml(user.email || '') + '</p>' +
                '<span class="mt-2 inline-flex rounded-full border border-orange-200 bg-orange-50 px-2.5 py-1 text-[10px] font-extrabold text-orange-700">Jalur ' + (profile.track === 'magang' ? 'Pemagang' : 'Pekerja') + '</span></div></div>' +
                '<div class="mt-5 border-t border-gray-100 pt-4"><div class="flex items-center justify-between gap-2 text-xs"><span class="font-bold text-gray-700">Kelengkapan Data</span><span class="font-extrabold text-emerald-700">Lengkap</span></div>' +
                '<div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full w-full rounded-full bg-gradient-to-r from-orange-500 to-amber-400"></div></div>' +
                '<p class="mt-2 text-xs leading-5 text-gray-500">Data profilmu tersimpan untuk proses lamaran.</p></div>' +
                '<nav aria-label="Menu profil" class="mt-4 flex max-w-full gap-2 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0">' + menuLinks + '</nav>' +
                '</aside>' +
                '<main class="min-w-0 overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm">' +
                '<header class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 px-5 py-5 sm:px-7">' +
                '<div><h1 class="text-xl font-extrabold text-gray-900 sm:text-2xl">' + escapeHtml(currentMenuTitle()) + '</h1>' +
                '<p class="mt-1 text-sm leading-6 text-gray-500">' + escapeHtml(menu.description) + '</p></div>' + editButton +
                '</header><div class="p-5 sm:p-7">' + menuContent + '</div></main></div>';
            root.setAttribute('aria-busy', 'false');
        }

        function beginEditing() {
            state.editing = true;
            state.draft = cloneProfile(currentProfile());
            state.itemForm = null;
            updateAddress(state.menu, true, false);
            render();
        }

        function stopEditing() {
            state.editing = false;
            state.draft = null;
            state.itemForm = null;
            updateAddress(state.menu, false, false);
            render();
        }

        function showFieldError(container, fieldName, message) {
            var field = container.querySelector('[data-field="' + fieldName + '"]');
            var error = field && field.querySelector('.ewf-err');
            if (error) {
                error.textContent = message;
                error.classList.toggle('hidden', !message);
            }
        }

        function captureBiodataDraft(form) {
            if (!form || !state.draft) {
                return;
            }

            var bio = {};
            wizard.fieldDefinitions.bio.forEach(function (field) {
                if (field.t === 'radio') {
                    var checked = form.querySelector('[name="' + field.n + '"]:checked');
                    bio[field.n] = checked ? checked.value : '';
                    return;
                }
                var input = form.querySelector('[name="' + field.n + '"]');
                bio[field.n] = input ? input.value.trim() : '';
            });
            state.draft.bio = Object.assign({}, state.draft.bio || {}, bio);
        }

        function saveProfileMenu(menu, form) {
            if (state.itemForm) {
                ui.toast('Simpan atau batalkan formulir data yang sedang terbuka terlebih dahulu.');
                return;
            }

            var patch = {};
            if (menu === 'biodata' || menu === 'sosial') {
                var fields = menu === 'biodata' ? wizard.fieldDefinitions.bio : wizard.fieldDefinitions.social;
                var data = wizard.readAndValidate(form, fields);
                if (!data) {
                    return;
                }
                if (menu === 'biodata') {
                    patch.bio = data;
                    patch.avatar = state.draft.avatar || null;
                } else {
                    patch.social = data;
                }
            } else if (menu === 'pendidikan') {
                if (!(state.draft.edu || []).length) {
                    ui.toast('Tambahkan minimal 1 riwayat pendidikan.');
                    return;
                }
                patch.edu = state.draft.edu;
            } else if (menu === 'keahlian') {
                var skillError = wizard.skillListError(state.draft.skills || []);
                var skillErrorEl = form.querySelector('[data-profile-skill-error]');
                if (skillErrorEl) {
                    skillErrorEl.textContent = skillError;
                }
                if (skillError) {
                    return;
                }
                patch.skills = state.draft.skills;
                patch.org = state.draft.org || [];
            } else if (menu === 'pengalaman') {
                var noWorkInput = form.querySelector('[name="profileNoWork"]');
                var noWork = !!(noWorkInput && noWorkInput.checked);
                patch.work = state.draft.work || [];
                patch.noWork = state.draft.track === 'kerja' && noWork;
            }

            if (!Object.keys(patch).length) {
                return;
            }
            mock.profile.saveDraft(patch);
            mock.profile.flush().then(function (saved) {
                if (!saved) {
                    return;
                }

                ui.initNavbar();
                state.editing = false;
                state.draft = null;
                state.itemForm = null;
                state.avatarError = '';
                updateAddress(menu, false, false);
                render();
                ui.toast('Perubahan profil berhasil disimpan.');
            });
        }

        function saveListItem(key, container) {
            var config = listConfig(key);
            var data = wizard.readAndValidate(container, config.fields);
            if (!data) {
                return;
            }
            if (config.validate && !config.validate(data, container)) {
                return;
            }

            var items = (state.draft[key] || []).slice();
            if (state.itemForm.index >= 0) {
                items[state.itemForm.index] = data;
            } else {
                items.push(data);
            }
            state.draft[key] = items;
            state.itemForm = null;
            render();
        }

        function addSkill() {
            var input = root.querySelector('#careerProfileSkillInput');
            var value = input && input.value.trim();
            if (!value) {
                return;
            }
            var skills = (state.draft.skills || []).slice();
            if (skills.indexOf(value) !== -1) {
                return;
            }
            var error = wizard.skillListError(skills.concat(value));
            if (error === 'Maksimal 10 keahlian.') {
                var errorElement = root.querySelector('[data-profile-skill-error]');
                if (errorElement) {
                    errorElement.textContent = error;
                }
                return;
            }
            skills.push(value);
            state.draft.skills = skills;
            render();
            var nextInput = root.querySelector('#careerProfileSkillInput');
            if (nextInput) {
                nextInput.focus();
            }
        }

        root.addEventListener('click', function (event) {
            var menuLink = event.target.closest('[data-profile-menu]');
            if (menuLink) {
                event.preventDefault();
                var nextMenu = normalizeMenu(menuLink.getAttribute('data-profile-menu'), currentProfile().track);
                state.menu = nextMenu;
                state.editing = false;
                state.draft = null;
                state.itemForm = null;
                updateAddress(nextMenu, false, false);
                render();
                return;
            }

            var previewButton = event.target.closest('[data-issued-preview]');
            if (previewButton) {
                var previewParts = previewButton.getAttribute('data-issued-preview').split(':');
                var previewDocuments = state.issuedDocuments ? (state.issuedDocuments[previewParts[0]] || []) : [];
                openIssuedDocument(previewDocuments[Number(previewParts[1])]);
                return;
            }

            if (event.target.closest('[data-issued-download-empty]')) {
                ui.toast('File resmi belum tersedia.');
                return;
            }

            if (event.target.closest('[data-profile-edit]')) {
                beginEditing();
                return;
            }
            if (event.target.closest('[data-profile-cancel]')) {
                stopEditing();
                return;
            }

            var addItem = event.target.closest('[data-profile-item-add]');
            if (addItem) {
                state.itemForm = { key: addItem.getAttribute('data-profile-item-add'), index: -1 };
                render();
                return;
            }

            var editItem = event.target.closest('[data-profile-item-edit]');
            if (editItem) {
                var editParts = editItem.getAttribute('data-profile-item-edit').split(':');
                state.itemForm = { key: editParts[0], index: Number(editParts[1]) };
                render();
                return;
            }

            var deleteItem = event.target.closest('[data-profile-item-delete]');
            if (deleteItem) {
                var deleteParts = deleteItem.getAttribute('data-profile-item-delete').split(':');
                var listKey = deleteParts[0];
                var items = (state.draft[listKey] || []).slice();
                items.splice(Number(deleteParts[1]), 1);
                state.draft[listKey] = items;
                render();
                return;
            }

            var saveItemButton = event.target.closest('[data-profile-item-save]');
            if (saveItemButton) {
                var itemForm = root.querySelector('[data-profile-item-form="' + saveItemButton.getAttribute('data-profile-item-save') + '"]');
                saveListItem(saveItemButton.getAttribute('data-profile-item-save'), itemForm);
                return;
            }

            if (event.target.closest('[data-profile-item-cancel]')) {
                state.itemForm = null;
                render();
                return;
            }

            if (event.target.closest('[data-profile-skill-add]')) {
                addSkill();
                return;
            }

            var deleteSkill = event.target.closest('[data-profile-skill-delete]');
            if (deleteSkill) {
                var skills = (state.draft.skills || []).slice();
                skills.splice(Number(deleteSkill.getAttribute('data-profile-skill-delete')), 1);
                state.draft.skills = skills;
                render();
                return;
            }

            if (event.target.closest('[data-profile-avatar-remove]')) {
                captureBiodataDraft(root.querySelector('[data-profile-form="biodata"]'));
                state.draft.avatar = null;
                state.avatarError = '';
                render();
                return;
            }

            var saveButton = event.target.closest('[data-profile-save]');
            if (saveButton) {
                var form = root.querySelector('[data-profile-form="' + saveButton.getAttribute('data-profile-save') + '"]');
                saveProfileMenu(saveButton.getAttribute('data-profile-save'), form);
                return;
            }

        });

        root.addEventListener('submit', function (event) {
            var form = event.target.closest('[data-profile-form]');
            if (!form) {
                return;
            }
            event.preventDefault();
            saveProfileMenu(form.getAttribute('data-profile-form'), form);
        });

        root.addEventListener('change', function (event) {
            var input = event.target;
            if (input.name === 'profileNoWork') {
                state.draft.noWork = input.checked;
                render();
                return;
            }

            if (input.name === 'now') {
                var endField = root.querySelector('[name="lulus"]') || root.querySelector('[name="selesai"]');
                if (endField) {
                    endField.disabled = input.checked;
                    if (input.checked) {
                        endField.value = '';
                        showFieldError(root, endField.name, '');
                    }
                }
                root.querySelectorAll('[data-only-if="now"]').forEach(function (field) {
                    field.classList.toggle('hidden', !input.checked);
                });
                return;
            }

            if (input.id === 'careerProfileAvatar') {
                var avatarFile = input.files && input.files[0];
                if (!avatarFile) {
                    return;
                }
                var biodataForm = root.querySelector('[data-profile-form="biodata"]');
                captureBiodataDraft(biodataForm);
                var avatarError = wizard.validateAvatarFile(avatarFile);
                if (avatarError) {
                    state.avatarError = avatarError;
                    render();
                    return;
                }
                var avatarReader = new FileReader();
                avatarReader.onload = function () {
                    var image = new Image();
                    image.onload = function () {
                        var canvas = doc.createElement('canvas');
                        var scale = Math.min(1, 240 / Math.max(image.width, image.height));
                        canvas.width = Math.round(image.width * scale);
                        canvas.height = Math.round(image.height * scale);
                        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
                        state.draft.avatar = canvas.toDataURL('image/jpeg', 0.82);
                        state.avatarError = '';
                        captureBiodataDraft(root.querySelector('[data-profile-form="biodata"]'));
                        render();
                    };
                    image.src = avatarReader.result;
                };
                avatarReader.readAsDataURL(avatarFile);
                return;
            }

        });

        root.addEventListener('keydown', function (event) {
            if (event.target.id === 'careerProfileSkillInput' && event.key === 'Enter') {
                event.preventDefault();
                addSkill();
            }
            if (event.target.name === 'now' && event.key === ' ') {
                event.preventDefault();
                event.target.click();
            }
        });

        global.addEventListener('popstate', function () {
            parseAddress(false);
            render();
        });

        global.addEventListener('ewf:career-mock-updated', function () {
            if (!state.editing) {
                parseAddress(false);
                render();
            }
        });

        parseAddress(true);
        render();
        loadIssuedDocuments();
    }

    doc.addEventListener('DOMContentLoaded', initProfilePage);
})(window, document);
