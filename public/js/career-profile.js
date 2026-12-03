(function (global, doc) {
    'use strict';

    var MENU = {
        biodata: { title: 'Biodata', description: 'Identitas dan informasi kontak akunmu.', icon: 'M12 12a4 4 0 100-8 4 4 0 000 8zm7 9a7 7 0 10-14 0' },
        pendidikan: { title: 'Pendidikan', description: 'Riwayat pendidikan dan informasi studi.', icon: 'M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-10v5c3 3 9 3 12 0v-5' },
        keahlian: { title: 'Keahlian & Organisasi', description: 'Keahlian yang kamu kuasai dan pengalaman organisasi.', icon: 'M12 6v12m6-6H6m15 0a9 9 0 11-18 0 9 9 0 0118 0z' },
        pengalaman: { title: 'Riwayat Kerja', internTitle: 'Pengalaman', description: 'Pengalaman kerja, magang, atau proyek.', icon: 'M3 7h18M5 7V5a2 2 0 012-2h10a2 2 0 012 2v2m-14 0v12h14V7' },
        sosial: { title: 'Media Sosial', description: 'Tautan profil media sosialmu.', icon: 'M7 8a3 3 0 100-6 3 3 0 000 6zm10 14a3 3 0 100-6 3 3 0 000 6zM5 7l12 10' },
        dokumen: { title: 'Dokumen', description: 'Dokumen pendukung sesuai jalur akun.', icon: 'M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zm7 0v6h5' },
        loa: { title: 'LoA', description: 'Surat penerimaan magang yang diterbitkan admin.', icon: 'M4 4h16v16H4zM8 8h8m-8 4h8m-8 4h5' },
        sertifikat: { title: 'Sertifikat', description: 'Sertifikat setelah masa magang selesai.', icon: 'M12 3l2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z' }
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
            avatarError: ''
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
            if (menu === 'loa' || menu === 'sertifikat') {
                editing = false;
            }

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
                        return wizard.renderField(field, bio[field.n]);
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
                    ['NIK', maskNik(bio.nik)],
                    ['Nomor HP', bio.hp],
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
            html += '<p data-profile-work-error class="mt-3 text-xs text-rose-600" role="alert"></p>';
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

        function documentEntries() {
            var profile = state.editing ? state.draft : currentProfile();
            var definitions = wizard.documentsByTrack[profile.track] || [];
            var documents = profile.docs || {};
            return definitions.map(function (definition) {
                var file = documents[definition.k];
                var accept = definition.ext.split(',').map(function (extension) { return '.' + extension; }).join(',');
                var fileLabel = file
                    ? escapeHtml(file.name) + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB) • Tersimpan'
                    : 'Belum diunggah';
                return '<article class="rounded-2xl border border-gray-100 bg-white p-4 sm:flex sm:items-center sm:justify-between sm:gap-4" data-profile-doc-row="' + definition.k + '">' +
                    '<div class="min-w-0"><h3 class="text-sm font-bold text-gray-900">' + escapeHtml(definition.l) + '</h3>' +
                    '<p data-profile-doc-name class="mt-1 break-all text-xs ' + (file ? 'font-semibold text-emerald-700' : 'text-gray-500') + '">' + fileLabel + '</p>' +
                    (definition.k === 'ktp' ? '<p class="mt-2 text-xs leading-5 text-amber-800">Pastikan data pada KTP sesuai dengan biodata. Pemeriksaan dilakukan secara manual.</p>' : '') +
                    '<p data-profile-doc-error class="mt-1 text-xs text-rose-600" role="alert"></p></div>' +
                    (state.editing
                        ? '<div class="mt-3 flex shrink-0 items-center gap-2 sm:mt-0"><label for="careerProfileDoc_' + definition.k + '" class="' + ui.buttonClass('ghost') + ' px-4 py-2 text-xs">' + (file ? 'Ganti' : 'Pilih File') + '</label>' +
                          (file ? '<button type="button" data-profile-doc-delete="' + definition.k + '" class="rounded-xl px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">Hapus</button>' : '') +
                          '<input id="careerProfileDoc_' + definition.k + '" type="file" data-profile-doc-input="' + definition.k + '" accept="' + accept + '" class="sr-only"></div>'
                        : '') +
                    '</article>';
            }).join('');
        }

        function renderDocuments() {
            var definitions = wizard.documentsByTrack[currentProfile().track] || [];
            var html = '<div class="space-y-3">' + documentEntries() + '</div>';
            if (state.editing) {
                html += '<p class="mt-4 text-xs leading-5 text-gray-500">Format dan ukuran mengikuti ketentuan pada formulir profil: maksimal 2MB per file. Berkas pada demo hanya menyimpan nama dan ukuran.</p>' +
                    '<p data-profile-docs-error class="mt-2 text-xs text-rose-600" role="alert"></p>';
            }
            return html;
        }

        function renderIssuedDocuments(type) {
            var documents = mock.issuedDocuments.list(type);
            if (!documents.length) {
                var message = type === 'loa'
                    ? 'Belum ada LoA. LoA diterbitkan setelah lamaran magangmu diterima.'
                    : 'Sertifikat tersedia setelah masa magangmu selesai.';
                return '<div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50/70 px-5 py-8 text-center text-sm leading-6 text-gray-500">' + escapeHtml(message) + '</div>';
            }

            return '<div class="space-y-4">' + documents.map(function (document, index) {
                var placement = document.placement || {};
                return '<article class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">' +
                    '<div class="flex flex-wrap items-start justify-between gap-3"><div>' +
                    '<h3 class="font-extrabold text-gray-900">' + escapeHtml(document.snapshot.judul || 'Program Magang') + '</h3>' +
                    '<p class="mt-1 text-xs text-gray-500">' + escapeHtml(document.doc_number || '-') + '</p></div>' +
                    '<span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-extrabold text-emerald-700">Diterbitkan</span></div>' +
                    '<dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">' +
                    '<div><dt class="text-xs text-gray-500">Tanggal terbit</dt><dd class="mt-1 font-semibold text-gray-900">' + escapeHtml(formatDate(document.issued_at)) + '</dd></div>' +
                    '<div><dt class="text-xs text-gray-500">Periode magang</dt><dd class="mt-1 font-semibold text-gray-900">' + escapeHtml(formatDate(placement.start_date)) + ' – ' + escapeHtml(formatDate(placement.end_date)) + '</dd></div>' +
                    (type === 'sertifikat' ? '<div><dt class="text-xs text-gray-500">Nomor sertifikat</dt><dd class="mt-1 font-semibold text-gray-900">' + escapeHtml(document.doc_number || '-') + '</dd></div>' : '') +
                    '</dl><div class="mt-5 flex flex-wrap gap-3">' +
                    '<button type="button" data-issued-preview="' + type + ':' + index + '" class="' + ui.buttonClass('ghost') + '">Lihat</button>' +
                    '<button type="button" data-issued-download="' + type + ':' + index + '" class="' + ui.buttonClass('primary') + '">Unduh</button>' +
                    '</div></article>';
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
                return renderIssuedDocuments('loa');
            case 'sertifikat':
                return renderIssuedDocuments('sertifikat');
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
                    'Lengkapi profil agar biodata, pendidikan, dan berkas tersimpan pada akunmu.',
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
            var isReadOnlyMenu = state.menu === 'loa' || state.menu === 'sertifikat';
            var editButton = !state.editing && !isReadOnlyMenu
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
                if (state.draft.track === 'kerja' && !noWork && !(state.draft.work || []).length) {
                    var workError = form.querySelector('[data-profile-work-error]');
                    if (workError) {
                        workError.textContent = 'Tambahkan minimal 1 pengalaman atau pilih belum ada pengalaman kerja.';
                    }
                    return;
                }
                patch.work = state.draft.work || [];
                patch.noWork = state.draft.track === 'kerja' && noWork;
            } else if (menu === 'dokumen') {
                var documents = state.draft.docs || {};
                var definitions = wizard.documentsByTrack[state.draft.track] || [];
                var missing = definitions.filter(function (definition) {
                    return !documents[definition.k];
                });
                definitions.forEach(function (definition) {
                    var row = form.querySelector('[data-profile-doc-row="' + definition.k + '"]');
                    var error = row && row.querySelector('[data-profile-doc-error]');
                    if (error) {
                        error.textContent = documents[definition.k] ? '' : 'Dokumen ini wajib diunggah.';
                    }
                });
                var docsError = form.querySelector('[data-profile-docs-error]');
                if (missing.length) {
                    if (docsError) {
                        docsError.textContent = 'Lengkapi dokumen yang masih belum diunggah.';
                    }
                    return;
                }
                patch.docs = documents;
            }

            if (!Object.keys(patch).length) {
                return;
            }
            mock.profile.saveDraft(patch);
            ui.initNavbar();
            state.editing = false;
            state.draft = null;
            state.itemForm = null;
            state.avatarError = '';
            updateAddress(menu, false, false);
            render();
            ui.toast('Perubahan profil berhasil disimpan.');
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

        function previewIssuedDocument(type, index) {
            var document = mock.issuedDocuments.list(type)[index];
            if (!document) {
                return;
            }
            var isLoa = type === 'loa';
            var title = isLoa ? 'Surat Penerimaan Magang (LoA)' : 'Sertifikat Magang';
            var position = escapeHtml(document.snapshot.judul || 'Program Magang');
            var body = '<div class="mx-auto max-w-md border-2 border-orange-200 bg-white p-6 text-center shadow-sm sm:p-8">' +
                '<p class="text-xs font-extrabold uppercase tracking-[0.2em] text-orange-600">PT Equityworld Futures Praxis Surabaya</p>' +
                '<h4 class="mt-6 text-xl font-extrabold text-gray-900">' + title + '</h4>' +
                '<p class="mt-2 text-xs text-gray-500">Nomor: ' + escapeHtml(document.doc_number || '-') + '</p>' +
                '<div class="my-6 border-y border-gray-200 py-5 text-left text-sm leading-7 text-gray-700">' +
                '<p>Dengan ini menerangkan bahwa peserta telah ' + (isLoa ? 'diterima untuk mengikuti program magang pada posisi' : 'menyelesaikan program magang pada posisi') + ':</p>' +
                '<p class="mt-3 text-center text-base font-extrabold text-gray-900">' + position + '</p>' +
                '<p class="mt-4">Periode: ' + escapeHtml(formatDate(document.placement.start_date)) + ' – ' + escapeHtml(formatDate(document.placement.end_date)) + '</p>' +
                '</div><p class="text-xs text-gray-500">Diterbitkan ' + escapeHtml(formatDate(document.issued_at)) + '</p>' +
                '<p class="mt-5 text-xs font-semibold text-orange-700">Pratinjau demo — dokumen ini belum diterbitkan secara resmi.</p></div>';

            ui.modal({
                title: isLoa ? 'Pratinjau LoA demo' : 'Pratinjau sertifikat demo',
                body: body,
                lg: true
            });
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

            var deleteDocument = event.target.closest('[data-profile-doc-delete]');
            if (deleteDocument) {
                var documents = Object.assign({}, state.draft.docs || {});
                delete documents[deleteDocument.getAttribute('data-profile-doc-delete')];
                state.draft.docs = documents;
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

            var previewButton = event.target.closest('[data-issued-preview]');
            if (previewButton) {
                var previewParts = previewButton.getAttribute('data-issued-preview').split(':');
                previewIssuedDocument(previewParts[0], Number(previewParts[1]));
                return;
            }

            var downloadButton = event.target.closest('[data-issued-download]');
            if (downloadButton) {
                ui.toast('Pratinjau demo');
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

            var documentKey = input.getAttribute('data-profile-doc-input');
            if (documentKey) {
                var file = input.files && input.files[0];
                if (!file) {
                    return;
                }
                var definition = (wizard.documentsByTrack[currentProfile().track] || []).find(function (entry) {
                    return entry.k === documentKey;
                });
                var errorMessage = wizard.validateDocumentFile(file, definition);
                if (errorMessage) {
                    var row = input.closest('[data-profile-doc-row]');
                    var error = row && row.querySelector('[data-profile-doc-error]');
                    if (error) {
                        error.textContent = errorMessage;
                    }
                    input.value = '';
                    return;
                }
                state.draft.docs = Object.assign({}, state.draft.docs || {}, {
                    [documentKey]: { name: file.name, size: file.size }
                });
                render();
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
    }

    doc.addEventListener('DOMContentLoaded', initProfilePage);
})(window, document);
