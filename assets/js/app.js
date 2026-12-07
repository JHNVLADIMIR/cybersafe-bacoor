/**
 * Shared CIRS UI interactions: theme persistence, form validation, confirmations,
 * upload preview, loading state, and responsive navigation.
 */
(() => {
    'use strict';
    const root = document.documentElement;
    const savedTheme = localStorage.getItem('cirs-theme');
    if (savedTheme === 'dark') root.dataset.theme = 'dark';

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('cirs-theme', root.dataset.theme);
        });
    });

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
    });

    document.querySelectorAll('.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                const button = form.querySelector('button[type="submit"]');
                if (button) {
                    button.disabled = true;
                    button.dataset.originalText = button.innerHTML;
                    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Working...';
                }
            }
            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('input');
            input.type = input.type === 'password' ? 'text' : 'password';
            button.setAttribute('aria-label', input.type === 'password' ? 'Show password' : 'Hide password');
            button.innerHTML = `<i class="bi bi-eye${input.type === 'password' ? '' : '-slash'}"></i>`;
        });
    });

    document.querySelectorAll('[data-password-strength]').forEach((input) => {
        const container = input.closest('.form-floating').nextElementSibling;
        const bar = container.querySelector('[data-password-strength-bar]');
        const label = container.querySelector('[data-password-strength-label]');
        const updateStrength = () => {
            const password = input.value;
            const score = [
                password.length >= 12,
                /[a-z]/.test(password),
                /[A-Z]/.test(password),
                /\d/.test(password),
                /[^A-Za-z0-9]/.test(password),
            ].filter(Boolean).length;
            const text = password.length === 0
                ? 'Use 12 or more characters with a mix of character types.'
                : score < 3 ? 'Weak password' : score < 4 ? 'Fair password' : score < 5 ? 'Good password' : 'Strong password';
            const color = score < 3 ? '#ef4444' : score < 4 ? '#f59e0b' : '#10b981';
            bar.style.width = `${score * 20}%`;
            bar.style.backgroundColor = color;
            label.textContent = text;
            container.setAttribute('aria-valuenow', String(score));
        };
        container.setAttribute('role', 'meter');
        container.setAttribute('aria-valuemin', '0');
        container.setAttribute('aria-valuemax', '5');
        container.setAttribute('aria-label', 'Password strength');
        input.addEventListener('input', updateStrength);
        updateStrength();
    });

    document.querySelectorAll('[data-confirm]').forEach((button) => {
        button.addEventListener('click', async (event) => {
            if (typeof Swal === 'undefined') return;
            event.preventDefault();
            const result = await Swal.fire({
                title: button.dataset.confirmTitle || 'Are you sure?',
                text: button.dataset.confirm,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                confirmButtonText: button.dataset.confirmAction || 'Continue',
            });
            if (result.isConfirmed) button.closest('form').submit();
        });
    });

    document.querySelectorAll('select[name="status"]').forEach((select) => {
        const form = select.closest('form');
        if (!form) return;
        form.addEventListener('submit', async (event) => {
            if (!['suspended', 'rejected'].includes(select.value) || typeof Swal === 'undefined') return;
            event.preventDefault();
            const result = await Swal.fire({
                title: select.value === 'suspended' ? 'Suspend this account?' : 'Reject this account?',
                text: 'This account will no longer be able to sign in.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: select.value === 'suspended' ? 'Suspend account' : 'Reject account',
            });
            if (result.isConfirmed) form.submit();
        });
    });

    document.querySelectorAll('.toast').forEach((element) => bootstrap.Toast.getOrCreateInstance(element).show());

    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const zone = input.closest('[data-upload-zone]');
        if (!zone) return;
        const list = zone.querySelector('[data-file-list]');
        const feedback = zone.querySelector('[data-file-error]');
        const renderFiles = () => {
            list.replaceChildren();
            feedback.textContent = '';
            const allowed = ['image/jpeg', 'image/png', 'application/pdf'];
            const maxBytes = 5 * 1024 * 1024;
            let hasErrors = input.files.length > 5;
            if (hasErrors) feedback.textContent = 'Select no more than five evidence files.';
            Array.from(input.files || []).forEach((file) => {
                if (!allowed.includes(file.type) || file.size > maxBytes) {
                    hasErrors = true;
                    feedback.textContent = `${file.name}: select JPG, PNG, or PDF files no larger than 5 MB each.`;
                    return;
                }
                const item = document.createElement('li');
                item.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} MB`;
                list.append(item);
            });
            input.setCustomValidity(hasErrors ? 'One or more files are not allowed.' : '');
        };
        input.addEventListener('change', renderFiles);
        zone.addEventListener('dragover', (event) => { event.preventDefault(); zone.classList.add('dragover'); });
        zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
        zone.addEventListener('drop', (event) => {
            event.preventDefault();
            zone.classList.remove('dragover');
            if (event.dataTransfer.files.length) {
                input.files = event.dataTransfer.files;
                renderFiles();
            }
        });
    });

    const tablePages = new WeakMap();
    const updateTableFilters = (selector, resetPage) => {
        const table = document.querySelector(selector);
        if (!table) return;
        const search = document.querySelector(`[data-table-search="${selector}"]`);
        const status = document.querySelector(`[data-status-filter="${selector}"]`);
        const query = search ? search.value.toLocaleLowerCase() : '';
        const selectedStatus = status ? status.value : '';
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        const state = tablePages.get(table) || { page: 0, pageSize: 10, pagination: null };
        if (resetPage) state.page = 0;
        const matchingRows = rows.filter((row) => {
            const matchesSearch = row.textContent.toLocaleLowerCase().includes(query);
            const matchesStatus = selectedStatus === '' || row.dataset.status === selectedStatus;
            return matchesSearch && matchesStatus;
        });
        const pageCount = Math.max(1, Math.ceil(matchingRows.length / state.pageSize));
        state.page = Math.min(state.page, pageCount - 1);
        const start = state.page * state.pageSize;
        rows.forEach((row) => {
            const matchIndex = matchingRows.indexOf(row);
            row.hidden = matchIndex < 0 || matchIndex < start || matchIndex >= start + state.pageSize;
        });
        if (rows.length > state.pageSize) {
            if (!state.pagination) {
                state.pagination = document.createElement('div');
                state.pagination.className = 'table-pagination';
                state.pagination.setAttribute('aria-label', 'Table pagination');
                const container = table.closest('.table-responsive');
                if (container) container.after(state.pagination);
            }
            const first = matchingRows.length ? start + 1 : 0;
            const last = Math.min(start + state.pageSize, matchingRows.length);
            state.pagination.replaceChildren();
            const summary = document.createElement('span');
            summary.textContent = `Showing ${first}–${last} of ${matchingRows.length}`;
            const previous = document.createElement('button');
            previous.type = 'button';
            previous.className = 'btn btn-sm btn-outline-secondary';
            previous.textContent = 'Previous';
            previous.disabled = state.page === 0;
            previous.addEventListener('click', () => {
                state.page -= 1;
                updateTableFilters(selector, false);
            });
            const next = document.createElement('button');
            next.type = 'button';
            next.className = 'btn btn-sm btn-outline-secondary';
            next.textContent = 'Next';
            next.disabled = state.page >= pageCount - 1;
            next.addEventListener('click', () => {
                state.page += 1;
                updateTableFilters(selector, false);
            });
            state.pagination.append(summary, previous, next);
        }
        tablePages.set(table, state);
    };

    document.querySelectorAll('.table').forEach((table, index) => {
        if (table.querySelectorAll('tbody tr').length > 10) {
            if (!table.id) table.id = `cirs-table-${index + 1}`;
            updateTableFilters(`#${table.id}`, false);
        }
    });

    document.querySelectorAll('[data-table-search]').forEach((input) => {
        input.addEventListener('input', () => updateTableFilters(input.dataset.tableSearch, true));
    });

    document.querySelectorAll('[data-status-filter]').forEach((select) => {
        select.addEventListener('change', () => updateTableFilters(select.dataset.statusFilter, true));
    });
})();
