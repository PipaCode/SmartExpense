/* =====================================================================
   SmartExpense — Interactividade global
   ===================================================================== */

(function () {
    'use strict';

    const SE = {
        baseUrl: document.body.dataset.baseUrl || '',
        // ---------------------------------------------------------------
        // Gestão de tema (claro / escuro)
        // ---------------------------------------------------------------
        theme: {
            init() {
                const saved = localStorage.getItem('se-theme');
                const preferred = saved || document.body.dataset.defaultTheme || 'light';
                document.documentElement.setAttribute('data-theme', preferred);
            },
            toggle() {
                const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', current);
                localStorage.setItem('se-theme', current);
            }
        },

        // ---------------------------------------------------------------
        // Menu lateral
        // ---------------------------------------------------------------
        sidebar: {
            init() {
                const toggle = document.querySelector('.topbar__toggle');
                const backdrop = document.querySelector('.overlay-backdrop');
                if (toggle) {
                    toggle.addEventListener('click', () => {
                        document.querySelector('.app').classList.toggle('sidebar-open');
                        if (backdrop) backdrop.classList.toggle('show');
                    });
                }
                if (backdrop) {
                    backdrop.addEventListener('click', () => {
                        document.querySelector('.app').classList.remove('sidebar-open');
                        backdrop.classList.remove('show');
                    });
                }
            }
        },

        // ---------------------------------------------------------------
        // Dropdowns e modais
        // ---------------------------------------------------------------
        ui: {
            init() {
                document.addEventListener('click', (e) => {
                    const trigger = e.target.closest('[data-dropdown]');
                    document.querySelectorAll('.dropdown.open').forEach((d) => {
                        if (!trigger || d !== trigger.closest('.dropdown')) d.classList.remove('open');
                    });
                    if (trigger) {
                        e.preventDefault();
                        trigger.closest('.dropdown').classList.toggle('open');
                    }
                });

                document.querySelectorAll('[data-modal-open]').forEach((btn) => {
                    btn.addEventListener('click', () => SE.ui.openModal(btn.dataset.modalOpen));
                });
                document.querySelectorAll('[data-modal-close]').forEach((btn) => {
                    btn.addEventListener('click', () => SE.ui.closeModal(btn.closest('.modal-overlay')));
                });
                document.querySelectorAll('.modal-overlay').forEach((overlay) => {
                    overlay.addEventListener('click', (e) => {
                        if (e.target === overlay) SE.ui.closeModal(overlay);
                    });
                });

                document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
                    btn.addEventListener('click', () => SE.theme.toggle());
                });
            },
            openModal(id) {
                const el = document.getElementById(id);
                if (el) el.classList.add('open');
            },
            closeModal(el) {
                if (el) el.classList.remove('open');
            }
        },

        // ---------------------------------------------------------------
        // Validação de formulários em tempo real
        // ---------------------------------------------------------------
        forms: {
            init() {
                // Mostrar/ocultar palavra-passe
                document.querySelectorAll('[data-toggle-password]').forEach((icon) => {
                    icon.addEventListener('click', () => {
                        const input = document.querySelector(icon.dataset.togglePassword);
                        if (!input) return;
                        const show = input.type === 'password';
                        input.type = show ? 'text' : 'password';
                        icon.classList.toggle('fa-eye', !show);
                        icon.classList.toggle('fa-eye-slash', show);
                    });
                });

                // Confirmação com SweetAlert2
                document.querySelectorAll('form[data-confirm]').forEach((form) => {
                    form.addEventListener('submit', (e) => {
                        if (form.dataset.confirmed === '1') return;
                        e.preventDefault();
                        SE.confirm(form.dataset.confirm).then((ok) => {
                            if (ok) {
                                form.dataset.confirmed = '1';
                                form.submit();
                            }
                        });
                    });
                });

                // Validação progressiva
                document.querySelectorAll('form[data-validate]').forEach((form) => {
                    form.addEventListener('submit', (e) => {
                        let valid = true;
                        form.querySelectorAll('[required]').forEach((input) => {
                            const ok = input.value.trim() !== '';
                            input.classList.toggle('is-invalid', !ok);
                            if (!ok) valid = false;
                        });
                        form.querySelectorAll('input[type="email"]').forEach((input) => {
                            if (input.value && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(input.value)) {
                                input.classList.add('is-invalid');
                                valid = false;
                            }
                        });
                        if (!valid) e.preventDefault();
                    });
                });

                // Preenchimento de subcategorias dependente da categoria
                document.querySelectorAll('[data-subcategories-target]').forEach((select) => {
                    select.addEventListener('change', () => {
                        const target = document.querySelector(select.dataset.subcategoriesTarget);
                        if (!target) return;
                        fetch(SE.baseUrl + '/api/subcategories?category_id=' + encodeURIComponent(select.value), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        })
                            .then((r) => r.json())
                            .then((data) => {
                                target.innerHTML = '<option value="">— Sem subcategoria —</option>';
                                (data.data || []).forEach((s) => {
                                    const opt = document.createElement('option');
                                    opt.value = s.id;
                                    opt.textContent = s.name;
                                    if (String(s.id) === target.dataset.selected) opt.selected = true;
                                    target.appendChild(opt);
                                });
                            });
                    });
                });
            }
        },

        // ---------------------------------------------------------------
        // Tabelas: pesquisa, ordenação e paginação no cliente
        // ---------------------------------------------------------------
        tables: {
            init() {
                document.querySelectorAll('.js-table').forEach((table) => {
                    const searchSelector = table.dataset.search;
                    const searchInput = searchSelector ? document.querySelector(searchSelector) : null;
                    const tbody = table.querySelector('tbody');
                    const rows = Array.from(tbody.querySelectorAll('tr')).filter((r) => !r.classList.contains('no-filter'));
                    if (!rows.length) return;

                    if (searchInput) {
                        searchInput.addEventListener('input', () => {
                            const term = searchInput.value.toLowerCase();
                            rows.forEach((row) => {
                                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
                            });
                        });
                    }

                    table.querySelectorAll('th[data-sort]').forEach((th, index) => {
                        th.style.cursor = 'pointer';
                        let asc = true;
                        th.addEventListener('click', () => {
                            const col = Number(th.dataset.sort ?? index);
                            const sorted = rows.slice().sort((a, b) => {
                                const av = a.children[col]?.textContent.trim() || '';
                                const bv = b.children[col]?.textContent.trim() || '';
                                const an = parseFloat(av.replace(/[^\d.-]/g, ''));
                                const bn = parseFloat(bv.replace(/[^\d.-]/g, ''));
                                if (!isNaN(an) && !isNaN(bn)) return asc ? an - bn : bn - an;
                                return asc ? av.localeCompare(bv) : bv.localeCompare(av);
                            });
                            asc = !asc;
                            sorted.forEach((row) => tbody.appendChild(row));
                        });
                    });
                });
            }
        },

        // ---------------------------------------------------------------
        // Notificações (actualização periódica)
        // ---------------------------------------------------------------
        notifications: {
            init() {
                const badge = document.querySelector('[data-notif-badge]');
                if (!badge) return;
                this.refresh();
                setInterval(() => this.refresh(), 45000);
            },
            refresh() {
                fetch(SE.baseUrl + '/api/notifications/unread', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                    .then((r) => (r.ok ? r.json() : null))
                    .then((data) => {
                        if (!data) return;
                        const badge = document.querySelector('[data-notif-badge]');
                        if (data.count > 0) {
                            badge.textContent = data.count > 9 ? '9+' : data.count;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    })
                    .catch(() => {});
            }
        },

        // ---------------------------------------------------------------
        // Gráficos com Chart.js
        // ---------------------------------------------------------------
        chartTheme() {
            const dark = document.documentElement.getAttribute('data-theme') === 'dark';
            return {
                text: dark ? '#94A3B8' : '#64748B',
                grid: dark ? 'rgba(148,163,184,.12)' : 'rgba(148,163,184,.22)',
                palette: ['#2563EB', '#16A34A', '#F59E0B', '#DC2626', '#7C3AED', '#0891B2', '#DB2777', '#0EA5E9', '#64748B', '#0F766E']
            };
        }
    };

    // -------------------------------------------------------------------
    // Helpers globais
    // -------------------------------------------------------------------
    SE.toast = function (icon, title) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true, position: 'top-end', icon: icon, title: title,
                showConfirmButton: false, timer: 3200, timerProgressBar: true
            });
        }
    };

    SE.confirm = function (message, title) {
        if (typeof Swal === 'undefined') {
            return Promise.resolve(window.confirm(message));
        }
        return Swal.fire({
            title: title || 'Tem a certeza?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#64748B',
            reverseButtons: true
        }).then((result) => result.isConfirmed);
    };

    SE.formatMoney = function (value) {
        const n = Number(value) || 0;
        return 'Kz ' + n.toLocaleString('pt-AO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    window.SmartExpense = SE;

    document.addEventListener('DOMContentLoaded', () => {
        SE.theme.init();
        SE.sidebar.init();
        SE.ui.init();
        SE.forms.init();
        SE.tables.init();
        SE.notifications.init();

        // Mensagens flash -> toasts
        const flashSuccess = document.body.dataset.flashSuccess;
        const flashError = document.body.dataset.flashError;
        if (flashSuccess) SE.toast('success', flashSuccess);
        if (flashError) SE.toast('error', flashError);
    });
})();
