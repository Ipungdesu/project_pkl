(function (global, doc) {
    'use strict';

    function initCatalog() {
        var form = doc.querySelector('[data-career-filter-form]');
        var catalog = doc.querySelector('[data-career-catalog]');
        var errorMessage = doc.querySelector('[data-career-catalog-error]');
        if (!form || !catalog || !errorMessage) {
            return;
        }

        var searchInput = form.querySelector('[data-career-search]');
        var typeInput = form.querySelector('[data-career-type]');
        var debounceTimer = null;
        var activeController = null;
        var requestSequence = 0;

        function catalogUrl(value) {
            var url = new URL(value, global.location.href);
            url.hash = 'daftar-lowongan';
            return url;
        }

        function formUrl() {
            var url = catalogUrl(form.action);
            var params = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                if (typeof value === 'string') {
                    params.append(key, value);
                }
            });
            url.search = params.toString();
            return url;
        }

        function setLoading(loading) {
            catalog.setAttribute('aria-busy', loading ? 'true' : 'false');
            catalog.classList.toggle('opacity-60', loading);
            catalog.classList.toggle('pointer-events-none', loading);
        }

        function setError(message) {
            errorMessage.textContent = message;
        }

        function syncForm(url) {
            if (searchInput) {
                searchInput.value = url.searchParams.get('q') || '';
            }
            if (typeInput) {
                typeInput.value = url.searchParams.get('tipe') || '';
            }
        }

        function updateAddress(url, method) {
            var currentUrl = global.location.pathname + global.location.search + global.location.hash;
            var nextUrl = url.pathname + url.search + url.hash;
            if (currentUrl !== nextUrl) {
                global.history[method + 'State']({}, '', nextUrl);
            }
        }

        function navigateNormally(url) {
            global.location.assign(url.href);
        }

        function loadCatalog(value, options) {
            options = options || {};
            var url = catalogUrl(value);
            requestSequence += 1;
            var currentSequence = requestSequence;
            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();
            setLoading(true);
            setError('');

            fetch(url.href, {
                headers: {
                    Accept: 'text/html',
                    'X-Career-Fragment': 'catalog'
                },
                signal: activeController.signal
            }).then(function (response) {
                var vary = response.headers.get('Vary') || '';
                if (!response.ok || response.redirected || !response.headers.get('content-type') ||
                    response.headers.get('content-type').indexOf('text/html') === -1 ||
                    vary.toLowerCase().indexOf('x-career-fragment') === -1) {
                    throw new Error('Fragmen katalog tidak tersedia.');
                }

                return response.text();
            }).then(function (html) {
                if (currentSequence !== requestSequence) {
                    return;
                }
                if (html.indexOf('data-career-result-count') === -1) {
                    throw new Error('Respons katalog tidak valid.');
                }

                catalog.innerHTML = html;
                if (options.resetForm) {
                    if (searchInput) {
                        searchInput.value = '';
                    }
                    if (typeInput) {
                        typeInput.value = '';
                    }
                } else if (options.syncForm) {
                    syncForm(url);
                }
                if (options.historyMethod) {
                    updateAddress(url, options.historyMethod);
                }
                global.dispatchEvent(new CustomEvent('ewf:career-catalog-updated'));
                if (options.scrollToCatalog) {
                    doc.getElementById('daftar-lowongan').scrollIntoView({
                        behavior: global.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        block: 'start'
                    });
                }
            }).catch(function (error) {
                if (error.name === 'AbortError' || currentSequence !== requestSequence) {
                    return;
                }

                setError('Katalog belum dapat diperbarui. Memuat ulang halaman...');
                navigateNormally(url);
            }).finally(function () {
                if (currentSequence === requestSequence) {
                    setLoading(false);
                }
            });
        }

        function submitFilters() {
            loadCatalog(formUrl(), { historyMethod: 'push' });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            global.clearTimeout(debounceTimer);
            submitFilters();
        });

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                global.clearTimeout(debounceTimer);
                debounceTimer = global.setTimeout(submitFilters, 300);
            });
        }

        if (typeInput) {
            typeInput.addEventListener('change', function () {
                global.clearTimeout(debounceTimer);
                submitFilters();
            });
        }

        doc.addEventListener('click', function (event) {
            var resetLink = event.target.closest('[data-career-catalog-reset]');
            if (resetLink && !event.defaultPrevented) {
                event.preventDefault();
                global.clearTimeout(debounceTimer);
                loadCatalog(resetLink.href, { historyMethod: 'push', resetForm: true });
                return;
            }

            var link = event.target.closest('[data-career-catalog] a[href]');
            if (!link || event.defaultPrevented || event.button !== 0 ||
                event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            var url = catalogUrl(link.href);
            if (url.origin !== global.location.origin || !url.searchParams.has('page')) {
                return;
            }

            event.preventDefault();
            loadCatalog(url, { historyMethod: 'push', scrollToCatalog: true, syncForm: true });
        });

        global.addEventListener('popstate', function () {
            var url = catalogUrl(global.location.href);
            syncForm(url);
            loadCatalog(url, { syncForm: true });
        });
    }

    doc.addEventListener('DOMContentLoaded', initCatalog);
})(window, document);
