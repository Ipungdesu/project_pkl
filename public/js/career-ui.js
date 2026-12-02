/**
 * ============================================================================
 * KOMPONEN BERSAMA & NAVBAR/DEMO UI - GAYA LANDING PAGE EWF
 * ============================================================================
 * Menggunakan Tailwind CSS tokens dari landing page (Plus Jakarta Sans,
 * orange-500/600, slate-900, rounded-3xl/xl/full, shadow-xl).
 * Status login hanya dibaca melalui window.EwfCareerAuthBridge.
 * ============================================================================
 */
(function (global, doc) {
    'use strict';

    function esc(str) {
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function getBridge() {
        return global.EwfCareerAuthBridge || null;
    }

    function getMock() {
        return global.EwfCareerMock || null;
    }

    function getUrls() {
        return global.EWF_CAREER_URLS || {};
    }

    var toastTimer = null;
    var modalReturnFocus = null;

    var EwfCareerUI = {
        /**
         * Kelas tombol standar mengikuti landing page.
         */
        buttonClass: function (variant) {
            if (variant === 'ghost') {
                return 'inline-flex items-center justify-center gap-2 bg-white hover:bg-orange-50/60 border border-gray-200 hover:border-orange-300 text-gray-800 font-bold px-5 py-2.5 rounded-xl text-sm transition duration-200 cursor-pointer';
            }
            if (variant === 'dark') {
                return 'inline-flex items-center justify-center gap-2 bg-slate-900 hover:bg-slate-800 text-white font-bold px-6 py-2.5 rounded-xl text-sm shadow-md hover:-translate-y-0.5 transition duration-200 cursor-pointer';
            }
            return 'inline-flex items-center justify-center gap-2 bg-orange-500 hover:bg-orange-600 text-white font-bold px-6 py-2.5 rounded-xl text-sm shadow-md hover:shadow-lg hover:-translate-y-0.5 transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 cursor-pointer';
        },

        /**
         * Menampilkan notifikasi toast di bawah layar.
         */
        toast: function (message) {
            var el = doc.getElementById('ewfCareerToast');
            if (!el) {
                el = doc.createElement('div');
                el.id = 'ewfCareerToast';
                el.setAttribute('role', 'status');
                el.setAttribute('aria-live', 'polite');
                el.className = 'fixed left-1/2 bottom-6 -translate-x-1/2 translate-y-4 opacity-0 pointer-events-none z-[80] bg-slate-900 text-white text-xs sm:text-sm font-semibold px-5 py-3 rounded-xl shadow-xl border border-slate-700/60 transition-all duration-300 max-w-[90vw] text-center';
                doc.body.appendChild(el);
            }
            el.textContent = message;
            requestAnimationFrame(function () {
                el.classList.remove('translate-y-4', 'opacity-0');
                el.classList.add('translate-y-0', 'opacity-100');
            });
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () {
                el.classList.add('translate-y-4', 'opacity-0');
                el.classList.remove('translate-y-0', 'opacity-100');
            }, 3200);
        },

        /**
         * Menutup modal aktif (jika ada dan diperbolehkan).
         */
        closeModal: function (force, restoreFocus) {
            var existing = doc.getElementById('ewfCareerModalOverlay');
            if (existing) {
                if (!force && existing.getAttribute('data-ewf-locked') === 'true') {
                    return;
                }
                existing.remove();
            }
            doc.body.classList.remove('overflow-hidden');
            if (restoreFocus !== false && modalReturnFocus && modalReturnFocus.isConnected) {
                modalReturnFocus.focus();
            }
            modalReturnFocus = null;
        },

        /**
         * Menampilkan modal reusable bergaya landing page.
         * Dapat ditutup via tombol X, klik area luar, dan tombol Esc (kecuali closable: false).
         */
        modal: function (opts) {
            opts = opts || {};
            var closable = opts.closable !== false;
            var returnFocus = opts.returnFocusTo || doc.activeElement;
            EwfCareerUI.closeModal(true, false);
            modalReturnFocus = returnFocus && returnFocus !== doc.body ? returnFocus : null;

            var overlay = doc.createElement('div');
            overlay.id = 'ewfCareerModalOverlay';
            if (!closable) {
                overlay.setAttribute('data-ewf-locked', 'true');
            }
            overlay.className = 'fixed inset-0 z-[70] bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto';

            var sizeClass = opts.lg ? 'max-w-xl' : 'max-w-md';
            var iconHtml = opts.icon
                ? '<div class="w-14 h-14 rounded-2xl bg-orange-50 border border-orange-200 text-orange-500 flex items-center justify-center mx-auto mb-4">' + opts.icon + '</div>'
                : '';
            var closeBtnHtml = closable
                ? '  <button type="button" data-ewf-modal-close aria-label="Tutup" class="absolute right-4 top-4 w-9 h-9 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">' +
                  '    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>' +
                  '  </button>'
                : '';

            overlay.innerHTML =
                '<div class="relative w-full ' + sizeClass + ' bg-white rounded-3xl border border-gray-100 shadow-2xl p-6 sm:p-8" role="dialog" aria-modal="true" aria-label="' + esc(opts.title || 'Informasi') + '">' +
                closeBtnHtml +
                iconHtml +
                '  <h3 class="text-xl font-extrabold text-gray-900 text-center tracking-tight mb-2">' + esc(opts.title || '') + '</h3>' +
                '  <div class="text-sm text-gray-600 leading-relaxed">' + (opts.body || '') + '</div>' +
                '  <div class="mt-6 flex flex-wrap items-center justify-center gap-3" data-ewf-modal-actions></div>' +
                '</div>';

            var actionsContainer = overlay.querySelector('[data-ewf-modal-actions]');
            var actions = opts.actions || [];
            actions.forEach(function (act) {
                var btn = doc.createElement(act.href ? 'a' : 'button');
                btn.className = EwfCareerUI.buttonClass(act.variant || 'primary');
                btn.textContent = act.label || 'OK';
                if (act.href) {
                    btn.href = act.href;
                } else {
                    btn.type = 'button';
                }
                if (act.id) btn.id = act.id;
                if (act.disabled) btn.disabled = true;
                btn.addEventListener('click', function () {
                    if (act.onClick && act.onClick(overlay, btn) === false) {
                        return;
                    }
                    if (!act.href) {
                        EwfCareerUI.closeModal(true);
                    }
                });
                actionsContainer.appendChild(btn);
            });

            var closeBtn = overlay.querySelector('[data-ewf-modal-close]');
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    EwfCareerUI.closeModal();
                });
            }
            overlay.addEventListener('mousedown', function (e) {
                if (e.target === overlay && closable) {
                    EwfCareerUI.closeModal();
                }
            });
            overlay.addEventListener('keydown', function (e) {
                if (e.key !== 'Tab') {
                    return;
                }

                var focusable = overlay.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
                if (!focusable.length) {
                    return;
                }

                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (e.shiftKey && doc.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && doc.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            });

            doc.body.appendChild(overlay);
            doc.body.classList.add('overflow-hidden');

            var firstFocus = overlay.querySelector('button:not([disabled]), a, input');
            if (firstFocus) {
                firstFocus.focus();
            }
            return overlay;
        },

        /**
         * Pop-up reusable ajakan melengkapi profil.
         * Dipakai otomatis setelah login (required: true) dan saat melamar (M3).
         */
        promptCompleteProfile: function (opts) {
            opts = opts || {};
            var required = opts.required === true;
            var urls = getUrls();
            var bridge = getBridge();
            var docIcon = '<svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>';

            var actions = [];
            if (required) {
                actions.push({
                    label: 'Log Out',
                    variant: 'ghost',
                    onClick: function () {
                        if (bridge) {
                            bridge.logout(urls.beranda || '/');
                        }
                    }
                });
            } else {
                actions.push({
                    label: 'Nanti',
                    variant: 'ghost'
                });
            }

            actions.push({
                label: 'Lengkapi Sekarang',
                variant: 'primary',
                href: urls.jalur || '/pilih-jalur'
            });

            return EwfCareerUI.modal({
                closable: !required,
                icon: docIcon,
                title: 'Mohon lengkapi profil Anda',
                body: '<p class="text-center">Profil resume dan dokumen Anda harus dilengkapi terlebih dahulu sebelum dapat melanjutkan. Pengisian cukup dilakukan satu kali.</p>',
                actions: actions
            });
        },

        /**
         * Cek apakah user sudah login namun belum melengkapi profil.
         */
        checkProfilePrompt: function () {
            var bridge = getBridge();
            var mock = getMock();
            if (!bridge || !mock || !bridge.isLoggedIn()) return;

            var path = (global.location && global.location.pathname) || '';
            if (path.indexOf('/pilih-jalur') === 0 || path.indexOf('/profil/lengkapi') === 0 || path.indexOf('/profil') === 0 || path.indexOf('/ubah-sandi') === 0 || path.indexOf('/lowongan/') === 0) {
                return;
            }

            if (!mock.profile.isComplete()) {
                EwfCareerUI.promptCompleteProfile({ required: true });
            }
        },

        /**
         * Menampilkan atau menghapus error inline pada wrapper field (.ewf-field).
         */
        setFieldError: function (fieldEl, message) {
            if (!fieldEl) return;
            var wrapper = fieldEl.classList && fieldEl.classList.contains('ewf-field')
                ? fieldEl
                : fieldEl.closest('.ewf-field');
            if (!wrapper) return;

            var input = wrapper.querySelector('input, select, textarea');
            var errEl = wrapper.querySelector('.ewf-err');
            var hasErr = !!message;

            if (input) {
                input.classList.toggle('border-rose-500', hasErr);
                input.classList.toggle('bg-rose-50/40', hasErr);
                input.classList.toggle('border-gray-200', !hasErr);
            }
            if (errEl) {
                errEl.textContent = message || '';
                errEl.classList.toggle('hidden', !hasErr);
            }
        },

        /**
         * Merender kotak centang "Saya bukan robot" (tampilan saja / mock).
         */
        renderCaptcha: function (container, options) {
            if (!container) return null;
            options = options || {};
            var isChecked = false;

            container.innerHTML =
                '<div class="ewf-captcha-wrap">' +
                '  <button type="button" class="ewf-captcha-btn flex items-center gap-3 w-full max-w-[290px] px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100/80 transition text-left cursor-pointer">' +
                '    <span class="ewf-captcha-box w-6 h-6 rounded-md border-2 border-gray-300 bg-white flex items-center justify-center shrink-0 transition"></span>' +
                '    <span class="text-xs sm:text-sm font-semibold text-gray-700">Saya bukan robot</span>' +
                '    <span class="ml-auto pl-3 border-l border-gray-200 flex flex-col items-center text-[9px] text-gray-400 font-medium leading-tight">' +
                '      <svg class="w-5 h-5 mb-0.5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>' +
                '      Verifikasi' +
                '    </span>' +
                '  </button>' +
                '  <p class="ewf-captcha-err hidden text-xs text-rose-600 font-medium mt-1.5">Silakan centang kotak verifikasi terlebih dahulu.</p>' +
                '</div>';

            var btn = container.querySelector('.ewf-captcha-btn');
            var box = container.querySelector('.ewf-captcha-box');
            var err = container.querySelector('.ewf-captcha-err');

            btn.addEventListener('click', function () {
                if (isChecked) return;
                isChecked = true;
                box.classList.remove('border-gray-300', 'bg-white');
                box.classList.add('border-emerald-600', 'bg-emerald-600', 'text-white');
                box.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>';
                err.classList.add('hidden');
                if (typeof options.onVerify === 'function') {
                    options.onVerify(true);
                }
            });

            return {
                isVerified: function () {
                    return isChecked;
                },
                showError: function (show) {
                    err.classList.toggle('hidden', !show);
                }
            };
        },

        /**
         * Memperbarui navbar desktop & mobile berdasarkan status dari Auth Bridge.
         */
        initNavbar: function () {
            var bridge = getBridge();
            var urls = getUrls();
            if (!bridge) return;
            var markNavbarReady = function () {
                doc.documentElement.classList.remove('career-auth-pending');
            };

            var loggedIn = bridge.isLoggedIn();
            var user = loggedIn ? bridge.user() : null;

            var desktopGuest = doc.getElementById('navGuestDesktop');
            var desktopAuth = doc.getElementById('navAuthDesktop');
            var mobileGuest = doc.getElementById('navGuestMobile');
            var mobileAuth = doc.getElementById('navAuthMobile');

            if (!loggedIn || !user) {
                if (desktopGuest) desktopGuest.classList.remove('hidden');
                if (desktopAuth) {
                    desktopAuth.classList.add('hidden');
                    desktopAuth.innerHTML = '';
                }
                if (mobileGuest) mobileGuest.classList.remove('hidden');
                if (mobileAuth) {
                    mobileAuth.classList.add('hidden');
                    mobileAuth.innerHTML = '';
                }
                markNavbarReady();
                return;
            }

            if (desktopGuest) desktopGuest.classList.add('hidden');
            if (mobileGuest) mobileGuest.classList.add('hidden');

            var avatarHtml = user.foto
                ? '<img src="' + esc(user.foto) + '" alt="' + esc(user.nama) + '" class="w-full h-full object-cover">'
                : '<span class="text-xs font-extrabold text-white">' + esc(user.inisial) + '</span>';

            if (desktopAuth) {
                desktopAuth.classList.remove('hidden');
                desktopAuth.innerHTML =
                    '<div class="relative" id="ewfUserDropdownWrap">' +
                    '  <button type="button" id="ewfUserMenuBtn" aria-haspopup="true" aria-expanded="false"' +
                    '    class="flex items-center gap-2.5 pl-1.5 pr-3 py-1 rounded-full bg-white hover:bg-orange-50/70 border border-orange-200 text-gray-800 shadow-xs transition cursor-pointer">' +
                    '    <span class="w-8 h-8 rounded-full bg-orange-500 flex items-center justify-center overflow-hidden shrink-0">' + avatarHtml + '</span>' +
                    '    <span class="text-xs sm:text-sm font-bold text-gray-900 max-w-[140px] truncate">' + esc(user.nama) + '</span>' +
                    '    <svg class="w-4 h-4 text-gray-500 transition-transform" data-ewf-chev fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>' +
                    '  </button>' +
                    '  <div id="ewfUserDropdown" role="menu" class="hidden absolute right-0 mt-2.5 w-56 bg-white rounded-2xl border border-gray-100 shadow-xl py-2 z-50">' +
                    '    <div class="px-4 py-2 border-b border-gray-100 mb-1">' +
                    '      <p class="text-xs font-bold text-gray-900 truncate">' + esc(user.nama) + '</p>' +
                    '      <p class="text-[11px] text-gray-500 truncate">' + esc(user.email) + '</p>' +
                    '    </div>' +
                    '    <a role="menuitem" href="' + esc(urls.profil || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Profil</a>' +
                    '    <a role="menuitem" href="' + esc(urls.riwayat || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Riwayat Lamaran</a>' +
                    '    <a role="menuitem" href="' + esc(urls.sandi || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Ubah Sandi</a>' +
                    '    <hr class="my-1.5 border-gray-100">' +
                    '    <button type="button" role="menuitem" data-ewf-logout class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">Log Out</button>' +
                    '  </div>' +
                    '</div>';
            }

            if (mobileAuth) {
                mobileAuth.classList.remove('hidden');
                mobileAuth.innerHTML =
                    '<div class="pt-3 mt-1 border-t border-gray-100 space-y-2">' +
                    '  <div class="flex items-center gap-3 px-3 py-2 bg-orange-50/70 rounded-xl border border-orange-100">' +
                    '    <span class="w-9 h-9 rounded-full bg-orange-500 flex items-center justify-center overflow-hidden shrink-0">' + avatarHtml + '</span>' +
                    '    <div class="min-w-0">' +
                    '      <p class="text-xs font-bold text-gray-900 truncate">' + esc(user.nama) + '</p>' +
                    '      <p class="text-[11px] text-gray-500 truncate">' + esc(user.email) + '</p>' +
                    '    </div>' +
                    '  </div>' +
                    '  <a href="' + esc(urls.profil || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Profil</a>' +
                    '  <a href="' + esc(urls.riwayat || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Riwayat Lamaran</a>' +
                    '  <a href="' + esc(urls.sandi || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Ubah Sandi</a>' +
                    '  <button type="button" data-ewf-logout class="w-full text-left px-3 py-2 rounded-lg text-sm font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Log Out</button>' +
                    '</div>';
            }
            markNavbarReady();
        },

        /**
         * Merender panel kecil DEMO di pojok kiri bawah jika window.EWF_DEMO_ENABLED aktif.
         */
        initDemoPanel: function () {
            if (!global.EWF_DEMO_ENABLED) return;
            var existing = doc.getElementById('ewfDemoPanel');
            if (existing) existing.remove();

            var bridge = getBridge();
            var mock = getMock();
            if (!bridge || !mock) return;

            var loggedIn = bridge.isLoggedIn();
            var hasApplications = loggedIn && mock.applications.list().length > 0;
            var hasLoa = loggedIn && mock.issuedDocuments && mock.issuedDocuments.hasLoa();
            var demoActions = loggedIn && bridge.allowedType() === 'magang'
                ? '<button type="button" data-demo-action="accept-magang" class="max-w-full whitespace-normal rounded-lg bg-emerald-700 px-2.5 py-1.5 text-left font-semibold transition hover:bg-emerald-600">Simulasikan: lamaran magang diterima (LoA terbit)</button>' +
                  '<button type="button" data-demo-action="complete-magang" ' + (hasLoa ? '' : 'disabled') + ' class="max-w-full whitespace-normal rounded-lg bg-blue-700 px-2.5 py-1.5 text-left font-semibold transition hover:bg-blue-600 disabled:cursor-not-allowed disabled:opacity-50">Simulasikan: magang selesai (sertifikat terbit)</button>'
                : '';
            var panel = doc.createElement('div');
            panel.id = 'ewfDemoPanel';
            panel.className = 'fixed bottom-4 left-4 z-[90] flex max-h-[45vh] max-w-[calc(100vw-2rem)] flex-wrap items-center gap-2 overflow-y-auto rounded-2xl border border-slate-700/80 bg-slate-900/95 px-3 py-2 text-xs text-white shadow-xl backdrop-blur-md';
            panel.innerHTML =
                '<span class="font-extrabold text-orange-400 tracking-wider px-1">DEMO</span>' +
                (loggedIn
                    ? '<button type="button" data-demo-action="logout" class="px-2.5 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 font-semibold transition cursor-pointer">Log out</button>'
                    : '<button type="button" data-demo-action="login" class="px-2.5 py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 font-semibold transition cursor-pointer">Simulasikan login</button>') +
                (hasApplications
                    ? '<button type="button" data-demo-action="cycle-status" class="max-w-full whitespace-normal rounded-lg bg-violet-700 px-2.5 py-1.5 text-left font-semibold transition hover:bg-violet-600">Ubah status lamaran terakhir</button>'
                    : '') +
                demoActions +
                '<button type="button" data-demo-action="reset" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-gray-200 font-semibold transition cursor-pointer">Reset data</button>';

            panel.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-demo-action]');
                if (!btn) return;
                var action = btn.getAttribute('data-demo-action');

                if (action === 'login') {
                    mock.session.setUser({
                        email: 'pelamar@ewf-surabaya.id',
                        nama: 'Budi Santoso'
                    });
                    global.dispatchEvent(new CustomEvent('ewf:career-mock-updated'));
                    EwfCareerUI.initNavbar();
                    EwfCareerUI.initDemoPanel();
                    EwfCareerUI.toast('Simulasi login aktif sebagai Budi Santoso.');
                    EwfCareerUI.checkProfilePrompt();
                    return;
                }

                if (action === 'logout') {
                    bridge.logout();
                    global.dispatchEvent(new CustomEvent('ewf:career-mock-updated'));
                    EwfCareerUI.closeModal(true);
                    EwfCareerUI.initNavbar();
                    EwfCareerUI.initDemoPanel();
                    EwfCareerUI.toast('Sesi simulasi telah keluar.');
                    return;
                }

                if (action === 'accept-magang') {
                    if (bridge.allowedType() !== 'magang') {
                        return;
                    }
                    var acceptance = mock.issuedDocuments.simulateAcceptance();
                    if (!acceptance.ok) {
                        EwfCareerUI.toast(acceptance.reason === 'no_magang_application'
                            ? 'Lamar satu lowongan Magang dulu.'
                            : 'Lamaran belum dapat diperbarui.');
                        return;
                    }
                    EwfCareerUI.initDemoPanel();
                    EwfCareerUI.toast('Lamaran magang diterima. LoA demo diterbitkan.');
                    return;
                }

                if (action === 'complete-magang') {
                    if (bridge.allowedType() !== 'magang' || !hasLoa) {
                        return;
                    }
                    var completion = mock.issuedDocuments.simulateCompletion();
                    if (!completion.ok) {
                        EwfCareerUI.toast('LoA harus tersedia sebelum simulasi penyelesaian magang.');
                        return;
                    }
                    EwfCareerUI.initDemoPanel();
                    EwfCareerUI.toast('Masa magang selesai. Sertifikat demo diterbitkan.');
                    return;
                }

                if (action === 'cycle-status') {
                    var updatedApplication = mock.applications.cycleLastStatus();
                    if (!updatedApplication) {
                        EwfCareerUI.toast('Belum ada lamaran untuk diperbarui.');
                        return;
                    }
                    EwfCareerUI.initDemoPanel();
                    var status = (global.EWF_APPLICATION_STATUSES || {})[updatedApplication.status];
                    EwfCareerUI.toast('Status lamaran terakhir: ' + (status ? status.label : 'Tidak tersedia') + '.');
                    return;
                }

                if (action === 'reset') {
                    mock.resetAll();
                    EwfCareerUI.closeModal(true);
                    EwfCareerUI.initNavbar();
                    EwfCareerUI.initDemoPanel();
                    EwfCareerUI.toast('Semua data demo berhasil direset.');
                }
            });

            doc.body.appendChild(panel);
        }
    };

    // Event global untuk dropdown navbar, tombol logout, dan Esc modal
    doc.addEventListener('click', function (e) {
        var menuBtn = e.target.closest('#ewfUserMenuBtn');
        var dropdown = doc.getElementById('ewfUserDropdown');

        if (menuBtn && dropdown) {
            var willOpen = dropdown.classList.contains('hidden');
            dropdown.classList.toggle('hidden', !willOpen);
            menuBtn.setAttribute('aria-expanded', String(willOpen));
            var chev = menuBtn.querySelector('[data-ewf-chev]');
            if (chev) chev.classList.toggle('rotate-180', willOpen);
            return;
        }

        if (dropdown && !e.target.closest('#ewfUserDropdownWrap')) {
            dropdown.classList.add('hidden');
            var btn = doc.getElementById('ewfUserMenuBtn');
            if (btn) {
                btn.setAttribute('aria-expanded', 'false');
                var c = btn.querySelector('[data-ewf-chev]');
                if (c) c.classList.remove('rotate-180');
            }
        }

        var logoutBtn = e.target.closest('[data-ewf-logout]');
        if (logoutBtn) {
            var bridge = getBridge();
            var urls = getUrls();
            if (bridge) {
                bridge.logout(urls.beranda || '/');
            }
        }
    });

    doc.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            EwfCareerUI.closeModal();
            var dropdown = doc.getElementById('ewfUserDropdown');
            if (dropdown) dropdown.classList.add('hidden');
        }
    });

    doc.addEventListener('DOMContentLoaded', function () {
        EwfCareerUI.initNavbar();
        EwfCareerUI.initDemoPanel();
        var mock = getMock();
        var flashMsg = mock && mock.flash ? mock.flash.consume() : null;
        if (flashMsg) {
            EwfCareerUI.toast(flashMsg);
        }
        EwfCareerUI.checkProfilePrompt();
    });

    global.EwfCareerUI = EwfCareerUI;
})(window, document);
