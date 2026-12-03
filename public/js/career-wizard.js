/**
 * ============================================================================
 * MODUL WIZARD PILIH AKUN & PROFIL RESUME (MILESTONE 2)
 * ============================================================================
 * Mengatur halaman:
 * 1. Pilih Akun (/pilih-jalur)
 * 2. Pengantar + Wizard Profil Resume (/profil/lengkapi)
 *
 * Seluruh data tersimpan ke layer mock (window.EwfCareerMock) per langkah,
 * status login dibaca dari window.EwfCareerAuthBridge, dan komponen UI
 * memakai window.EwfCareerUI (gaya landing page).
 * ============================================================================
 */
(function (global, doc) {
    'use strict';

    var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var TRACK_LABEL = { magang: 'Pemagang', kerja: 'Pekerja' };
    var KEYS_BY_TRACK = {
        magang: ['bio', 'edu', 'skill', 'social', 'docs', 'review'],
        kerja: ['bio', 'edu', 'skill', 'work', 'social', 'docs', 'review']
    };
    var STEP_TITLES = {
        bio: 'Biodata',
        edu: 'Pendidikan',
        skill: 'Keahlian & Organisasi',
        work: 'Riwayat Kerja',
        social: 'Media Sosial',
        docs: 'Dokumen',
        review: 'Tinjau Data'
    };
    var STEP_HEADERS = {
        bio: ['Data Personal', 'Lengkapi identitas diri Anda dengan benar untuk keperluan administrasi rekrutmen.'],
        edu: ['Riwayat Pendidikan', 'Tambahkan minimal 1 dan maksimal 3 riwayat pendidikan terakhir Anda.'],
        skill: ['Keahlian & Organisasi', 'Masukkan keahlian yang Anda kuasai serta pengalaman organisasi (opsional).'],
        work: ['Riwayat Kerja', 'Cantumkan pengalaman kerja terakhir Anda (maks. 3) atau centang jika belum memiliki pengalaman.'],
        social: ['Media Sosial (Opsional)', 'Tautan profil media sosial profesional atau personal Anda.'],
        docs: ['Dokumen Pendukung', 'Unggah seluruh dokumen wajib sesuai jalur Anda (maksimal 2MB per file).']
    };
    var DOCS_BY_TRACK = {
        kerja: [
            { k: 'cv', l: 'Curriculum Vitae (CV)', ext: 'pdf' },
            { k: 'surat', l: 'Surat Lamaran Kerja', ext: 'pdf' },
            { k: 'ktp', l: 'Fotokopi KTP', ext: 'pdf,jpg,jpeg,png' },
            { k: 'foto', l: 'Pas Foto 4x6', ext: 'jpg,jpeg,png' }
        ],
        magang: [
            { k: 'cv', l: 'Curriculum Vitae (CV)', ext: 'pdf' },
            { k: 'surat', l: 'Surat Lamaran Kerja', ext: 'pdf' },
            { k: 'ktp', l: 'Fotokopi KTP', ext: 'pdf,jpg,jpeg,png' },
            { k: 'pengantar', l: 'Surat Pengantar dari Kampus', ext: 'pdf' },
            { k: 'proposal', l: 'Proposal', ext: 'pdf' }
        ]
    };

    var YEARS = (function () {
        var list = [];
        var maxYear = new Date().getFullYear() + 6;
        for (var y = maxYear; y >= 1990; y--) {
            list.push(String(y));
        }
        return list;
    })();

    var PHONE_RE = /^08\d{7,12}$/; // 08xxxxxxxxxx (9-14 digit)
    var PHONE_MSG = 'Gunakan format 08xxxxxxxxxx (9-14 digit).';
    var URL_RE = /^(https?:\/\/)?[\w.-]+\.[a-z]{2,}(\/\S*)?$/i;
    var NIK_RE = /^\d{16}$/;
    var NIK_MSG = 'NIK harus 16 digit angka';

    function maskNik(value) {
        var nik = String(value || '');
        return NIK_RE.test(nik) ? nik.slice(0, 4) + '...' + nik.slice(-2) : '-';
    }

    function esc(str) {
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function formatDate(str) {
        if (!str) return '-';
        var d = new Date(str);
        if (isNaN(d.getTime())) return str;
        return d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
    }

    function formatMonth(str) {
        if (!str) return '-';
        var p = str.split('-');
        if (p.length < 2) return str;
        return (MONTHS[parseInt(p[1], 10) - 1] || p[1]) + ' ' + p[0];
    }

    function getBridge() {
        return global.EwfCareerAuthBridge;
    }

    function getMock() {
        return global.EwfCareerMock;
    }

    function getUI() {
        return global.EwfCareerUI;
    }

    function getUrls() {
        return global.EWF_CAREER_URLS || {};
    }

    function renderAuthGate(container) {
        var urls = getUrls();
        container.innerHTML =
            '<div class="bg-white rounded-3xl p-8 sm:p-12 border border-gray-100 shadow-xl text-center max-w-lg mx-auto space-y-4">' +
            '  <div class="w-14 h-14 rounded-2xl bg-orange-50 border border-orange-200 text-orange-500 flex items-center justify-center mx-auto">' +
            '    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>' +
            '  </div>' +
            '  <h2 class="text-2xl font-extrabold text-gray-900">Masuk untuk melanjutkan</h2>' +
            '  <p class="text-sm text-gray-600">Halaman ini khusus untuk pelamar yang sudah masuk. Silakan masuk terlebih dahulu atau gunakan tombol <b>Simulasikan login</b> di panel DEMO kiri bawah.</p>' +
            '  <div class="pt-2 flex flex-wrap justify-center gap-3">' +
            '    <a href="' + esc(urls.login || '/login') + '" class="' + getUI().buttonClass('primary') + '">Masuk / Daftar</a>' +
            '    <a href="' + esc(urls.beranda || '/') + '" class="' + getUI().buttonClass('ghost') + '">Ke Beranda</a>' +
            '  </div>' +
            '</div>';
    }

    /* ========================================================================
     * HALAMAN 1: PILIH AKUN (/pilih-jalur)
     * ======================================================================== */
    function initPilihJalur() {
        var box = doc.getElementById('ewfJalurPage');
        if (!box) return;

        var bridge = getBridge();
        var mock = getMock();
        var ui = getUI();
        var urls = getUrls();

        if (!bridge || !bridge.isLoggedIn()) {
            renderAuthGate(box);
            return;
        }

        var profile = mock.profile.get() || {};
        if (mock.profile.isComplete()) {
            box.innerHTML =
                '<div class="bg-white rounded-3xl p-8 sm:p-10 border border-gray-100 shadow-xl text-center max-w-xl mx-auto space-y-4">' +
                '  <div class="w-14 h-14 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mx-auto">' +
                '    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>' +
                '  </div>' +
                '  <h2 class="text-2xl font-extrabold text-gray-900">Profil Anda sudah lengkap</h2>' +
                '  <p class="text-sm text-gray-600">Anda terdaftar pada jalur <b>' + esc(TRACK_LABEL[profile.track] || '-') + '</b>. Jalur akun tidak dapat diubah setelah profil selesai dilengkapi.</p>' +
                '  <div class="pt-2 flex flex-wrap justify-center gap-3">' +
                '    <a href="' + esc(urls.karir || '/peluang-karir') + '" class="' + ui.buttonClass('primary') + '">Lihat Peluang Karir</a>' +
                '    <a href="' + esc(urls.profil || '/profil') + '" class="' + ui.buttonClass('ghost') + '">Lihat Profil</a>' +
                '  </div>' +
                '</div>';
            return;
        }

        var selected = profile.track || '';

        box.innerHTML =
            '<div class="bg-white rounded-3xl p-6 sm:p-10 border border-gray-100 shadow-xl max-w-4xl mx-auto">' +
            '  <div class="text-center max-w-2xl mx-auto mb-8">' +
            '    <span class="inline-block text-xs font-bold uppercase tracking-widest text-orange-500 mb-2">Langkah Awal Pendaftaran</span>' +
            '    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Apakah kamu masih terdaftar sebagai pelajar / mahasiswa aktif?</h2>' +
            '    <p class="text-sm text-gray-500 mt-2">Pilihan ini menentukan alur pengisian serta daftar dokumen yang perlu disiapkan. Anda masih dapat mengganti jalur sebelum profil dikirim.</p>' +
            '  </div>' +
            '  <div class="grid grid-cols-1 md:grid-cols-2 gap-6" id="ewfTrackCards">' +
            '    <label class="ewf-track-card relative flex flex-col items-center text-center p-6 sm:p-8 rounded-3xl border-2 cursor-pointer transition duration-200 ' + (selected === 'magang' ? 'border-orange-500 bg-orange-50/50 shadow-md' : 'border-gray-200 hover:border-orange-300 bg-white') + '">' +
            '      <input type="radio" name="ewfTrack" value="magang" class="sr-only" ' + (selected === 'magang' ? 'checked' : '') + '>' +
            '      <div class="w-14 h-14 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center mb-4">' +
            '        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>' +
            '      </div>' +
            '      <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-orange-100 text-orange-700 mb-2">Jalur Pemagang</span>' +
            '      <span class="text-base sm:text-lg font-extrabold text-gray-900">Ya, saya masih aktif sebagai pelajar / mahasiswa</span>' +
            '      <span class="text-xs text-gray-500 mt-2">6 langkah pengisian • Memerlukan Surat Pengantar Kampus &amp; Proposal</span>' +
            '    </label>' +
            '    <label class="ewf-track-card relative flex flex-col items-center text-center p-6 sm:p-8 rounded-3xl border-2 cursor-pointer transition duration-200 ' + (selected === 'kerja' ? 'border-orange-500 bg-orange-50/50 shadow-md' : 'border-gray-200 hover:border-orange-300 bg-white') + '">' +
            '      <input type="radio" name="ewfTrack" value="kerja" class="sr-only" ' + (selected === 'kerja' ? 'checked' : '') + '>' +
            '      <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-800 flex items-center justify-center mb-4">' +
            '        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>' +
            '      </div>' +
            '      <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-slate-100 text-slate-800 mb-2">Jalur Pekerja</span>' +
            '      <span class="text-base sm:text-lg font-extrabold text-gray-900">Tidak, saya sudah lulus / telah bekerja</span>' +
            '      <span class="text-xs text-gray-500 mt-2">7 langkah pengisian • Termasuk Riwayat Kerja &amp; Pas Foto 4x6</span>' +
            '    </label>' +
            '  </div>' +
            '  <div class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-4 pt-6 border-t border-gray-100">' +
            '    <p class="text-xs text-gray-500">Data draft yang sudah Anda isi sebelumnya akan tetap tersimpan jika Anda mengganti jalur.</p>' +
            '    <button type="button" id="ewfBtnPilihAkun" class="' + ui.buttonClass('primary') + ' w-full sm:w-auto" ' + (selected ? '' : 'disabled') + '>Pilih Jalur &amp; Lanjutkan &rarr;</button>' +
            '  </div>' +
            '</div>';

        var radios = box.querySelectorAll('input[name="ewfTrack"]');
        var btn = doc.getElementById('ewfBtnPilihAkun');
        var cards = box.querySelectorAll('.ewf-track-card');

        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                selected = radio.value;
                btn.disabled = false;
                cards.forEach(function (card) {
                    var isThis = card.querySelector('input').checked;
                    card.classList.toggle('border-orange-500', isThis);
                    card.classList.toggle('bg-orange-50/50', isThis);
                    card.classList.toggle('shadow-md', isThis);
                    card.classList.toggle('border-gray-200', !isThis);
                    card.classList.toggle('bg-white', !isThis);
                });
            });
        });

        btn.addEventListener('click', function () {
            if (!selected) return;
            var currentStep = profile.step || 0;
            var newKeys = KEYS_BY_TRACK[selected];
            if (currentStep >= newKeys.length) {
                currentStep = 0;
            }
            var savedProfile = mock.profile.saveDraft({
                track: selected,
                step: currentStep
            });
            if (!savedProfile) {
                ui.toast('Pilihan jalur belum tersimpan. Silakan coba kembali.');
                return;
            }

            var csrfMeta = doc.querySelector('meta[name="csrf-token"]');
            if (!csrfMeta || !urls.trackUpdate) {
                ui.toast('Fitur penyimpanan jalur belum tersedia. Muat ulang halaman dan coba kembali.');
                return;
            }

            btn.disabled = true;
            fetch(urls.trackUpdate, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfMeta.content
                },
                body: JSON.stringify({ track: selected })
            }).then(function (response) {
                if (response.ok) {
                    global.location.href = urls.profilLengkapi || '/profil/lengkapi';
                    return;
                }

                return response.json().then(function (data) {
                    var validationMessage = data.errors && data.errors.track && data.errors.track[0];
                    throw new Error(validationMessage || data.message || 'Pilihan jalur tidak dapat disimpan.');
                }, function () {
                    throw new Error('Pilihan jalur tidak dapat disimpan. Silakan coba kembali.');
                });
            }).catch(function (error) {
                btn.disabled = false;
                console.error('Career track update failed.', error);
                ui.toast(error.message || 'Pilihan jalur tidak dapat disimpan. Silakan coba kembali.');
            });
        });
    }

    /* ========================================================================
     * HELPER FIELD FORM UNTUK WIZARD
     * ======================================================================== */
    var INPUT_CLS = 'w-full h-11 rounded-xl border border-gray-200 bg-white px-4 text-sm text-gray-900 placeholder:text-gray-400 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20 disabled:bg-gray-100 disabled:text-gray-500 transition';

    var FIELD_DEFS = {
        bio: [
            { n: 'nama', l: 'Nama Lengkap', req: true, full: true, ph: 'Masukkan nama lengkap sesuai KTP' },
            { n: 'nik', l: 'NIK', req: true, requiredMessage: NIK_MSG, inputmode: 'numeric', maxLength: 16, re: NIK_RE, msg: NIK_MSG, ph: '16 digit angka' },
            { n: 'jk', l: 'Jenis Kelamin', t: 'radio', opt: ['Laki-Laki', 'Perempuan'], req: true },
            { n: 'tempatLahir', l: 'Tempat Lahir', req: true, ph: 'Masukkan kota/kabupaten tempat lahir' },
            { n: 'lahir', l: 'Tanggal Lahir', t: 'date', req: true },
            { n: 'hp', l: 'Nomor HP', t: 'tel', req: true, ph: '08xxxxxxxxxx', re: PHONE_RE, msg: PHONE_MSG },
            { n: 'alamat', l: 'Alamat Lengkap', t: 'textarea', req: true, full: true, ph: 'Masukkan alamat sesuai KTP' },
            { n: 'kota', l: 'Domisili (Kota / Kabupaten)', req: true, ph: 'Contoh: Surabaya' },
            { n: 'daruratNama', l: 'Nama Kontak Darurat', req: true, ph: 'Nama keluarga / wali' },
            { n: 'darurat', l: 'Nomor Kontak Darurat', t: 'tel', req: true, ph: '08xxxxxxxxxx', re: PHONE_RE, msg: PHONE_MSG }
        ],
        edu: [
            { n: 'jenjang', l: 'Jenjang Pendidikan', t: 'select', opt: ['SMA/SMK', 'D3', 'D4', 'S1', 'S2'], req: true },
            { n: 'inst', l: 'Nama Institusi / Sekolah / Kampus', req: true, ph: 'Contoh: Universitas Airlangga' },
            { n: 'prodi', l: 'Jurusan / Program Studi', req: true, ph: 'Contoh: Sistem Informasi' },
            { n: 'kota', l: 'Kota Institusi', req: true, ph: 'Contoh: Surabaya' },
            { n: 'ipk', l: 'IPK / Nilai Rata-rata (Skala 4)', t: 'number', req: true, step: '0.01', min: 0, max: 4, ph: '0.00' },
            { n: 'mulai', l: 'Tahun Mulai', t: 'select', opt: YEARS, req: true },
            { n: 'lulus', l: 'Tahun Lulus', t: 'select', opt: YEARS, req: true, skipIf: 'now' },
            { n: 'now', l: 'Hingga saat ini (masih menempuh pendidikan)', t: 'checkbox', full: true },
            { n: 'nim', l: 'NIM', req: true, track: 'magang', onlyIf: 'now', ph: 'Masukkan nomor induk mahasiswa' },
            { n: 'semester', l: 'Semester Saat Ini', t: 'number', req: true, track: 'magang', onlyIf: 'now', min: 1, max: 14, step: 1, integer: true, inputmode: 'numeric', ph: '1–14' }
        ],
        org: [
            { n: 'nama', l: 'Nama Organisasi', req: true, ph: 'Contoh: Himpunan Mahasiswa' },
            { n: 'jabatan', l: 'Jabatan / Peran', req: true, ph: 'Contoh: Ketua Divisi' },
            { n: 'periode', l: 'Periode', req: true, ph: 'Contoh: 2023 - 2024', full: true }
        ],
        work: [
            { n: 'usaha', l: 'Nama Perusahaan', req: true, ph: 'Contoh: PT Maju Sejahtera' },
            { n: 'posisi', l: 'Posisi / Jabatan', req: true, ph: 'Contoh: Staf Administrasi' },
            { n: 'mulai', l: 'Bulan Mulai', t: 'month', req: true },
            { n: 'selesai', l: 'Bulan Selesai', t: 'month', req: true, skipIf: 'now' },
            { n: 'now', l: 'Masih bekerja di sini', t: 'checkbox', full: true },
            { n: 'desk', l: 'Deskripsi Pekerjaan', t: 'textarea', full: true, ph: 'Jelaskan secara singkat tanggung jawab utama Anda' }
        ],
        social: [
            { n: 'ig', l: 'Instagram', ph: 'https://instagram.com/username', re: URL_RE, msg: 'Masukkan tautan URL yang valid.' },
            { n: 'x', l: 'X (Twitter)', ph: 'https://x.com/username', re: URL_RE, msg: 'Masukkan tautan URL yang valid.' },
            { n: 'tiktok', l: 'TikTok', ph: 'https://tiktok.com/@username', re: URL_RE, msg: 'Masukkan tautan URL yang valid.' },
            { n: 'linkedin', l: 'LinkedIn', ph: 'https://linkedin.com/in/username', re: URL_RE, msg: 'Masukkan tautan URL yang valid.' },
            { n: 'facebook', l: 'Facebook', ph: 'https://facebook.com/username', re: URL_RE, msg: 'Masukkan tautan URL yang valid.', full: true }
        ]
    };

    function renderField(f, val, disabled, hidden) {
        val = val == null ? '' : val;
        var colCls = f.full ? 'sm:col-span-2' : '';
        var reqMark = f.req ? ' <span class="text-rose-500">*</span>' : '';
        var fieldId = 'ewfField_' + f.n;
        var errorId = fieldId + '_error';
        var hiddenCls = hidden ? ' hidden' : '';
        var onlyIfAttr = f.onlyIf ? ' data-only-if="' + f.onlyIf + '"' : '';

        if (f.t === 'radio') {
            return (
                '<div class="ewf-field ' + colCls + hiddenCls + '" role="group" aria-labelledby="' + fieldId + '_label" data-field="' + f.n + '"' + onlyIfAttr + '>' +
                '  <span id="' + fieldId + '_label" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">' + esc(f.l) + reqMark + '</span>' +
                '  <div class="flex flex-wrap gap-4 py-1.5">' +
                f.opt.map(function (opt, index) {
                    return '<label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">' +
                        '<input id="' + fieldId + '_' + index + '" type="radio" name="' + f.n + '" value="' + esc(opt) + '" aria-describedby="' + errorId + '" class="w-4 h-4 accent-orange-500" ' + (val === opt ? 'checked' : '') + '>' +
                        '<span>' + esc(opt) + '</span></label>';
                }).join('') +
                '  </div>' +
                '  <p id="' + errorId + '" class="ewf-err hidden text-xs text-rose-600 font-medium mt-1"></p>' +
                '</div>'
            );
        }

        if (f.t === 'checkbox') {
            return (
                '<div class="ewf-field ' + colCls + hiddenCls + '" data-field="' + f.n + '"' + onlyIfAttr + '>' +
                '  <label for="' + fieldId + '" class="inline-flex items-center gap-2.5 text-sm font-semibold text-gray-700 cursor-pointer py-1">' +
                '    <input id="' + fieldId + '" type="checkbox" name="' + f.n + '" class="w-4 h-4 rounded accent-orange-500" ' + (val ? 'checked' : '') + '>' +
                '    <span>' + esc(f.l) + '</span>' +
                '  </label>' +
                '</div>'
            );
        }

        var control = '';
        var disAttr = disabled ? ' disabled' : '';
        if (f.t === 'select') {
            control = '<select id="' + fieldId + '" name="' + f.n + '" aria-describedby="' + errorId + '" class="' + INPUT_CLS + '"' + disAttr + '>' +
                '<option value="">Pilih...</option>' +
                f.opt.map(function (o) {
                    return '<option value="' + esc(o) + '"' + (String(val) === o ? ' selected' : '') + '>' + esc(o) + '</option>';
                }).join('') +
                '</select>';
        } else if (f.t === 'textarea') {
            control = '<textarea id="' + fieldId + '" name="' + f.n + '" rows="3" aria-describedby="' + errorId + '" placeholder="' + esc(f.ph || '') + '" class="w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20 transition">' + esc(val) + '</textarea>';
        } else {
            control = '<input id="' + fieldId + '" name="' + f.n + '" type="' + (f.t || 'text') + '" value="' + esc(val) + '" placeholder="' + esc(f.ph || '') + '" aria-describedby="' + errorId + '"' +
                (f.inputmode ? ' inputmode="' + f.inputmode + '"' : '') +
                (f.maxLength ? ' maxlength="' + f.maxLength + '"' : '') +
                (f.step ? ' step="' + f.step + '"' : '') +
                (f.min != null ? ' min="' + f.min + '"' : '') +
                (f.max != null ? ' max="' + f.max + '"' : '') +
                disAttr + ' class="' + INPUT_CLS + '">';
        }

        return (
            '<div class="ewf-field ' + colCls + hiddenCls + '" data-field="' + f.n + '"' + onlyIfAttr + '>' +
            '  <label for="' + fieldId + '" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">' + esc(f.l) + reqMark + '</label>' +
            control +
            '  <p id="' + errorId + '" class="ewf-err hidden text-xs text-rose-600 font-medium mt-1"></p>' +
            '</div>'
        );
    }

    function setErr(container, fieldName, message) {
        var wrap = container.querySelector('[data-field="' + fieldName + '"]');
        if (wrap) {
            getUI().setFieldError(wrap, message);
        }
    }

    function readAndValidate(container, fields) {
        var data = {};
        var valid = true;
        var firstBad = null;

        fields.forEach(function (f) {
            if (f.track && f.track !== (getMock().profile.get() || {}).track) {
                return;
            }
            if (f.t === 'radio') {
                var checked = container.querySelector('input[name="' + f.n + '"]:checked');
                data[f.n] = checked ? checked.value : '';
            } else if (f.t === 'checkbox') {
                var cb = container.querySelector('input[name="' + f.n + '"]');
                data[f.n] = !!(cb && cb.checked);
            } else {
                var el = container.querySelector('[name="' + f.n + '"]');
                data[f.n] = el ? el.value.trim() : '';
            }
        });

        fields.forEach(function (f) {
            if ((f.track && f.track !== (getMock().profile.get() || {}).track) || f.t === 'checkbox') return;
            var v = data[f.n];
            var msg = '';

            if ((f.onlyIf && !data[f.onlyIf]) || (f.skipIf && data[f.skipIf])) {
                data[f.n] = '';
            } else if (f.req && !v) {
                msg = f.requiredMessage || 'Wajib diisi.';
            } else if (v && f.re && !f.re.test(v)) {
                msg = f.msg || 'Format tidak valid.';
            } else if (v && f.t === 'number') {
                var num = parseFloat(v);
                if (isNaN(num) || num < f.min || num > f.max || (f.integer && !Number.isInteger(num))) {
                    msg = 'Nilai harus antara ' + f.min + ' dan ' + f.max + '.';
                }
            }

            setErr(container, f.n, msg);
            if (msg) {
                valid = false;
                if (!firstBad) {
                    firstBad = container.querySelector('[name="' + f.n + '"]');
                }
            }
        });

        if (firstBad) {
            firstBad.focus();
        }
        return valid ? data : null;
    }

    function validateEducationPeriod(data, formEl) {
        if (!data.now && parseInt(data.lulus, 10) < parseInt(data.mulai, 10)) {
            setErr(formEl, 'lulus', 'Tahun lulus tidak boleh lebih awal dari tahun mulai.');
            return false;
        }
        return true;
    }

    function validateWorkPeriod(data, formEl) {
        if (!data.now && data.selesai < data.mulai) {
            setErr(formEl, 'selesai', 'Bulan selesai tidak boleh lebih awal dari bulan mulai.');
            return false;
        }
        return true;
    }

    function validateAvatarFile(file) {
        if (!file || !/^image\/(jpeg|png)$/.test(file.type) || file.size > 2097152) {
            return 'Foto profil harus berformat JPG/PNG dan maksimal 2MB.';
        }
        return '';
    }

    function validateDocumentFile(file, documentDefinition) {
        if (!file || !documentDefinition) {
            return 'Pilih file yang valid.';
        }

        var extension = (file.name.split('.').pop() || '').toLowerCase();
        if (documentDefinition.ext.split(',').indexOf(extension) === -1) {
            return 'Format file harus ' + documentDefinition.ext.toUpperCase().replace(/,/g, '/') + '.';
        }
        if (file.size > 2097152) {
            return 'Ukuran file maksimal 2MB.';
        }
        return '';
    }

    function skillListError(skills) {
        if (!skills.length) {
            return 'Tambahkan minimal 1 keahlian.';
        }
        if (skills.length > 10) {
            return 'Maksimal 10 keahlian.';
        }
        return '';
    }

    global.EwfCareerWizard = {
        fieldDefinitions: FIELD_DEFS,
        documentsByTrack: DOCS_BY_TRACK,
        inputClass: INPUT_CLS,
        renderField: renderField,
        readAndValidate: readAndValidate,
        validateEducationPeriod: validateEducationPeriod,
        validateWorkPeriod: validateWorkPeriod,
        validateAvatarFile: validateAvatarFile,
        validateDocumentFile: validateDocumentFile,
        skillListError: skillListError
    };

    /* ========================================================================
     * HALAMAN 2: PENGANTAR & WIZARD PROFIL RESUME (/profil/lengkapi)
     * ======================================================================== */
    function initWizardPage() {
        var box = doc.getElementById('ewfWizardPage');
        if (!box) return;

        var bridge = getBridge();
        var mock = getMock();
        var ui = getUI();
        var urls = getUrls();

        if (!bridge || !bridge.isLoggedIn()) {
            renderAuthGate(box);
            return;
        }

        var user = bridge.user();
        var profile = mock.profile.get() || {};
        if (!profile.track || !KEYS_BY_TRACK[profile.track]) {
            global.location.href = urls.jalur || '/pilih-jalur';
            return;
        }

        var allKeys = KEYS_BY_TRACK[profile.track];
        var params = new URLSearchParams(global.location.search);
        var editOnly = params.get('edit');
        var profileMenuByStep = {
            bio: 'biodata',
            edu: 'pendidikan',
            skill: 'keahlian',
            work: 'pengalaman',
            social: 'sosial',
            docs: 'dokumen'
        };
        if (editOnly && profileMenuByStep[editOnly]) {
            global.location.replace((urls.profil || '/profil') + '?menu=' + profileMenuByStep[editOnly] + '&mode=edit');
            return;
        }
        var keys = editOnly && editOnly !== 'review' && allKeys.indexOf(editOnly) > -1 ? [editOnly] : allKeys;

        var state = {
            stepIndex: editOnly ? 0 : Math.min(profile.step || 0, keys.length - 1),
            itemForm: null
        };

        var VALIDATORS = {
            bio: function (p) {
                var b = p.bio || {};
                return !!(b.nama && NIK_RE.test(String(b.nik || '')) && b.jk && b.tempatLahir && b.lahir && b.hp && b.alamat && b.kota && b.daruratNama && b.darurat);
            },
            edu: function (p) {
                var education = p.edu || [];
                return education.length > 0 && (p.track !== 'magang' || education.every(function (item) {
                    return !item.now || (!!item.nim && Number(item.semester) >= 1 && Number(item.semester) <= 14);
                }));
            },
            skill: function (p) { return (p.skills || []).length > 0; },
            work: function (p) { return !!p.noWork || (p.work || []).length > 0; },
            social: function () { return true; },
            docs: function (p) {
                return DOCS_BY_TRACK[p.track].every(function (d) {
                    return p.docs && p.docs[d.k];
                });
            },
            review: function () { return true; }
        };

        var LIST_CONFIG = {
            edu: {
                max: 3,
                fields: FIELD_DEFS.edu,
                title: 'Pendidikan',
                addLabel: 'Tambah Pendidikan',
                emptyTitle: 'Belum ada riwayat pendidikan',
                emptyDesc: 'Tambahkan minimal 1 riwayat pendidikan terakhir Anda.',
                head: function (e) { return esc(e.inst); },
                meta: function (e) {
                    var detail = esc(e.jenjang + ' / ' + e.prodi + ' • ' + e.kota) + '<br>' +
                        esc(e.mulai + ' – ' + (e.now ? 'Saat ini' : e.lulus) + ' | IPK ' + e.ipk + ' / 4.00');
                    if (profile.track === 'magang' && e.now) {
                        detail += '<br>' + esc('NIM ' + (e.nim || '-') + ' • Semester ' + (e.semester || '-'));
                    }
                    return detail;
                },
                validateExtra: validateEducationPeriod
            },
            org: {
                max: 3,
                fields: FIELD_DEFS.org,
                title: 'Organisasi',
                addLabel: 'Tambah Organisasi',
                emptyTitle: '',
                emptyDesc: '',
                head: function (o) { return esc(o.nama); },
                meta: function (o) { return esc(o.jabatan + ' • ' + o.periode); }
            },
            work: {
                max: 3,
                fields: FIELD_DEFS.work,
                title: 'Pengalaman Kerja',
                addLabel: 'Tambah Pengalaman Kerja',
                emptyTitle: 'Belum ada pengalaman kerja',
                emptyDesc: 'Tambahkan pengalaman kerja Anda atau centang opsi belum berpengalaman.',
                head: function (w) { return esc(w.usaha); },
                meta: function (w) {
                    return esc(w.posisi) + '<br>' +
                        esc(formatMonth(w.mulai) + ' – ' + (w.now ? 'Saat ini' : formatMonth(w.selesai))) +
                        (w.desk ? '<br><span class="text-gray-500">' + esc(w.desk) + '</span>' : '');
                },
                validateExtra: validateWorkPeriod
            }
        };

        function saveDraft(extra) {
            profile = mock.profile.saveDraft(Object.assign({}, extra || {}, {
                track: profile.track
            })) || profile;
        }

        function renderListEditor(key) {
            var cfg = LIST_CONFIG[key];
            var items = profile[key] || [];

            if (state.itemForm && state.itemForm.key === key) {
                var editItem = state.itemForm.index >= 0 ? items[state.itemForm.index] : {};
                return (
                    '<div class="ewf-item-form rounded-2xl border border-orange-200 bg-orange-50/40 p-5 sm:p-6 space-y-4">' +
                    '  <h4 class="text-base font-extrabold text-gray-900">' + (state.itemForm.index >= 0 ? 'Ubah ' : 'Tambah ') + cfg.title + '</h4>' +
                    '  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' +
                    cfg.fields.map(function (f) {
                        if (f.track && f.track !== profile.track) {
                            return '';
                        }
                        return renderField(f, editItem[f.n], f.skipIf && editItem[f.skipIf], f.onlyIf && !editItem[f.onlyIf]);
                    }).join('') +
                    '  </div>' +
                    '  <div class="flex flex-wrap gap-3 pt-2">' +
                    '    <button type="button" data-save-item="' + key + '" class="' + ui.buttonClass('primary') + '">Simpan</button>' +
                    '    <button type="button" data-cancel-item class="' + ui.buttonClass('ghost') + '">Batal</button>' +
                    '  </div>' +
                    '</div>'
                );
            }

            var listHtml = '';
            if (items.length) {
                listHtml = items.map(function (item, idx) {
                    return (
                        '<div class="flex items-start justify-between gap-4 p-4 rounded-2xl border border-gray-200 bg-white mb-3">' +
                        '  <div class="min-w-0">' +
                        '    <p class="font-bold text-gray-900 text-sm sm:text-base">' + cfg.head(item) + '</p>' +
                        '    <p class="text-xs sm:text-sm text-gray-600 mt-0.5 leading-relaxed">' + cfg.meta(item) + '</p>' +
                        '  </div>' +
                        '  <div class="flex items-center gap-1 shrink-0">' +
                        '    <button type="button" data-edit-item="' + key + ':' + idx + '" aria-label="Ubah" class="w-8 h-8 rounded-lg text-gray-500 hover:text-orange-600 hover:bg-orange-50 flex items-center justify-center transition cursor-pointer">' +
                        '      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>' +
                        '    </button>' +
                        '    <button type="button" data-del-item="' + key + ':' + idx + '" aria-label="Hapus" class="w-8 h-8 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer">' +
                        '      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>' +
                        '    </button>' +
                        '  </div>' +
                        '</div>'
                    );
                }).join('');
            } else if (cfg.emptyTitle) {
                listHtml =
                    '<div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50/70 p-6 text-center mb-4">' +
                    '  <p class="font-bold text-gray-800 text-sm">' + cfg.emptyTitle + '</p>' +
                    '  <p class="text-xs text-gray-500 mt-1">' + cfg.emptyDesc + '</p>' +
                    '</div>';
            }

            var addBtn = items.length < cfg.max
                ? '<button type="button" data-add-item="' + key + '" class="' + ui.buttonClass('ghost') + '">+ ' + cfg.addLabel + '</button>'
                : '<p class="text-xs text-gray-500 font-medium">Batas maksimal ' + cfg.max + ' data tercapai.</p>';

            return listHtml + addBtn;
        }

        function renderReviewSection(title, opt, key, bodyHtml) {
            return (
                '<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden mb-5">' +
                '  <div class="px-6 py-4 bg-gray-50/80 border-b border-gray-100 flex items-center justify-between gap-4">' +
                '    <h3 class="text-base font-extrabold text-gray-900">' + esc(title) + (opt ? ' <span class="text-xs font-medium text-gray-500">' + esc(opt) + '</span>' : '') + '</h3>' +
                '    <button type="button" data-goto-step="' + key + '" class="text-xs sm:text-sm font-bold text-orange-600 hover:text-orange-700 hover:underline cursor-pointer">&#9998; Ubah Data</button>' +
                '  </div>' +
                '  <div class="p-6">' + bodyHtml + '</div>' +
                '</div>'
            );
        }

        function renderReviewHtml() {
            var b = profile.bio || {};
            var s = profile.social || {};
            var avatarHtml = profile.avatar
                ? '<img src="' + esc(profile.avatar) + '" alt="Foto Profil" class="w-full h-full object-cover">'
                : '<svg class="w-12 h-12 text-gray-300" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/></svg>';

            var bioRows = [
                ['Email', user.email],
                ['Nama Lengkap', b.nama],
                ['NIK', maskNik(b.nik)],
                ['Jenis Kelamin', b.jk],
                ['Tempat Lahir', b.tempatLahir],
                ['Tanggal Lahir', formatDate(b.lahir)],
                ['Nomor HP', b.hp],
                ['Alamat Lengkap', b.alamat],
                ['Domisili', b.kota],
                ['Kontak Darurat', b.daruratNama ? b.daruratNama + ' (' + b.darurat + ')' : '-']
            ].map(function (r) {
                return '<div class="grid grid-cols-1 sm:grid-cols-3 gap-1 py-1.5 border-b border-gray-50 text-sm">' +
                    '<dt class="text-gray-500 font-medium">' + r[0] + '</dt>' +
                    '<dd class="sm:col-span-2 text-gray-900 font-semibold">' + esc(r[1] || '-') + '</dd></div>';
            }).join('');

            var html = '';
            html += renderReviewSection('Biodata', '', 'bio',
                '<div class="flex flex-col sm:flex-row gap-6 items-start">' +
                '  <div class="w-24 h-24 rounded-2xl bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden shrink-0">' + avatarHtml + '</div>' +
                '  <dl class="w-full">' + bioRows + '</dl>' +
                '</div>'
            );

            html += renderReviewSection('Pendidikan', '(maks. 3)', 'edu',
                (profile.edu || []).map(function (e) {
                    return '<div class="py-2 border-b border-gray-50 last:border-0"><p class="font-bold text-gray-900 text-sm">' + esc(e.inst) + '</p><p class="text-xs text-gray-600">' + LIST_CONFIG.edu.meta(e) + '</p></div>';
                }).join('') || '<p class="text-xs text-gray-500">Belum ada data pendidikan.</p>'
            );

            html += renderReviewSection('Keahlian & Organisasi', '', 'skill',
                '<div class="flex flex-wrap gap-2 mb-4">' +
                (profile.skills || []).map(function (sk) {
                    return '<span class="px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-700 text-xs font-bold">' + esc(sk) + '</span>';
                }).join('') +
                '</div>' +
                ((profile.org || []).length
                    ? (profile.org || []).map(function (o) {
                        return '<div class="py-2 border-t border-gray-100"><p class="font-bold text-gray-900 text-sm">' + esc(o.nama) + '</p><p class="text-xs text-gray-600">' + LIST_CONFIG.org.meta(o) + '</p></div>';
                    }).join('')
                    : '<p class="text-xs text-gray-500">Organisasi: tidak ada data.</p>')
            );

            if (profile.track === 'kerja') {
                html += renderReviewSection('Riwayat Kerja', '', 'work',
                    profile.noWork
                        ? '<p class="text-sm text-gray-600 font-medium">Belum ada pengalaman kerja.</p>'
                        : ((profile.work || []).map(function (w) {
                            return '<div class="py-2 border-b border-gray-50 last:border-0"><p class="font-bold text-gray-900 text-sm">' + esc(w.usaha) + '</p><p class="text-xs text-gray-600">' + LIST_CONFIG.work.meta(w) + '</p></div>';
                        }).join('') || '<p class="text-xs text-gray-500">Belum ada data pekerjaan.</p>')
                );
            }

            var socialRows = [
                ['Instagram', s.ig],
                ['X (Twitter)', s.x],
                ['TikTok', s.tiktok],
                ['LinkedIn', s.linkedin],
                ['Facebook', s.facebook]
            ].map(function (r) {
                return '<div class="grid grid-cols-1 sm:grid-cols-3 gap-1 py-1.5 border-b border-gray-50 text-sm">' +
                    '<dt class="text-gray-500 font-medium">' + r[0] + '</dt>' +
                    '<dd class="sm:col-span-2 text-gray-900 font-semibold break-all">' + esc(r[1] || '-') + '</dd></div>';
            }).join('');
            html += renderReviewSection('Media Sosial', '(Opsional)', 'social', '<dl>' + socialRows + '</dl>');

            var docRows = DOCS_BY_TRACK[profile.track].map(function (d) {
                var f = (profile.docs || {})[d.k];
                return '<div class="grid grid-cols-1 sm:grid-cols-3 gap-1 py-1.5 border-b border-gray-50 text-sm">' +
                    '<dt class="text-gray-500 font-medium">' + esc(d.l) + '</dt>' +
                    '<dd class="sm:col-span-2 font-semibold ' + (f ? 'text-emerald-700' : 'text-rose-600') + '">' +
                    (f ? esc(f.name) + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)' : 'Belum diunggah') +
                    '</dd></div>';
            }).join('');
            html += renderReviewSection('Dokumen', '', 'docs', '<dl>' + docRows + '</dl>');

            return html;
        }

        var STEPS = {
            bio: {
                html: function () {
                    var b = profile.bio || {};
                    var avatarPreview = profile.avatar
                        ? '<img src="' + esc(profile.avatar) + '" alt="Foto profil" class="w-full h-full object-cover">'
                        : '<svg class="w-16 h-16 text-gray-300" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z"/></svg>';

                    return (
                        '<div class="grid grid-cols-1 md:grid-cols-12 gap-8">' +
                        '  <div class="md:col-span-4 flex flex-col items-center text-center space-y-3">' +
                        '    <div id="ewfAvatarPreview" class="w-36 h-36 rounded-3xl bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden shadow-xs">' + avatarPreview + '</div>' +
                        '    <div class="flex flex-wrap justify-center gap-2">' +
                        '      <label for="ewfAvatarInput" class="' + ui.buttonClass('ghost') + ' !px-4 !py-2 !text-xs">Pilih Foto</label>' +
                        (profile.avatar ? '<button type="button" id="ewfAvatarRemove" class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">Hapus</button>' : '') +
                        '    </div>' +
                        '    <input id="ewfAvatarInput" type="file" accept="image/jpeg,image/png" class="hidden">' +
                        '    <p id="ewfAvatarErr" class="hidden text-xs text-rose-600 font-medium"></p>' +
                        '    <p class="text-[11px] text-gray-500 leading-relaxed max-w-[200px]">Opsional. Format JPG/PNG, maksimal 2MB. Gunakan foto wajah yang jelas.</p>' +
                        '  </div>' +
                        '  <div class="md:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">' +
                        '    <div class="sm:col-span-2">' +
                        '      <label for="ewfAccountEmail" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Email Akun</label>' +
                        '      <input id="ewfAccountEmail" type="email" value="' + esc(user.email) + '" readonly class="' + INPUT_CLS + ' bg-gray-100 text-gray-500 cursor-not-allowed">' +
                        '    </div>' +
                        FIELD_DEFS.bio.map(function (f) { return renderField(f, b[f.n]); }).join('') +
                        '  </div>' +
                        '</div>'
                    );
                },
                save: function (body) {
                    var data = readAndValidate(body, FIELD_DEFS.bio);
                    if (!data) return false;
                    saveDraft({ bio: data });
                    ui.initNavbar();
                    return true;
                }
            },
            edu: {
                html: function () { return renderListEditor('edu'); },
                save: function () {
                    if (state.itemForm) {
                        ui.toast('Simpan atau batalkan formulir pendidikan yang sedang terbuka terlebih dahulu.');
                        return false;
                    }
                    if (!(profile.edu || []).length) {
                        ui.toast('Tambahkan minimal 1 riwayat pendidikan.');
                        return false;
                    }
                    return true;
                }
            },
            skill: {
                html: function () {
                    var skills = profile.skills || [];
                    return (
                        '<div class="space-y-6">' +
                        '  <div class="ewf-field" data-field="sk">' +
                        '    <label for="ewfSkillInput" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Keahlian <span class="text-rose-500">*</span> <span class="font-normal normal-case text-gray-500">(Min. 1, maks. 10)</span></label>' +
                        '    <div class="flex gap-2">' +
                        '      <input id="ewfSkillInput" type="text" aria-describedby="ewfSkillError" placeholder="Ketik satu keahlian lalu tekan Enter" class="' + INPUT_CLS + '">' +
                        '      <button type="button" id="ewfSkillAddBtn" class="' + ui.buttonClass('dark') + ' shrink-0">Tambah</button>' +
                        '    </div>' +
                        '    <div class="flex flex-wrap gap-2 mt-3" id="ewfSkillChips">' +
                        skills.map(function (s, idx) {
                            return '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-orange-50 border border-orange-200 text-orange-700 text-xs font-bold">' +
                                esc(s) +
                                '<button type="button" data-del-skill="' + idx + '" aria-label="Hapus keahlian" class="hover:text-rose-600 font-extrabold cursor-pointer">&times;</button>' +
                                '</span>';
                        }).join('') +
                        '    </div>' +
                        '    <p id="ewfSkillError" class="ewf-err hidden text-xs text-rose-600 font-medium mt-1.5"></p>' +
                        '  </div>' +
                        '  <div class="pt-4 border-t border-gray-100">' +
                        '    <h4 class="text-sm font-extrabold text-gray-900 mb-1">Organisasi <span class="text-xs font-medium text-gray-500">(Opsional, maks. 3)</span></h4>' +
                        '    <p class="text-xs text-gray-500 mb-4">Cantumkan pengalaman organisasi yang pernah Anda ikuti.</p>' +
                        renderListEditor('org') +
                        '  </div>' +
                        '</div>'
                    );
                },
                save: function (body) {
                    if (state.itemForm) {
                        ui.toast('Simpan atau batalkan formulir organisasi yang sedang terbuka terlebih dahulu.');
                        return false;
                    }
                    var skInput = doc.getElementById('ewfSkillInput');
                    if (skInput && skInput.value.trim()) {
                        addSkillTag(skInput.value);
                    }
                    var missing = !(profile.skills || []).length;
                    setErr(body, 'sk', missing ? skillListError(profile.skills || []) : '');
                    return !missing;
                }
            },
            work: {
                html: function () {
                    return (
                        '<div class="space-y-4">' +
                        '  <label class="inline-flex items-center gap-2.5 p-3.5 rounded-2xl border border-gray-200 bg-gray-50/70 text-sm font-semibold text-gray-800 cursor-pointer">' +
                        '    <input type="checkbox" id="ewfNoWork" class="w-4 h-4 accent-orange-500" ' + (profile.noWork ? 'checked' : '') + '>' +
                        '    <span>Belum ada pengalaman kerja</span>' +
                        '  </label>' +
                        (profile.noWork ? '<p class="text-xs text-gray-500">Anda dapat langsung melanjutkan ke langkah berikutnya.</p>' : renderListEditor('work')) +
                        '</div>'
                    );
                },
                save: function () {
                    if (profile.noWork) return true;
                    if (state.itemForm) {
                        ui.toast('Simpan atau batalkan formulir riwayat kerja yang sedang terbuka terlebih dahulu.');
                        return false;
                    }
                    if (!(profile.work || []).length) {
                        ui.toast('Tambahkan minimal 1 riwayat kerja atau centang "Belum ada pengalaman kerja".');
                        return false;
                    }
                    return true;
                }
            },
            social: {
                html: function () {
                    var s = profile.social || {};
                    return '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' +
                        FIELD_DEFS.social.map(function (f) { return renderField(f, s[f.n]); }).join('') +
                        '</div>';
                },
                save: function (body) {
                    var data = readAndValidate(body, FIELD_DEFS.social);
                    if (!data) return false;
                    saveDraft({ social: data });
                    return true;
                }
            },
            docs: {
                html: function () {
                    var list = DOCS_BY_TRACK[profile.track];
                    return '<div class="space-y-3">' + list.map(function (d) {
                        var f = (profile.docs || {})[d.k];
                        var accept = d.ext.split(',').map(function (x) { return '.' + x; }).join(',');
                        var formatLabel = d.ext.toUpperCase().replace(/,/g, '/');
                        return (
                            '<div class="ewf-doc-row rounded-2xl border border-gray-200 bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" data-doc-row="' + d.k + '">' +
                            '  <div class="min-w-0">' +
                            '    <p class="text-sm font-bold text-gray-900">' + esc(d.l) + ' <span class="text-rose-500">*</span></p>' +
                            '    <p class="text-xs mt-0.5 ' + (f ? 'text-emerald-600 font-semibold' : 'text-gray-500') + '">' +
                            (f ? esc(f.name) + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB) &bull; Terunggah' : 'Format: ' + formatLabel + ' | Maks. 2MB') +
                            '    </p>' +
                            (d.k === 'ktp' ? '    <p class="mt-2 text-xs leading-relaxed text-amber-800">Pastikan NIK, nama, tempat/tanggal lahir, dan alamat pada KTP sama dengan data yang kamu isi di Biodata.</p>' : '') +
                            '    <p class="ewf-doc-err hidden text-xs text-rose-600 font-medium mt-1"></p>' +
                            '  </div>' +
                            '  <div class="flex items-center gap-2 shrink-0">' +
                            '    <label for="ewfDoc_' + d.k + '" class="' + ui.buttonClass('ghost') + ' !px-4 !py-2 !text-xs">' + (f ? 'Ganti' : 'Pilih File') + '</label>' +
                            '    <input id="ewfDoc_' + d.k + '" type="file" data-doc-key="' + d.k + '" accept="' + accept + '" class="hidden">' +
                            (f ? '<button type="button" data-del-doc="' + d.k + '" class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">Hapus</button>' : '') +
                            '  </div>' +
                            '</div>'
                        );
                    }).join('') + '</div>';
                },
                save: function (body) {
                    var ok = true;
                    body.querySelectorAll('.ewf-doc-row').forEach(function (row) {
                        var k = row.getAttribute('data-doc-row');
                        var uploaded = !!(profile.docs && profile.docs[k]);
                        var errEl = row.querySelector('.ewf-doc-err');
                        row.classList.toggle('border-rose-400', !uploaded);
                        row.classList.toggle('bg-rose-50/30', !uploaded);
                        if (errEl) {
                            errEl.textContent = uploaded ? '' : 'Dokumen ini wajib diunggah.';
                            errEl.classList.toggle('hidden', uploaded);
                        }
                        if (!uploaded) ok = false;
                    });
                    if (!ok) {
                        ui.toast('Unggah seluruh dokumen wajib terlebih dahulu.');
                    }
                    return ok;
                }
            },
            review: {
                html: renderReviewHtml,
                save: function () { return true; }
            }
        };

        function addSkillTag(raw) {
            var val = (raw || '').trim();
            if (!val) return;
            var skills = (profile.skills || []).slice();
            if (skills.length >= 10) {
                ui.toast(skillListError(skills.concat(val)) || 'Maksimal 10 keahlian.');
                return;
            }
            if (skills.indexOf(val) === -1) {
                skills.push(val);
                saveDraft({ skills: skills });
            }
        }

        function renderIntro() {
            var trackName = TRACK_LABEL[profile.track];
            box.innerHTML =
                '<div class="bg-white rounded-3xl p-6 sm:p-10 border border-gray-100 shadow-xl max-w-3xl mx-auto">' +
                '  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">' +
                '    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-700 text-xs font-bold uppercase tracking-wider">Jalur ' + esc(trackName) + '</span>' +
                '    <a href="' + esc(urls.jalur || '/pilih-jalur') + '" class="text-xs font-bold text-orange-600 hover:underline">Ganti jalur &rarr;</a>' +
                '  </div>' +
                '  <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Lengkapi data-data ini untuk melanjutkan registrasi</h2>' +
                '  <p class="text-sm text-gray-600 mt-2">Pengisian cukup dilakukan sekali. Setelah lengkap, Anda dapat melamar lowongan hanya dengan satu klik.</p>' +
                '  <ol class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mt-7">' +
                allKeys.map(function (k, idx) {
                    return '<li class="flex items-center gap-3 p-3.5 rounded-2xl bg-gray-50 border border-gray-100">' +
                        '  <span class="w-7 h-7 rounded-full bg-orange-500 text-white text-xs font-extrabold flex items-center justify-center shrink-0">' + (idx + 1) + '</span>' +
                        '  <span class="text-sm font-bold text-gray-800">' + esc(STEP_TITLES[k]) + '</span>' +
                        '</li>';
                }).join('') +
                '  </ol>' +
                '  <div class="mt-8 pt-6 border-t border-gray-100 flex flex-wrap items-center justify-between gap-4">' +
                '    <a href="' + esc(urls.jalur || '/pilih-jalur') + '" class="' + ui.buttonClass('ghost') + '">Kembali ke Pilih Akun</a>' +
                '    <button type="button" id="ewfBtnStartWizard" class="' + ui.buttonClass('primary') + '">Mulai Pengisian &rarr;</button>' +
                '  </div>' +
                '</div>';

            doc.getElementById('ewfBtnStartWizard').addEventListener('click', function () {
                saveDraft({ started: true, step: 0 });
                renderWizard();
            });
        }

        function renderStepBodyOnly() {
            var stepBody = doc.getElementById('ewfWizardStepBody');
            if (!stepBody) return;
            var key = keys[state.stepIndex];
            stepBody.innerHTML = STEPS[key].html();
        }

        function renderWizard() {
            var key = keys[state.stepIndex];
            var isLast = state.stepIndex === keys.length - 1;
            var pct = Math.round(((state.stepIndex + 1) / keys.length) * 100);
            var nextTitle = !isLast ? STEP_TITLES[keys[state.stepIndex + 1]] : '';

            var cardHtml = key === 'review'
                ? '<div class="rounded-2xl bg-orange-50 border border-orange-200 p-4 sm:p-5 mb-6">' +
                  '  <p class="text-sm font-extrabold text-orange-800">Periksa kembali data Anda sebelum mengirim</p>' +
                  '  <p class="text-xs text-orange-700 mt-0.5">Pastikan seluruh data dan dokumen yang Anda cantumkan sudah benar.</p>' +
                  '</div>' +
                  '<div id="ewfWizardStepBody">' + STEPS.review.html() + '</div>'
                : '<div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-100 shadow-xl">' +
                  '  <div class="mb-6 pb-4 border-b border-gray-100">' +
                  '    <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900">' + esc(STEP_HEADERS[key][0]) + '</h2>' +
                  '    <p class="text-xs sm:text-sm text-gray-500 mt-1">' + esc(STEP_HEADERS[key][1]) + '</p>' +
                  '  </div>' +
                  '  <div id="ewfWizardStepBody">' + STEPS[key].html() + '</div>' +
                  '</div>';

            box.innerHTML =
                '<div class="max-w-4xl mx-auto">' +
                '  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-5 mb-6">' +
                '    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">' +
                '      <div class="flex items-center gap-2">' +
                '        <span class="px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-700 text-[11px] font-bold uppercase">' + esc(TRACK_LABEL[profile.track]) + '</span>' +
                '        <span class="text-sm font-extrabold text-gray-900" id="ewfWizardStepTitle">' + esc(STEP_TITLES[key]) + '</span>' +
                '      </div>' +
                '      <span class="text-xs font-bold text-gray-500">Langkah ' + (state.stepIndex + 1) + ' dari ' + keys.length + ' (' + pct + '%)</span>' +
                '    </div>' +
                '    <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">' +
                '      <div class="h-full bg-gradient-to-r from-orange-500 to-amber-400 rounded-full transition-all duration-300" style="width:' + pct + '%"></div>' +
                '    </div>' +
                '  </div>' +
                cardHtml +
                '  <div class="mt-6 flex flex-wrap items-center justify-between gap-3">' +
                '    <button type="button" id="ewfBtnBack" class="' + ui.buttonClass('ghost') + (state.stepIndex === 0 ? ' hidden' : '') + '">&larr; Kembali</button>' +
                '    <button type="button" id="ewfBtnNext" class="' + ui.buttonClass('primary') + ' ml-auto">' +
                (isLast ? (editOnly ? 'Simpan Perubahan' : 'Kirim Profil') : 'Lanjut ke ' + esc(nextTitle) + ' &rarr;') +
                '    </button>' +
                '  </div>' +
                '</div>';
        }

        function openConsentModal() {
            var m = ui.modal({
                lg: true,
                icon: '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                title: 'Pernyataan & Persetujuan Data Pribadi',
                body:
                    '<div class="space-y-3 text-xs sm:text-sm text-gray-700">' +
                    '  <label class="flex items-start gap-3 p-3 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">' +
                    '    <input type="checkbox" id="ewfConsent1" class="mt-0.5 w-4 h-4 accent-orange-500 shrink-0">' +
                    '    <span>Saya menyatakan bahwa seluruh data dan dokumen yang saya berikan adalah benar, serta saya bertanggung jawab penuh atas kebenarannya untuk keperluan proses rekrutmen. <span class="text-rose-500 font-bold">*</span></span>' +
                    '  </label>' +
                    '  <label class="flex items-start gap-3 p-3 rounded-xl border border-gray-100 cursor-pointer">' +
                    '    <input type="checkbox" id="ewfConsent2" class="mt-0.5 w-4 h-4 accent-orange-500 shrink-0">' +
                    '    <span>Saya menyetujui data yang diberikan kepada PT Equityworld Futures Praxis Surabaya dapat diproses untuk evaluasi lamaran.</span>' +
                    '  </label>' +
                    '  <label class="flex items-start gap-3 p-3 rounded-xl border border-gray-100 cursor-pointer">' +
                    '    <input type="checkbox" id="ewfConsent3" class="mt-0.5 w-4 h-4 accent-orange-500 shrink-0">' +
                    '    <span>Saya bersedia menerima informasi lowongan dan pembaruan proses seleksi melalui email atau kontak terdaftar.</span>' +
                    '  </label>' +
                    '</div>',
                actions: [
                    { label: 'Batal', variant: 'ghost' },
                    {
                        label: 'Konfirmasi',
                        id: 'ewfConsentOk',
                        disabled: true,
                        onClick: function () {
                            openCaptchaModal();
                            return false;
                        }
                    }
                ]
            });

            var c1 = m.querySelector('#ewfConsent1');
            var okBtn = m.querySelector('#ewfConsentOk');
            c1.addEventListener('change', function () {
                okBtn.disabled = !c1.checked;
            });
        }

        function openCaptchaModal() {
            var m = ui.modal({
                title: 'Verifikasi Keamanan',
                body: '<p class="text-center mb-4">Silakan centang kotak verifikasi di bawah ini untuk menyelesaikan pengisian profil.</p><div id="ewfWizardCaptchaSlot" class="flex justify-center"></div>',
                actions: [
                    { label: 'Batal', variant: 'ghost' },
                    {
                        label: 'Konfirmasi',
                        id: 'ewfCaptchaOk',
                        disabled: true,
                        onClick: function () {
                            mock.profile.complete({
                                track: profile.track,
                                started: true,
                                step: 0
                            });
                            mock.flash.set('Profil berhasil dilengkapi');
                            global.location.href = urls.karir || '/peluang-karir';
                            return false;
                        }
                    }
                ]
            });

            var slot = m.querySelector('#ewfWizardCaptchaSlot');
            var okBtn = m.querySelector('#ewfCaptchaOk');
            ui.renderCaptcha(slot, {
                onVerify: function () {
                    okBtn.disabled = false;
                }
            });
        }

        function handleSubmitProfile() {
            var missing = allKeys.filter(function (k) {
                return !VALIDATORS[k](profile);
            });
            if (missing.length) {
                ui.toast('Lengkapi terlebih dahulu bagian: ' + STEP_TITLES[missing[0]]);
                state.stepIndex = keys.indexOf(missing[0]);
                if (state.stepIndex < 0) state.stepIndex = 0;
                saveDraft({ step: state.stepIndex });
                renderWizard();
                return;
            }
            openConsentModal();
        }

        box.addEventListener('click', function (e) {
            var target = e.target;

            if (target.closest('#ewfBtnNext')) {
                var key = keys[state.stepIndex];
                if (key === 'review') {
                    handleSubmitProfile();
                    return;
                }
                var body = doc.getElementById('ewfWizardStepBody');
                if (!STEPS[key].save(body)) return;

                if (editOnly) {
                    ui.toast('Perubahan disimpan.');
                    global.location.href = urls.profil || '/profil';
                    return;
                }

                state.stepIndex++;
                state.itemForm = null;
                saveDraft({ step: state.stepIndex });
                renderWizard();
                global.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            if (target.closest('#ewfBtnBack')) {
                state.stepIndex = Math.max(0, state.stepIndex - 1);
                state.itemForm = null;
                saveDraft({ step: state.stepIndex });
                renderWizard();
                global.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            var gotoBtn = target.closest('[data-goto-step]');
            if (gotoBtn) {
                var targetKey = gotoBtn.getAttribute('data-goto-step');
                var idx = keys.indexOf(targetKey);
                if (idx >= 0) {
                    state.stepIndex = idx;
                    state.itemForm = null;
                    saveDraft({ step: idx });
                    renderWizard();
                    global.scrollTo({ top: 0, behavior: 'smooth' });
                }
                return;
            }

            var addItemBtn = target.closest('[data-add-item]');
            if (addItemBtn) {
                state.itemForm = { key: addItemBtn.getAttribute('data-add-item'), index: -1 };
                renderStepBodyOnly();
                return;
            }

            var editItemBtn = target.closest('[data-edit-item]');
            if (editItemBtn) {
                var parts = editItemBtn.getAttribute('data-edit-item').split(':');
                state.itemForm = { key: parts[0], index: parseInt(parts[1], 10) };
                renderStepBodyOnly();
                return;
            }

            var delItemBtn = target.closest('[data-del-item]');
            if (delItemBtn) {
                var dParts = delItemBtn.getAttribute('data-del-item').split(':');
                var listKey = dParts[0];
                var delIdx = parseInt(dParts[1], 10);
                var arr = (profile[listKey] || []).slice();
                arr.splice(delIdx, 1);
                var patch = {};
                patch[listKey] = arr;
                saveDraft(patch);
                renderStepBodyOnly();
                return;
            }

            var saveItemBtn = target.closest('[data-save-item]');
            if (saveItemBtn) {
                var itemKey = saveItemBtn.getAttribute('data-save-item');
                var cfg = LIST_CONFIG[itemKey];
                var formEl = box.querySelector('.ewf-item-form');
                var parsed = readAndValidate(formEl, cfg.fields);
                if (!parsed) return;
                if (cfg.validateExtra && cfg.validateExtra(parsed, formEl) === false) return;

                var list = (profile[itemKey] || []).slice();
                if (state.itemForm.index >= 0) {
                    list[state.itemForm.index] = parsed;
                } else {
                    list.push(parsed);
                }
                var upd = {};
                upd[itemKey] = list;
                state.itemForm = null;
                saveDraft(upd);
                renderStepBodyOnly();
                return;
            }

            if (target.closest('[data-cancel-item]')) {
                state.itemForm = null;
                renderStepBodyOnly();
                return;
            }

            if (target.closest('#ewfSkillAddBtn')) {
                var skIn = doc.getElementById('ewfSkillInput');
                if (skIn && skIn.value.trim()) {
                    addSkillTag(skIn.value);
                    renderStepBodyOnly();
                    var nextIn = doc.getElementById('ewfSkillInput');
                    if (nextIn) nextIn.focus();
                }
                return;
            }

            var delSkillBtn = target.closest('[data-del-skill]');
            if (delSkillBtn) {
                var skIdx = parseInt(delSkillBtn.getAttribute('data-del-skill'), 10);
                var skArr = (profile.skills || []).slice();
                skArr.splice(skIdx, 1);
                saveDraft({ skills: skArr });
                renderStepBodyOnly();
                return;
            }

            if (target.closest('#ewfAvatarRemove')) {
                saveDraft({ avatar: null });
                ui.initNavbar();
                renderStepBodyOnly();
                return;
            }

            var delDocBtn = target.closest('[data-del-doc]');
            if (delDocBtn) {
                var dk = delDocBtn.getAttribute('data-del-doc');
                var docsObj = Object.assign({}, profile.docs || {});
                delete docsObj[dk];
                saveDraft({ docs: docsObj });
                renderStepBodyOnly();
            }
        });

        box.addEventListener('change', function (e) {
            var t = e.target;

            if (t.name === 'now') {
                var endField = box.querySelector('[name="lulus"]') || box.querySelector('[name="selesai"]');
                if (endField) {
                    endField.disabled = t.checked;
                    if (t.checked) {
                        endField.value = '';
                        setErr(box, endField.name, '');
                    }
                }
                box.querySelectorAll('[data-only-if="now"]').forEach(function (field) {
                    field.classList.toggle('hidden', !t.checked);
                    if (!t.checked) {
                        var input = field.querySelector('input, select, textarea');
                        if (input) input.value = '';
                        setErr(box, field.getAttribute('data-field'), '');
                    }
                });
                return;
            }

            if (t.id === 'ewfNoWork') {
                state.itemForm = null;
                saveDraft({ noWork: t.checked });
                renderStepBodyOnly();
                return;
            }

            if (t.id === 'ewfAvatarInput') {
                var file = t.files && t.files[0];
                var errEl = doc.getElementById('ewfAvatarErr');
                if (!file) return;
                var avatarError = validateAvatarFile(file);
                if (avatarError) {
                    if (errEl) {
                errEl.textContent = avatarError;
                        errEl.classList.remove('hidden');
                    }
            ui.toast(avatarError);
                    t.value = '';
                    return;
                }
                if (errEl) errEl.classList.add('hidden');
                var reader = new FileReader();
                reader.onload = function () {
                    var img = new Image();
                    img.onload = function () {
                        var canvas = doc.createElement('canvas');
                        var scale = Math.min(1, 240 / Math.max(img.width, img.height));
                        canvas.width = Math.round(img.width * scale);
                        canvas.height = Math.round(img.height * scale);
                        canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                        var dataUrl = canvas.toDataURL('image/jpeg', 0.82);
                        saveDraft({ avatar: dataUrl });
                        ui.initNavbar();
                        renderStepBodyOnly();
                    };
                    img.src = reader.result;
                };
                reader.readAsDataURL(file);
                return;
            }

            var docKey = t.getAttribute('data-doc-key');
            if (docKey) {
                var docFile = t.files && t.files[0];
                if (!docFile) return;
                var docDef = DOCS_BY_TRACK[profile.track].filter(function (x) { return x.k === docKey; })[0];
                var row = box.querySelector('[data-doc-row="' + docKey + '"]');
                var docErr = row ? row.querySelector('.ewf-doc-err') : null;
                var documentError = validateDocumentFile(docFile, docDef);
                if (documentError) {
                    if (docErr) {
                        docErr.textContent = documentError;
                        docErr.classList.remove('hidden');
                    }
                    ui.toast(documentError);
                    t.value = '';
                    return;
                }

                var docsMap = Object.assign({}, profile.docs || {});
                docsMap[docKey] = { name: docFile.name, size: docFile.size };
                saveDraft({ docs: docsMap });
                renderStepBodyOnly();
            }
        });

        box.addEventListener('keydown', function (e) {
            if (e.target && e.target.id === 'ewfSkillInput' && (e.key === 'Enter' || e.key === ',')) {
                e.preventDefault();
                addSkillTag(e.target.value);
                renderStepBodyOnly();
                var nextIn = doc.getElementById('ewfSkillInput');
                if (nextIn) nextIn.focus();
            }
        });

        if (!editOnly && !profile.started) {
            renderIntro();
        } else {
            renderWizard();
        }
    }

    doc.addEventListener('DOMContentLoaded', function () {
        initPilihJalur();
        initWizardPage();
    });
})(window, document);
