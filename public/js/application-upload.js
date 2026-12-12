(function () {
    'use strict';

    document.addEventListener('change', function (event) {
        var input = event.target;

        if (!(input instanceof HTMLInputElement) || !input.matches('[data-auto-upload-input]') || input.files.length === 0) {
            return;
        }

        var form = input.form;
        if (!form || form.dataset.uploading === 'true') {
            return;
        }

        var file = input.files[0];
        var fileName = form.querySelector('[data-upload-filename]');
        var status = form.querySelector('[data-upload-status-text]');
        var progress = form.querySelector('[data-upload-progress]');

        if (fileName) {
            fileName.textContent = file.name;
        }

        if (status) {
            status.textContent = 'Sedang mengunggah berkas...';
        }

        if (progress) {
            progress.classList.remove('hidden');
        }

        form.dataset.uploading = 'true';
        form.setAttribute('aria-busy', 'true');

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });
})();
