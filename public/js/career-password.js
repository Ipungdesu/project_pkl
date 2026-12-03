(function (global, doc) {
    'use strict';

    var CHECK_LABELS = {
        minimumLength: 'Minimal 8 karakter',
        uppercase: 'Ada huruf kapital',
        number: 'Ada angka',
        symbol: 'Ada simbol'
    };

    function setError(input, message) {
        var wrapper = input.closest('.ewf-field');
        var error = wrapper && wrapper.querySelector('.ewf-err');
        if (!wrapper || !error) {
            return;
        }

        error.textContent = message;
        error.classList.toggle('hidden', !message);
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        input.classList.toggle('border-rose-500', !!message);
    }

    function initialize() {
        var form = doc.getElementById('careerPasswordForm');
        var policy = global.EWF_PASSWORD_POLICY;
        var ui = global.EwfCareerUI;
        var bridge = global.EwfCareerAuthBridge;
        if (!form || !policy || !ui) {
            return;
        }

        if (!bridge || !bridge.isLoggedIn()) {
            form.closest('.rounded-3xl').innerHTML =
                '<div class="mx-auto max-w-lg py-5 text-center">' +
                '<h2 class="text-xl font-extrabold text-gray-900">Masuk untuk mengubah sandi</h2>' +
                '<p class="mt-2 text-sm leading-6 text-gray-500">Masuk ke akun pelamar untuk melanjutkan.</p>' +
                '<a href="' + ((global.EWF_CAREER_URLS || {}).login || '/login') + '" class="mt-5 inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-md transition hover:bg-orange-600">Masuk</a>' +
                '</div>';
            return;
        }

        var oldPassword = form.elements.oldPassword;
        var newPassword = form.elements.newPassword;
        var confirmPassword = form.elements.confirmPassword;
        var checksList = doc.getElementById('careerPasswordChecks');
        var strengthBar = doc.getElementById('careerPasswordStrengthBar');
        var strengthLabel = doc.getElementById('careerPasswordStrengthLabel');
        var attempted = false;
        var touched = {};

        function updateStrength() {
            var password = newPassword.value;
            var keys = Object.keys(policy.checks);
            var passed = keys.filter(function (key) {
                return policy.checks[key](password);
            }).length;

            checksList.innerHTML = keys.map(function (key) {
                var isValid = policy.checks[key](password);
                return '<li class="flex items-center gap-2 ' + (isValid ? 'font-semibold text-emerald-700' : 'text-gray-500') + '">' +
                    '<span aria-hidden="true">' + (isValid ? '✓' : '○') + '</span>' +
                    '<span>' + CHECK_LABELS[key] + '</span></li>';
            }).join('');

            var levels = [
                { label: 'Belum kuat', width: '0%', color: 'bg-gray-300' },
                { label: 'Lemah', width: '25%', color: 'bg-rose-500' },
                { label: 'Lemah', width: '50%', color: 'bg-rose-500' },
                { label: 'Cukup kuat', width: '75%', color: 'bg-amber-500' },
                { label: 'Kuat', width: '100%', color: 'bg-emerald-500' }
            ][password ? passed : 0];

            strengthLabel.textContent = levels.label;
            strengthBar.style.width = levels.width;
            strengthBar.className = 'h-full rounded-full transition-all ' + levels.color;
        }

        function validate(showUntouched) {
            var errors = {
                oldPassword: oldPassword.value ? '' : 'Sandi lama wajib diisi.',
                newPassword: '',
                confirmPassword: ''
            };
            var passwordChecks = Object.keys(policy.checks).every(function (key) {
                return policy.checks[key](newPassword.value);
            });

            if (!newPassword.value) {
                errors.newPassword = 'Sandi baru wajib diisi.';
            } else if (!passwordChecks) {
                errors.newPassword = 'Sandi baru belum memenuhi semua syarat.';
            } else if (oldPassword.value && !policy.isDifferentFromCurrent(oldPassword.value, newPassword.value)) {
                errors.newPassword = 'Sandi baru tidak boleh sama dengan sandi lama.';
            }

            if (!confirmPassword.value) {
                errors.confirmPassword = 'Konfirmasi sandi baru wajib diisi.';
            } else if (confirmPassword.value !== newPassword.value) {
                errors.confirmPassword = 'Konfirmasi sandi baru belum sama.';
            }

            var valid = true;
            [
                ['oldPassword', oldPassword],
                ['newPassword', newPassword],
                ['confirmPassword', confirmPassword]
            ].forEach(function (entry) {
                var key = entry[0];
                var shouldShow = attempted || touched[key] || entry[1].value || showUntouched;
                setError(entry[1], shouldShow ? errors[key] : '');
                if (errors[key]) {
                    valid = false;
                }
            });

            return valid;
        }

        form.addEventListener('input', function (event) {
            var input = event.target;
            if (input === newPassword) {
                updateStrength();
            }
            if (input === oldPassword || input === newPassword || input === confirmPassword) {
                validate(false);
            }
        });

        [oldPassword, newPassword, confirmPassword].forEach(function (input) {
            input.addEventListener('blur', function () {
                touched[input.name] = true;
                validate(false);
            });
        });

        form.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = doc.getElementById(button.getAttribute('data-toggle-password'));
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
                button.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + button.getAttribute('data-toggle-password-label'));
            });
        });

        form.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            var input = doc.getElementById(button.getAttribute('data-toggle-password'));
            button.setAttribute('data-toggle-password-label', input.labels && input.labels.length ? input.labels[0].textContent.trim() : 'sandi');
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            attempted = true;
            if (!validate(true)) {
                var firstInvalid = form.querySelector('[aria-invalid="true"]');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
                return;
            }

            ui.toast('Simulasi perubahan sandi berhasil.');
            form.reset();
            attempted = false;
            touched = {};
            updateStrength();
            [oldPassword, newPassword, confirmPassword].forEach(function (input) {
                setError(input, '');
            });
            form.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                var input = doc.getElementById(button.getAttribute('data-toggle-password'));
                input.type = 'password';
                button.textContent = 'Tampilkan';
                button.setAttribute('aria-label', 'Tampilkan ' + button.getAttribute('data-toggle-password-label'));
            });
        });

        updateStrength();
    }

    doc.addEventListener('DOMContentLoaded', initialize);
})(window, document);
