/* =========================================================
   SMART ACADEMIC TIMETABLE MANAGEMENT SYSTEM
   Unified Core Scripts & Theme Manager
========================================================= */

// 1. Instant Theme Init (Run before DOM to avoid flicker)
(function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', savedTheme);
})();

// Function to update all Theme Toggle Buttons UI
function updateThemeUI(theme) {
    const isDark = theme === 'dark';
    document.querySelectorAll('#themeToggleBtn, .theme-toggle-btn').forEach(btn => {
        if (isDark) {
            btn.innerHTML = '<i class="bi bi-sun-fill me-1 text-warning"></i> Light Mode';
            btn.classList.remove('btn-outline-light');
            btn.classList.add('btn-warning', 'text-dark');
        } else {
            btn.innerHTML = '<i class="bi bi-moon-stars-fill me-1"></i> Dark Mode';
            btn.classList.remove('btn-warning', 'text-dark');
            btn.classList.add('btn-outline-secondary');
        }
    });
}

// Function to toggle between Dark and Light mode
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
    const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', nextTheme);
    localStorage.setItem('theme', nextTheme);
    updateThemeUI(nextTheme);
}

document.addEventListener('DOMContentLoaded', function() {
    // Sync current theme state to buttons
    const activeTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
    updateThemeUI(activeTheme);

    // Single click handler binding on all theme toggle buttons
    document.querySelectorAll('#themeToggleBtn, .theme-toggle-btn').forEach(btn => {
        btn.onclick = function(e) {
            e.preventDefault();
            toggleTheme();
        };
    });

    // 2. Mobile Sidebar Toggle
    const mobileToggle = document.getElementById('mobileSidebarToggle');
    const sidebars = document.querySelectorAll('.sidebar, #studentSidebar, #teacherSidebar');

    if (mobileToggle) {
        mobileToggle.onclick = function(e) {
            e.preventDefault();
            sidebars.forEach(sb => sb.classList.toggle('show'));
        };
    }

    // Close mobile sidebar when clicking outside or clicking any menu link
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 992) {
            sidebars.forEach(sb => {
                if (sb.classList.contains('show')) {
                    if (!sb.contains(e.target) && mobileToggle && !mobileToggle.contains(e.target)) {
                        sb.classList.remove('show');
                    }
                }
            });
        }
    });

    sidebars.forEach(sb => {
        sb.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    sb.classList.remove('show');
                }
            });
        });
    });

    // 3. Password Show/Hide Toggle Button
    const passwordInput = document.getElementById("password");
    const showPasswordCheckbox = document.getElementById("showPassword");
    if (passwordInput && showPasswordCheckbox) {
        showPasswordCheckbox.addEventListener("change", function() {
            passwordInput.type = this.checked ? "text" : "password";
        });
    }

    // 4. Auto dismiss alerts after 5 seconds (skip persistent alerts)
    setTimeout(function() {
        document.querySelectorAll('.alert-dismissible:not(.alert-persistent):not([data-persistent="true"])').forEach(alert => {
            try {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) bsAlert.close();
            } catch (err) {
                alert.style.display = 'none';
            }
        });
    }, 5000);

    // 5. Integrated Searchable Dropdowns (Bootstrap 5 native, no extra box above select)
    function initSearchableDropdown(select) {
        if (!select || select.dataset.searchAttached === 'true' || select.dataset.noSearch === 'true') {
            return;
        }
        if (select.multiple || select.options.length < 2) {
            return;
        }
        select.dataset.searchAttached = 'true';

        // Keep original <select> in DOM (visually hidden) so form submit & HTML5 required work
        select.style.position = 'absolute';
        select.style.width = '1px';
        select.style.height = '1px';
        select.style.opacity = '0';
        select.style.pointerEvents = 'none';
        select.style.margin = '0';
        select.style.padding = '0';
        select.tabIndex = -1;

        const wrapper = document.createElement('div');
        wrapper.className = 'dropdown smart-select-dropdown' + (select.closest('.input-group') ? ' flex-grow-1' : ' w-100');

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'form-select text-start text-truncate';
        toggleBtn.setAttribute('data-bs-toggle', 'dropdown');
        toggleBtn.setAttribute('data-bs-auto-close', 'outside');
        toggleBtn.setAttribute('aria-expanded', 'false');
        if (select.disabled) toggleBtn.disabled = true;

        const menu = document.createElement('div');
        menu.className = 'dropdown-menu w-100 p-2 shadow-sm';
        menu.style.minWidth = '220px';
        menu.style.zIndex = '1060';

        const searchWrap = document.createElement('div');
        searchWrap.className = 'mb-2';
        const searchInput = document.createElement('input');
        searchInput.type = 'search';
        searchInput.className = 'form-control form-control-sm';
        searchInput.placeholder = '🔍 Search...';
        searchInput.autocomplete = 'off';
        searchWrap.appendChild(searchInput);

        const listEl = document.createElement('div');
        listEl.className = 'smart-select-list';
        listEl.style.maxHeight = '230px';
        listEl.style.overflowY = 'auto';

        const emptyMsg = document.createElement('div');
        emptyMsg.className = 'text-muted small text-center py-2 d-none';
        emptyMsg.textContent = 'No matching options';

        menu.appendChild(searchWrap);
        menu.appendChild(listEl);
        menu.appendChild(emptyMsg);
        wrapper.appendChild(toggleBtn);
        wrapper.appendChild(menu);

        select.parentNode.insertBefore(wrapper, select.nextSibling);

        function syncButtonText() {
            const selectedOpt = select.options[select.selectedIndex];
            toggleBtn.textContent = selectedOpt ? selectedOpt.textContent.trim() : '-- Select --';
        }

        function buildOptions(filterText) {
            const q = (filterText || '').trim().toLowerCase();
            listEl.innerHTML = '';
            let visibleCount = 0;

            Array.from(select.options).forEach(function(opt) {
                if (opt.hidden && opt.style.display === 'none' && q === '') return;
                const label = opt.textContent.trim();
                if (q !== '' && !label.toLowerCase().includes(q)) {
                    return;
                }
                visibleCount++;
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'dropdown-item rounded text-wrap py-1 px-2 small' + (opt.selected ? ' active' : '');
                if (opt.disabled) item.disabled = true;
                item.textContent = label;
                item.addEventListener('click', function() {
                    select.value = opt.value;
                    syncButtonText();
                    buildOptions(searchInput.value);
                    const dd = bootstrap.Dropdown.getOrCreateInstance(toggleBtn);
                    dd.hide();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });
                listEl.appendChild(item);
            });

            emptyMsg.classList.toggle('d-none', visibleCount > 0);
        }

        syncButtonText();
        buildOptions('');

        // Keep synced if select value changes programmatically
        select.addEventListener('change', function() {
            syncButtonText();
            buildOptions(searchInput.value);
        });

        searchInput.addEventListener('input', function() {
            buildOptions(this.value);
        });

        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const firstItem = listEl.querySelector('.dropdown-item:not(:disabled)');
                if (firstItem) firstItem.click();
            }
        });

        toggleBtn.addEventListener('shown.bs.dropdown', function() {
            searchInput.value = '';
            buildOptions('');
            setTimeout(() => searchInput.focus(), 10);
        });
    }

    document.querySelectorAll('select.form-select, select.form-control').forEach(initSearchableDropdown);

    // 6. Universal Table Search & Auto-Pagination
    function setupTablePagination(table, searchInput) {
        if (!table || table.dataset.paginatedInit === 'true') return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const allRows = Array.from(tbody.querySelectorAll('tr'));
        // Skip empty-state single-row tables unless searchInput is attached
        if (allRows.length <= 12 && !searchInput) return;

        table.dataset.paginatedInit = 'true';
        const PER_PAGE = 12;
        let currentPage = 1;
        let filteredRows = allRows.slice();

        // Create pagination footer bar
        const container = table.closest('.table-responsive') || table.parentNode;
        const pagBar = document.createElement('div');
        pagBar.className = 'd-flex justify-content-between align-items-center px-3 py-2 border-top flex-wrap gap-2 no-print smart-pagination-bar';
        pagBar.style.cssText = 'position: sticky; bottom: 0; background: var(--bs-body-bg, #fff); z-index: 5;';

        const infoEl = document.createElement('small');
        infoEl.className = 'text-muted';
        const nav = document.createElement('nav');
        const ul = document.createElement('ul');
        ul.className = 'pagination pagination-sm mb-0';
        nav.appendChild(ul);
        pagBar.appendChild(infoEl);
        pagBar.appendChild(nav);

        if (container && container.parentNode) {
            container.parentNode.insertBefore(pagBar, container.nextSibling);
        }

        function renderPage() {
            const total = filteredRows.length;
            const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
            if (currentPage > totalPages) currentPage = totalPages;
            const start = (currentPage - 1) * PER_PAGE;
            const end = start + PER_PAGE;

            allRows.forEach(r => { r.style.display = 'none'; });
            filteredRows.forEach((r, idx) => {
                r.style.display = (idx >= start && idx < end) ? '' : 'none';
            });

            infoEl.textContent = total > 0
                ? `Showing ${start + 1}–${Math.min(end, total)} of ${total} records`
                : 'No matching records found';

            ul.innerHTML = '';
            if (totalPages <= 1) {
                pagBar.style.display = total > 0 ? 'flex' : 'flex';
                return;
            }

            const makeBtn = (label, page, active, disabled) => {
                const li = document.createElement('li');
                li.className = 'page-item' + (active ? ' active' : '') + (disabled ? ' disabled' : '');
                const a = document.createElement('a');
                a.className = 'page-link';
                a.href = '#';
                a.innerHTML = label;
                a.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (!disabled) {
                        currentPage = page;
                        renderPage();
                    }
                });
                li.appendChild(a);
                return li;
            };

            ul.appendChild(makeBtn('&laquo;', currentPage - 1, false, currentPage === 1));
            for (let p = 1; p <= totalPages; p++) {
                if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - currentPage) > 1) {
                    if (p === 3 || p === totalPages - 2) {
                        const li = document.createElement('li');
                        li.className = 'page-item disabled';
                        li.innerHTML = '<span class="page-link">…</span>';
                        ul.appendChild(li);
                    }
                    continue;
                }
                ul.appendChild(makeBtn(p, p, p === currentPage, false));
            }
            ul.appendChild(makeBtn('&raquo;', currentPage + 1, false, currentPage === totalPages));
        }

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const q = this.value.trim().toLowerCase();
                filteredRows = allRows.filter(row => row.textContent.toLowerCase().includes(q));
                currentPage = 1;
                renderPage();
            });
        }

        renderPage();
    }

    // Bind explicit .table-search-input elements
    document.querySelectorAll('.table-search-input[data-table]').forEach(function(input) {
        const table = document.getElementById(input.dataset.table);
        if (table) {
            setupTablePagination(table, input);
        }
    });

    // Auto-paginate any remaining large data tables (skip timetable grids and custom-paginated tables)
    document.querySelectorAll('table.table').forEach(function(table) {
        if (
            table.id === 'teacherAccountsTable' ||
            table.id === 'resultsTable' ||
            table.classList.contains('timetable-table') ||
            table.classList.contains('no-paginate') ||
            table.closest('#print-area') ||
            table.closest('#printableArea')
        ) {
            return;
        }
        setupTablePagination(table, null);
    });
});
