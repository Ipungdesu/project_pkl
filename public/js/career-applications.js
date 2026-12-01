(function (global, doc) {
    'use strict';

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

    function getUrls() {
        return global.EWF_CAREER_URLS || {};
    }

    function getStatus(status) {
        var statuses = global.EWF_APPLICATION_STATUSES || {};
        return statuses[status] || {
            label: 'Status tidak tersedia',
            classes: 'border-gray-200 bg-gray-50 text-gray-600'
        };
    }

    function formatDate(value) {
        var date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '';
        }

        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        }).format(date);
    }

    function typeLabel(type) {
        if (type === 'magang') {
            return 'Magang';
        }

        return type === 'kerja' ? 'Kerja' : '';
    }

    function detailUrl(jobId) {
        return String(getUrls().lowonganDetail || '').replace('__id__', encodeURIComponent(String(jobId)));
    }

    function replaceBrokenImage(image) {
        var fallback = doc.createElement('div');
        fallback.className = image.getAttribute('data-fallback-class') || 'flex items-center justify-center bg-gradient-to-br from-orange-50 to-gray-100 text-orange-500';
        fallback.setAttribute('role', 'img');
        fallback.setAttribute('aria-label', image.alt || 'Gambar lowongan tidak tersedia');
        fallback.innerHTML =
            '<svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">' +
            '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />' +
            '</svg>';
        image.replaceWith(fallback);
    }

    function initializeImageFallbacks() {
        doc.querySelectorAll('[data-career-image]').forEach(function (image) {
            if (image.complete && image.naturalWidth === 0) {
                replaceBrokenImage(image);
                return;
            }

            image.addEventListener('error', function () {
                replaceBrokenImage(image);
            }, { once: true });
        });
    }

    function renderAppliedCard(container, application) {
        var status = getStatus(application.status);
        var appliedDate = formatDate(application.tanggalDilamar);
        var historyUrl = getUrls().riwayat || '/riwayat-lamaran';

        container.innerHTML =
            '<div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">' +
            '  <div class="flex flex-wrap items-center justify-between gap-3">' +
            '    <div>' +
            '      <p class="text-sm font-extrabold text-gray-900">Lamaran terkirim pada ' + escapeHtml(appliedDate) + '</p>' +
            '      <span class="mt-2 inline-flex rounded-full border px-3 py-1 text-[11px] font-extrabold ' + status.classes + '">' + escapeHtml(status.label) + '</span>' +
            '    </div>' +
            '    <a href="' + escapeHtml(historyUrl) + '" class="text-sm font-extrabold text-orange-600 hover:text-orange-700">Lihat Riwayat Lamaran →</a>' +
            '  </div>' +
            '</div>';
    }

    function renderClosedCard(container) {
        container.innerHTML =
            '<button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-xl bg-gray-200 px-5 py-3.5 text-sm font-extrabold text-gray-500">Pendaftaran Ditutup</button>';
    }

    function showLoginPrompt(ui) {
        var urls = getUrls();
        ui.modal({
            title: 'Masuk untuk melamar',
            body: '<p class="text-center">Masuk atau buat akun terlebih dahulu untuk mengirim lamaran.</p>',
            actions: [
                { label: 'Masuk', href: urls.login || '/login', variant: 'ghost' },
                { label: 'Daftar', href: urls.register || '/register', variant: 'primary' }
            ]
        });
    }

    function initDetailPage() {
        var container = doc.querySelector('[data-career-application-action]');
        var job = global.EWF_CAREER_JOB;
        var mock = global.EwfCareerMock;
        var bridge = global.EwfCareerAuthBridge;
        var ui = global.EwfCareerUI;

        if (!container || !job || !mock || !ui) {
            return;
        }

        var existingApplication = mock.applications.find(job.id);
        if (existingApplication) {
            renderAppliedCard(container, existingApplication);
            return;
        }

        if (job.isClosed) {
            renderClosedCard(container);
            return;
        }

        var applyButton = container.querySelector('[data-career-apply]');
        if (!applyButton) {
            return;
        }

        applyButton.addEventListener('click', function () {
            if (!bridge || !bridge.isLoggedIn()) {
                showLoginPrompt(ui);
                return;
            }

            var profile = mock.profile.get() || {};
            if (!profile.selesai) {
                ui.promptCompleteProfile({ required: false });
                return;
            }

            ui.modal({
                title: 'Kirim lamaran?',
                body: '<p class="text-center">Kirim lamaran untuk posisi <b>' + escapeHtml(job.judul) + '</b>?</p><p class="mt-2 text-center text-xs text-gray-500">Data dan dokumen dari profilmu akan digunakan.</p>',
                actions: [
                    { label: 'Batal', variant: 'ghost' },
                    {
                        label: 'Ya, Lamar',
                        variant: 'primary',
                        onClick: function () {
                            var result = mock.applications.apply(
                                job.id,
                                { judul: job.judul, tipe: job.tipe },
                                profile.track || null
                            );

                            if (result.ok) {
                                renderAppliedCard(container, result.data);
                                ui.toast('Lamaran berhasil dikirim.');
                                return;
                            }

                            if (result.alreadyApplied) {
                                renderAppliedCard(container, result.data);
                                return;
                            }

                            ui.toast(result.message || 'Lamaran belum dapat dikirim.');
                        }
                    }
                ]
            });
        });
    }

    function decorateJobCards() {
        var mock = global.EwfCareerMock;

        if (!mock) {
            return;
        }

        doc.querySelectorAll('[data-career-job-card]').forEach(function (card) {
            var application = mock.applications.find(card.getAttribute('data-job-id'));
            if (!application) {
                return;
            }

            var chip = card.querySelector('[data-applied-chip]');
            if (!chip) {
                return;
            }

            var status = getStatus(application.status);
            chip.className = 'inline-flex rounded-full border px-3 py-1 text-[11px] font-extrabold ' + status.classes;
            chip.textContent = status.label;
            card.classList.add('border-orange-200', 'bg-orange-50/20', 'ring-1', 'ring-orange-100');
        });
    }

    function initHistoryPage() {
        var root = doc.querySelector('[data-career-history]');
        var list = root && root.querySelector('[data-career-history-list]');
        var mock = global.EwfCareerMock;

        if (!root || !list || !mock) {
            return;
        }

        var applications = mock.applications.list();
        var activeJobIds = Array.isArray(global.EWF_ACTIVE_JOB_IDS) ? global.EWF_ACTIVE_JOB_IDS : [];
        if (applications.length === 0) {
            list.innerHTML =
                '<div class="rounded-3xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center">' +
                '  <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-500">' +
                '    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8m-8 4h8m-8 4h5m5 5H6a2 2 0 01-2-2V4a2 2 0 012-2h8l6 6v10a2 2 0 01-2 2z"/></svg>' +
                '  </div>' +
                '  <h2 class="mt-4 text-xl font-extrabold text-gray-900">Belum ada riwayat lamaran</h2>' +
                '  <p class="mt-2 text-sm text-gray-500">Lowongan yang Anda lamar akan muncul di halaman ini.</p>' +
                '  <a href="' + escapeHtml(getUrls().karir || '/peluang-karir') + '" class="mt-5 inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-md transition hover:bg-orange-600">Cari Lowongan</a>' +
                '</div>';
            return;
        }

        list.innerHTML = applications.map(function (application) {
            var active = activeJobIds.some(function (activeId) {
                return String(activeId) === String(application.jobId);
            });
            var snapshot = application.snapshot || {};
            var title = active ? (snapshot.judul || 'Lowongan') : 'Lowongan sudah tidak tersedia';
            var type = snapshot.tipe ? typeLabel(snapshot.tipe) : '';
            var status = getStatus(application.status);
            var submittedDate = formatDate(application.tanggalDilamar);
            var titleMarkup = active
                ? '<a href="' + escapeHtml(detailUrl(application.jobId)) + '" class="font-extrabold text-gray-900 transition hover:text-orange-600">' + escapeHtml(title) + '</a>'
                : '<span class="font-extrabold text-gray-500">' + escapeHtml(title) + '</span>';

            return '<article class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:flex sm:items-center sm:justify-between sm:gap-6 sm:p-6">' +
                '  <div class="min-w-0">' +
                '    <div class="flex flex-wrap items-center gap-2">' +
                '      <span class="text-xs font-bold uppercase tracking-wider text-gray-500">' + escapeHtml(type) + '</span>' +
                '      <span class="inline-flex rounded-full border px-3 py-1 text-[11px] font-extrabold ' + status.classes + '">' + escapeHtml(status.label) + '</span>' +
                '    </div>' +
                '    <h2 class="mt-2 truncate text-lg">' + titleMarkup + '</h2>' +
                '    <p class="mt-1 text-xs text-gray-500">Dikirim pada ' + escapeHtml(submittedDate) + '</p>' +
                '  </div>' +
                (active ? '<a href="' + escapeHtml(detailUrl(application.jobId)) + '" class="mt-4 inline-flex shrink-0 items-center gap-2 text-sm font-bold text-orange-600 hover:text-orange-700 sm:mt-0">Lihat Lowongan <span aria-hidden="true">→</span></a>' : '') +
                '</article>';
        }).join('');
    }

    doc.addEventListener('DOMContentLoaded', function () {
        initializeImageFallbacks();
        initDetailPage();
        decorateJobCards();
        initHistoryPage();
    });
})(window, document);
