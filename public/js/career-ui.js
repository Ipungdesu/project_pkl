/**
 * ============================================================================
 * KOMPONEN BERSAMA & NAVBAR KARIR - GAYA LANDING PAGE EWF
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
            var careerFlow = doc.getElementById('ewfCareerFlow');
            if (!careerFlow || careerFlow.classList.contains('hidden')) {
                doc.body.classList.remove('overflow-hidden');
            }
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

            if (doc.getElementById('ewfCareerFlow')) {
                actions.push({
                    label: 'Lengkapi Sekarang',
                    variant: 'primary',
                    onClick: function () {
                        EwfCareerUI.closeModal(true, false);
                        var wizard = global.EwfCareerWizard;
                        if (!wizard || !wizard.openEmbeddedFlow()) {
                            EwfCareerUI.toast('Formulir pendaftaran belum dapat dibuka. Muat ulang halaman dan coba kembali.');
                        }
                        return false;
                    }
                });
            } else {
                actions.push({
                    label: 'Lengkapi Sekarang',
                    variant: 'primary',
                    href: urls.profilLengkapi || '/profil/lengkapi'
                });
            }

            return EwfCareerUI.modal({
                closable: !required,
                icon: docIcon,
                title: 'Mohon lengkapi profil Anda',
                body: '<p class="text-center">Lengkapi biodata, pendidikan, dan dokumen wajib untuk jalur karir Anda sebelum melamar lowongan.</p>',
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
            var user = global.EWF_CAREER_AUTH_USER || {};
            if (user.role && user.role !== 'magang' && user.role !== 'karyawan') return;

            var path = (global.location && global.location.pathname) || '';
            var normalizedPath = path.replace(/\/+$/, '') || '/';
            if (normalizedPath !== '/' && normalizedPath !== '/peluang-karir') {
                return;
            }

            var wizard = global.EwfCareerWizard;
            var profileRequest;
            if (wizard && wizard.loadCareerProfile) {
                profileRequest = wizard.loadCareerProfile();
            } else {
                var urls = getUrls();
                if (!urls.profileRead) return;

                profileRequest = global.fetch(urls.profileRead, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' }
                }).then(function (response) {
                    if (!response.ok || response.redirected) {
                        throw new Error('Data profil gagal dimuat. Muat ulang halaman dan masuk kembali jika sesi berakhir.');
                    }

                    return response.json();
                }).then(function (data) {
                    if (!data.profile || typeof data.profile !== 'object') {
                        throw new Error('Respons data profil tidak valid.');
                    }

                    global.EWF_CAREER_PROFILE = data.profile;
                    return data.profile;
                });
            }

            profileRequest.then(function () {
                var hasBasic = mock.profile.hasBasicProfile
                    ? mock.profile.hasBasicProfile()
                    : mock.profile.isComplete();

                if (!hasBasic) {
                    EwfCareerUI.promptCompleteProfile({ required: normalizedPath === '/peluang-karir' });
                }
            }).catch(function (error) {
                console.error('Career profile load failed.', error);
                EwfCareerUI.toast(error.message || 'Data profil gagal dimuat.');
            });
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

            var authData = global.EWF_CAREER_AUTH_USER || {};
            var isApplicant = authData.role === 'magang' || authData.role === 'karyawan';
            var panelUrl = authData.role === 'admin'
                ? urls.adminPanel
                : authData.role === 'operator'
                    ? urls.operatorPanel
                    : null;
            var panelLabel = authData.role === 'admin' ? 'Panel Admin' : 'Panel Operator';
            var avatarHtml = user.foto
                ? '<img src="' + esc(user.foto) + '" alt="' + esc(user.nama) + '" class="w-full h-full object-cover">'
                : '<span class="text-xs font-extrabold text-white">' + esc(user.inisial) + '</span>';
            var desktopMenuLinks = isApplicant
                ? '    <a role="menuitem" href="' + esc(urls.profil || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Profil</a>' +
                  '    <a role="menuitem" href="' + esc(urls.riwayat || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Riwayat Lamaran</a>' +
                  '    <a role="menuitem" href="' + esc(urls.gantiPassword || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Ubah Sandi</a>'
                : '    <a role="menuitem" href="' + esc(urls.profil || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Profil</a>' +
                  '    <a role="menuitem" href="' + esc(urls.karir || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Peluang Karir</a>' +
                  '    <a role="menuitem" href="' + esc(urls.riwayat || '#') + '" class="flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-orange-50 hover:text-orange-600 transition">Riwayat Lamaran</a>';
            var mobileMenuLinks = isApplicant
                ? '  <a href="' + esc(urls.profil || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Profil</a>' +
                  '  <a href="' + esc(urls.riwayat || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Riwayat Lamaran</a>' +
                  '  <a href="' + esc(urls.gantiPassword || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Ubah Sandi</a>'
                : '  <a href="' + esc(urls.profil || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Profil</a>' +
                  '  <a href="' + esc(urls.karir || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Peluang Karir</a>' +
                  '  <a href="' + esc(urls.riwayat || '#') + '" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">Riwayat Lamaran</a>';

            if (desktopAuth) {
                desktopAuth.classList.remove('hidden');
                if (panelUrl) {
                    desktopAuth.innerHTML =
                        '<div class="flex items-center gap-2">' +
                        '  <a href="' + esc(panelUrl) + '" class="inline-flex items-center justify-center rounded-full bg-orange-500 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-orange-600 sm:text-sm">' +
                        esc(panelLabel) +
                        '  </a>' +
                        '  <button type="button" data-ewf-logout class="rounded-full px-3 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-100 hover:text-gray-900">Log Out</button>' +
                        '</div>';
                } else {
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
                        desktopMenuLinks +
                        '    <hr class="my-1.5 border-gray-100">' +
                        '    <button type="button" role="menuitem" data-ewf-logout class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-xs sm:text-sm font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">Log Out</button>' +
                        '  </div>' +
                        '</div>';
                }
            }

            if (mobileAuth) {
                mobileAuth.classList.remove('hidden');
                if (panelUrl) {
                    mobileAuth.innerHTML =
                        '<div class="pt-3 mt-1 border-t border-gray-100 space-y-2">' +
                        '  <div class="flex items-center gap-3 px-3 py-2 bg-orange-50/70 rounded-xl border border-orange-100">' +
                        '    <span class="w-9 h-9 rounded-full bg-orange-500 flex items-center justify-center overflow-hidden shrink-0">' + avatarHtml + '</span>' +
                        '    <div class="min-w-0">' +
                        '      <p class="text-xs font-bold text-gray-900 truncate">' + esc(user.nama) + '</p>' +
                        '      <p class="text-[11px] text-gray-500 truncate">' + esc(user.email) + '</p>' +
                        '    </div>' +
                        '  </div>' +
                        '  <a href="' + esc(panelUrl) + '" class="block rounded-lg bg-orange-500 px-3 py-2 text-sm font-semibold text-white transition hover:bg-orange-600">' + esc(panelLabel) + '</a>' +
                        '  <button type="button" data-ewf-logout class="w-full text-left px-3 py-2 rounded-lg text-sm font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Log Out</button>' +
                        '</div>';
                } else {
                    mobileAuth.innerHTML =
                        '<div class="pt-3 mt-1 border-t border-gray-100 space-y-2">' +
                        '  <div class="flex items-center gap-3 px-3 py-2 bg-orange-50/70 rounded-xl border border-orange-100">' +
                        '    <span class="w-9 h-9 rounded-full bg-orange-500 flex items-center justify-center overflow-hidden shrink-0">' + avatarHtml + '</span>' +
                        '    <div class="min-w-0">' +
                        '      <p class="text-xs font-bold text-gray-900 truncate">' + esc(user.nama) + '</p>' +
                        '      <p class="text-[11px] text-gray-500 truncate">' + esc(user.email) + '</p>' +
                        '    </div>' +
                        '  </div>' +
                        mobileMenuLinks +
                        '  <button type="button" data-ewf-logout class="w-full text-left px-3 py-2 rounded-lg text-sm font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Log Out</button>' +
                        '</div>';
                }
            }
            markNavbarReady();
        },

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
            if (bridge) {
                bridge.logout();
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

    global.addEventListener('ewf:career-profile-save-error', function (event) {
        EwfCareerUI.toast(event.detail && event.detail.message
            ? event.detail.message
            : 'Profil gagal disimpan ke server.');
    });

    doc.addEventListener('DOMContentLoaded', function () {
        EwfCareerUI.initNavbar();
        EwfCareerUI.checkProfilePrompt();
    });

    global.EwfCareerUI = EwfCareerUI;
})(window, document);
