/* TunnelMikrotikBot UI helpers */
(function () {
    'use strict';

    var $ = function (selector, scope) {
        return (scope || document).querySelector(selector);
    };

    var $$ = function (selector, scope) {
        return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
    };

    function refreshIcons() {
        if (window.feather && typeof window.feather.replace === 'function') {
            window.feather.replace();
        }
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    /* ------------------------------------------------------------------
     * Copy to clipboard
     * ------------------------------------------------------------------ */
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', 'readonly');
            textarea.style.position = 'fixed';
            textarea.style.top = '-1000px';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
            } catch (error) {
                reject(error);
            } finally {
                document.body.removeChild(textarea);
            }
        });
    }

    function initCopyButtons() {
        $$('[data-copy-target], [data-copy-value]').forEach(function (button) {
            if (button.hasAttribute('data-copy-bound')) {
                return;
            }
            button.setAttribute('data-copy-bound', '1');

            var original = button.innerHTML;
            var originalLabel = button.getAttribute('data-copy-label') || null;

            button.addEventListener('click', function () {
                var target = button.hasAttribute('data-copy-target')
                    ? document.querySelector(button.getAttribute('data-copy-target'))
                    : null;
                var value = button.getAttribute('data-copy-value');

                if (!value && target) {
                    value = target.innerText || target.textContent || '';
                }

                if (!value) {
                    return;
                }

                copyText(value.trim()).then(function () {
                    if (originalLabel !== null) {
                        button.innerHTML = '<i data-feather="check"></i>' + escapeHtml(originalLabel);
                    } else {
                        button.innerHTML = '<i data-feather="check"></i>';
                    }
                    refreshIcons();
                    if (window.appToast) {
                        window.appToast('Disalin ke clipboard.', 'success', 'Berhasil');
                    }
                    window.setTimeout(function () {
                        button.innerHTML = original;
                        refreshIcons();
                    }, 1800);
                }).catch(function () {
                    if (originalLabel !== null) {
                        button.innerHTML = '<i data-feather="x"></i>' + escapeHtml(originalLabel);
                    } else {
                        button.innerHTML = '<i data-feather="x"></i>';
                    }
                    refreshIcons();
                    if (window.appToast) {
                        window.appToast('Gagal menyalin. Salin secara manual.', 'danger', 'Gagal');
                    }
                    window.setTimeout(function () {
                        button.innerHTML = original;
                        refreshIcons();
                    }, 1800);
                });
            });
        });
    }

    /* ------------------------------------------------------------------
     * Password visibility toggles
     * ------------------------------------------------------------------ */
    function initPasswordToggles() {
        $$('[data-toggle-password]').forEach(function (button) {
            if (button.hasAttribute('data-toggle-bound')) {
                return;
            }
            button.setAttribute('data-toggle-bound', '1');
            button.setAttribute('aria-pressed', 'false');

            button.addEventListener('click', function () {
                var target = document.querySelector(button.getAttribute('data-toggle-password'));
                if (!target) {
                    return;
                }

                var isPassword = target.getAttribute('type') === 'password';
                target.setAttribute('type', isPassword ? 'text' : 'password');
                button.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
                button.setAttribute('aria-pressed', isPassword ? 'true' : 'false');

                var icon = button.querySelector('i, svg');
                if (icon) {
                    var name = isPassword ? 'eye-off' : 'eye';
                    var holder = document.createElement('i');
                    holder.setAttribute('data-feather', name);
                    icon.parentNode.replaceChild(holder, icon);
                    refreshIcons();
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * Password strength meter
     * ------------------------------------------------------------------ */
    function scorePassword(value) {
        var score = 0;
        if (!value) {
            return 0;
        }
        if (value.length >= 8) score += 1;
        if (value.length >= 12) score += 1;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score += 1;
        if (/\d/.test(value)) score += 1;
        if (/[^A-Za-z0-9]/.test(value)) score += 1;
        return Math.min(score, 4);
    }

    function initPasswordStrength() {
        $$('[data-password-strength]').forEach(function (input) {
            var meter = document.querySelector(input.getAttribute('data-password-strength'));
            if (!meter) {
                return;
            }
            var bar = meter.querySelector('.progress-bar');
            var label = meter.querySelector('.app-strength-label');
            var levels = [
                { width: '0%', cls: 'bg-danger', text: 'Kosong' },
                { width: '25%', cls: 'bg-danger', text: 'Lemah' },
                { width: '50%', cls: 'bg-warning', text: 'Cukup' },
                { width: '75%', cls: 'bg-info', text: 'Kuat' },
                { width: '100%', cls: 'bg-success', text: 'Sangat kuat' }
            ];

            var update = function () {
                var level = levels[scorePassword(input.value)];
                if (bar) {
                    bar.style.width = level.width;
                    bar.className = 'progress-bar ' + level.cls;
                }
                if (label) {
                    label.textContent = level.text;
                }
            };

            input.addEventListener('input', update);
            update();
        });
    }

    /* ------------------------------------------------------------------
     * Character counters for textareas
     * ------------------------------------------------------------------ */
    function initCounters() {
        $$('textarea[data-maxlength]').forEach(function (textarea) {
            var counter = document.querySelector(textarea.getAttribute('data-maxlength'));
            if (!counter) {
                return;
            }

            var max = textarea.getAttribute('maxlength');
            var update = function () {
                counter.textContent = textarea.value.length + ' / ' + max;
            };
            textarea.addEventListener('input', update);
            update();
        });
    }

    /* ------------------------------------------------------------------
     * Client-side table filtering, chips and result counters
     * ------------------------------------------------------------------ */
    function applyTableFilter(config, term, status) {
        var table = document.querySelector(config.table);
        if (!table) {
            return;
        }

        var rows = $$('tbody tr', table).filter(function (row) {
            return !row.hasAttribute('data-filter-empty');
        });
        var visible = 0;

        rows.forEach(function (row) {
            var text = (row.getAttribute('data-filter-text') || row.textContent || '').toLowerCase();
            var rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            var matchesText = !term || text.indexOf(term) !== -1;
            var matchesStatus = !status || status === 'all' || rowStatus === status;
            var matches = matchesText && matchesStatus;
            row.style.display = matches ? '' : 'none';
            if (matches) {
                visible += 1;
            }
        });

        var emptyRow = table.querySelector('tr[data-filter-empty]');
        if (emptyRow) {
            var noData = rows.length === 0;
            emptyRow.style.display = visible === 0 && ! noData ? '' : 'none';
        }

        if (config.count) {
            $$(config.count).forEach(function (el) {
                el.textContent = visible;
            });
        }
    }

    function initTableFilters() {
        var states = {};

        var stateFor = function (tableSelector) {
            if (!states[tableSelector]) {
                states[tableSelector] = { term: '', status: 'all', count: null };
            }
            return states[tableSelector];
        };

        var run = function (tableSelector) {
            var state = stateFor(tableSelector);
            applyTableFilter({ table: tableSelector, count: state.count }, state.term, state.status);
        };

        $$('[data-table-filter]').forEach(function (input) {
            var tableSelector = input.getAttribute('data-table-filter');
            var table = document.querySelector(tableSelector);
            if (!table) {
                return;
            }

            var state = stateFor(tableSelector);
            state.count = input.getAttribute('data-filter-count') || state.count;

            input.addEventListener('input', function () {
                state.term = input.value.toLowerCase().trim();
                run(tableSelector);
            });
            run(tableSelector);
        });

        /* Table containers driven by chips (data-table-status-group) */
        $$('[data-table-status-group]').forEach(function (group) {
            var tableSelector = group.getAttribute('data-table-status-group');
            var table = document.querySelector(tableSelector);
            if (!table) {
                return;
            }

            var state = stateFor(tableSelector);
            state.count = group.getAttribute('data-filter-count') || state.count;

            group.addEventListener('click', function (event) {
                var chip = event.target.closest('[data-status-filter]');
                if (!chip) {
                    return;
                }

                event.preventDefault();
                $$('[data-status-filter]', group).forEach(function (item) {
                    var active = item === chip;
                    item.classList.toggle('active', active);
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                });

                state.status = chip.getAttribute('data-status-filter');
                run(tableSelector);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Confirm dialog using a shared Bootstrap modal when available
     * ------------------------------------------------------------------ */
    function ensureConfirmModal() {
        var modalEl = document.getElementById('appConfirmModal');
        if (modalEl) {
            return modalEl;
        }

        modalEl = document.createElement('div');
        modalEl.className = 'modal fade';
        modalEl.id = 'appConfirmModal';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.innerHTML = ''
            + '<div class="modal-dialog modal-dialog-centered modal-sm">'
            + '  <div class="modal-content">'
            + '    <div class="modal-header">'
            + '      <h5 class="modal-title">Konfirmasi</h5>'
            + '      <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>'
            + '    </div>'
            + '    <div class="modal-body"><p class="mb-0" data-confirm-message></p></div>'
            + '    <div class="modal-footer">'
            + '      <button class="btn btn-sm btn-secondary" type="button" data-bs-dismiss="modal">Batal</button>'
            + '      <button class="btn btn-sm btn-danger" type="button" data-confirm-accept>Ya, Lanjutkan</button>'
            + '    </div>'
            + '  </div>'
            + '</div>';
        document.body.appendChild(modalEl);
        return modalEl;
    }

    function initConfirmForms() {
        $$('form[data-confirm]').forEach(function (form) {
            if (form.hasAttribute('data-confirm-bound')) {
                return;
            }
            form.setAttribute('data-confirm-bound', '1');

            form.addEventListener('submit', function (event) {
                if (form.hasAttribute('data-confirm-approved')) {
                    form.removeAttribute('data-confirm-approved');
                    return;
                }

                var message = form.getAttribute('data-confirm');
                if (!message) {
                    return;
                }

                event.preventDefault();

                if (!window.bootstrap || !window.bootstrap.Modal) {
                    if (window.confirm(message)) {
                        form.setAttribute('data-confirm-approved', '1');
                        form.submit();
                    }
                    return;
                }

                var modalEl = ensureConfirmModal();
                $('[data-confirm-message]', modalEl).textContent = message;
                var accept = $('[data-confirm-accept]', modalEl);
                accept.textContent = form.getAttribute('data-confirm-ok') || 'Ya, Lanjutkan';

                var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                var handler = function () {
                    accept.removeEventListener('click', handler);
                    modal.hide();
                    form.setAttribute('data-confirm-approved', '1');
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                };
                accept.addEventListener('click', handler);
                modal.show();
            });
        });
    }

    /* ------------------------------------------------------------------
     * Toasts
     * ------------------------------------------------------------------ */
    function toastContainer() {
        var container = document.getElementById('appToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'appToastContainer';
            container.className = 'toast-container position-fixed top-0 end-0 p-3 app-toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    var TOAST_STYLES = {
        success: { icon: 'check-circle', color: 'text-success', label: 'Berhasil' },
        danger: { icon: 'alert-triangle', color: 'text-danger', label: 'Gagal' },
        warning: { icon: 'alert-circle', color: 'text-warning', label: 'Perhatian' },
        info: { icon: 'info', color: 'text-info', label: 'Informasi' },
        primary: { icon: 'info', color: 'text-primary', label: 'Informasi' }
    };

    window.appToast = function (message, type, title) {
        if (!window.bootstrap || !window.bootstrap.Toast) {
            return;
        }

        var style = TOAST_STYLES[type] || TOAST_STYLES.info;
        var container = toastContainer();
        var el = document.createElement('div');
        el.className = 'toast';
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-live', 'assertive');
        el.setAttribute('aria-atomic', 'true');
        el.setAttribute('data-bs-delay', '4500');
        el.innerHTML = ''
            + '<div class="toast-header">'
            + '  <i class="me-2 ' + style.color + '" data-feather="' + style.icon + '"></i>'
            + '  <strong class="me-auto">' + escapeHtml(title || style.label) + '</strong>'
            + '  <small class="text-gray-500">Baru saja</small>'
            + '  <button class="btn-close" type="button" data-bs-dismiss="toast" aria-label="Tutup"></button>'
            + '</div>'
            + '<div class="toast-body">' + escapeHtml(message) + '</div>';

        container.appendChild(el);
        refreshIcons();

        var toast = new window.bootstrap.Toast(el, { delay: 4500, autohide: true });
        el.addEventListener('hidden.bs.toast', function () {
            el.remove();
        });
        toast.show();
    };

    function initToasts() {
        if (!window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $$('.app-toast-container .toast').forEach(function (el) {
            var toast = new window.bootstrap.Toast(el, { autohide: true, delay: 6000 });
            toast.show();
            el.addEventListener('hidden.bs.toast', function () {
                el.remove();
            });
        });
    }

    /* ------------------------------------------------------------------
     * Submit button loading state (forms marked with data-loading)
     * ------------------------------------------------------------------ */
    function initLoadingForms() {
        $$('form[data-loading]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }
                var button = event.submitter || form.querySelector('button[type="submit"]');
                if (!button || button.disabled) {
                    return;
                }
                var label = button.getAttribute('data-loading-text') || 'Memproses...';
                button.setAttribute('data-original-html', button.innerHTML);
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + escapeHtml(label);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Global quick search suggestions in the top navbar
     * ------------------------------------------------------------------ */
    function initQuickSearch() {
        var form = $('[data-quick-search]');
        if (!form) {
            return;
        }

        var input = $('input[type="search"]', form);
        var results = $('[data-quick-search-results]', form);
        if (!input || !results) {
            return;
        }

        var links = Array.isArray(window.APP_QUICK_LINKS) ? window.APP_QUICK_LINKS : [];
        var activeIndex = -1;

        var items = function () {
            return $$('.dropdown-item', results);
        };

        var setActive = function (index) {
            var list = items();
            activeIndex = index;
            list.forEach(function (item, idx) {
                item.classList.toggle('active', idx === index);
            });
        };

        var render = function () {
            var term = input.value.trim();
            var lower = term.toLowerCase();
            var matches = links.filter(function (link) {
                return lower === '' || (link.label + ' ' + (link.keywords || '')).toLowerCase().indexOf(lower) !== -1;
            }).slice(0, 6);

            var html = '';
            if (matches.length > 0) {
                html += '<div class="dropdown-header">Menu &amp; halaman</div>';
                matches.forEach(function (link) {
                    html += '<a class="dropdown-item" href="' + escapeHtml(link.url) + '">'
                        + '<span class="icon-stack bg-primary-soft text-primary"><i data-feather="' + escapeHtml(link.icon || 'arrow-right') + '"></i></span>'
                        + '<span><span class="fw-500">' + escapeHtml(link.label) + '</span><small>' + escapeHtml(link.keywords || '') + '</small></span>'
                        + '</a>';
                });
            }
            if (term !== '') {
                html += '<div class="dropdown-divider"></div>';
                html += '<a class="dropdown-item" href="' + escapeHtml(form.getAttribute('action')) + '?q=' + encodeURIComponent(term) + '">'
                    + '<span class="icon-stack bg-success-soft text-success"><i data-feather="search"></i></span>'
                    + '<span><span class="fw-500">Cari &ldquo;' + escapeHtml(term) + '&rdquo;</span><small>Telusuri tunnel, invoice, dan pengguna</small></span>'
                    + '</a>';
            }
            if (html === '') {
                html = '<div class="app-search-empty">Ketik untuk mencari menu atau data.</div>';
            }

            results.innerHTML = html;
            refreshIcons();
            activeIndex = -1;
            results.classList.add('show');
        };

        var close = function () {
            results.classList.remove('show');
            activeIndex = -1;
        };

        input.addEventListener('focus', render);
        input.addEventListener('input', render);

        input.addEventListener('keydown', function (event) {
            var list = items();
            if (event.key === 'ArrowDown') {
                if (list.length === 0) return;
                event.preventDefault();
                setActive((activeIndex + 1) % list.length);
            } else if (event.key === 'ArrowUp') {
                if (list.length === 0) return;
                event.preventDefault();
                setActive((activeIndex - 1 + list.length) % list.length);
            } else if (event.key === 'Enter' && activeIndex >= 0 && list[activeIndex]) {
                event.preventDefault();
                window.location.href = list[activeIndex].getAttribute('href');
            } else if (event.key === 'Escape') {
                close();
                input.blur();
            }
        });

        form.addEventListener('submit', function (event) {
            if (input.value.trim() === '') {
                event.preventDefault();
                input.focus();
            }
        });

        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) {
                close();
            }
        });

        /* Press "/" anywhere to focus the quick search */
        document.addEventListener('keydown', function (event) {
            if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }
            var tag = (event.target.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target.isContentEditable) {
                return;
            }
            event.preventDefault();
            input.focus();
            input.select();
        });
    }

    /* ------------------------------------------------------------------
     * Live expiry countdown labels
     * ------------------------------------------------------------------ */
    function initExpiryCountdowns() {
        var nodes = $$('[data-expires-at]');
        if (nodes.length === 0) {
            return;
        }

        var render = function () {
            var now = Date.now();
            nodes.forEach(function (node) {
                var ts = Date.parse(node.getAttribute('data-expires-at'));
                if (isNaN(ts)) {
                    return;
                }
                var diff = ts - now;
                var day = 86400000;
                var text;

                if (diff <= 0) {
                    text = 'Kedaluwarsa ' + Math.max(1, Math.ceil(Math.abs(diff) / day)) + ' hari lalu';
                } else if (diff < day) {
                    var hours = Math.max(1, Math.floor(diff / 3600000));
                    text = 'Sisa ' + hours + ' jam';
                } else {
                    text = 'Sisa ' + Math.ceil(diff / day) + ' hari';
                }
                node.textContent = text;
            });
        };

        render();
        window.setInterval(render, 60000);
    }

    /* ------------------------------------------------------------------
     * Sidebar accordion persistence
     * ------------------------------------------------------------------ */
    function initSidebarMemory() {
        var accordion = document.getElementById('accordionSidenav');
        if (!accordion) {
            return;
        }

        var key = 'app|sidenav-open';
        var stored = [];
        try {
            stored = JSON.parse(window.localStorage.getItem(key) || '[]');
        } catch (e) {
            stored = [];
        }
        if (!Array.isArray(stored)) {
            stored = [];
        }

        /* Restore previously opened groups that are not active on this page */
        stored.forEach(function (id) {
            var panel = document.getElementById(id);
            if (!panel || panel.classList.contains('show')) {
                return;
            }
            var toggle = accordion.querySelector('[data-bs-target="#' + id + '"]');
            if (!toggle) {
                return;
            }
            panel.classList.add('show');
            toggle.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
        });

        var save = function () {
            var open = $$('.collapse.show', accordion).map(function (el) {
                return el.id;
            }).filter(function (id) {
                return id;
            });
            try {
                window.localStorage.setItem(key, JSON.stringify(open));
            } catch (e) {
                /* storage unavailable */
            }
        };

        accordion.addEventListener('shown.bs.collapse', save);
        accordion.addEventListener('hidden.bs.collapse', save);
    }

    /* ------------------------------------------------------------------
     * Bootstrap tooltips / popovers for dynamically rendered markup
     * ------------------------------------------------------------------ */
    function initTooltips() {
        if (!window.bootstrap || !window.bootstrap.Tooltip) {
            return;
        }
        $$('[data-bs-toggle="tooltip"]').forEach(function (el) {
            window.bootstrap.Tooltip.getOrCreateInstance(el);
        });
    }

    window.addEventListener('DOMContentLoaded', function () {
        initCopyButtons();
        initPasswordToggles();
        initPasswordStrength();
        initCounters();
        initTableFilters();
        initConfirmForms();
        initToasts();
        initLoadingForms();
        initQuickSearch();
        initExpiryCountdowns();
        initSidebarMemory();
        initTooltips();
        refreshIcons();
    });
})();
