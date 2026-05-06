@extends('filament-panels::resources.pages.list-records')

@push('styles')
<style>
body[data-panel-id="admin"] {
    background-color: #f7f8fc;
    color: #0f172a;
}

body[data-panel-id="admin"] .fi-main,
body[data-panel-id="admin"] .fi-simple-layout {
    background-color: transparent;
}

body[data-panel-id="admin"] .fi-ta-header {
    position: sticky;
    top: 0;
    z-index: 35;
    background-color: var(--fi-color-surface, #ffffff);
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.75);
    border-bottom: 1px solid rgba(0, 0, 0, 0.75);
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
    margin-bottom: 0.5rem;
}

.product-display-settings {
    background: #ffffff;
    border: 1px solid rgba(0, 0, 0, 0.15);
    border-radius: 8px;
    padding: 1rem 1.5rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 2rem;
    flex-wrap: wrap;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.product-display-settings .setting-group {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.product-display-settings label {
    font-size: 0.875rem;
    font-weight: 600;
    color: #0f172a;
    margin: 0;
}

.product-display-settings select {
    padding: 0.5rem 2rem 0.5rem 0.75rem;
    border: 1px solid rgba(0, 0, 0, 0.2);
    border-radius: 6px;
    background-color: #fff;
    font-size: 0.875rem;
    color: #0f172a;
    cursor: pointer;
    transition: all 0.2s;
}

.product-display-settings select:hover {
    border-color: rgba(0, 0, 0, 0.4);
}

.product-display-settings select:focus {
    outline: none;
    border-color: var(--theme-btn-primary, #f59e0b);
    box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
}

.product-display-settings .toggle-switch {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
}

.product-display-settings .toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.product-display-settings .toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #cbd5e1;
    transition: 0.3s;
    border-radius: 24px;
}

.product-display-settings .toggle-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: 0.3s;
    border-radius: 50%;
}

.product-display-settings input:checked + .toggle-slider {
    background-color: var(--theme-btn-primary, #f59e0b);
}

.product-display-settings input:checked + .toggle-slider:before {
    transform: translateX(20px);
}

body[data-panel-id="admin"] .fi-ta-table {
    margin-top: 0.75rem;
}

body[data-panel-id="admin"] .fi-ta-table thead tr {
    position: sticky;
    top: var(--admin-table-header-offset, 4.5rem);
    z-index: 34;
    background-color: var(--fi-color-surface, #ffffff);
    box-shadow: 0 1px 0 rgba(0, 0, 0, 0.5);
}

body[data-panel-id="admin"] .fi-ta-table thead th {
    background-color: #f0f4ff;
    color: #0f172a;
    font-weight: 600;
    border-bottom: 1px solid rgba(0, 0, 0, 0.5);
}

body[data-panel-id="admin"] .fi-ta-table tbody tr {
    background-color: #ffffff;
    border-bottom: 1px solid rgba(0, 0, 0, 0.5);
    transition: background-color 0.15s ease;
    height: 120px !important;
    max-height: 120px !important;
}

body[data-panel-id="admin"] .fi-ta-table tbody td {
    vertical-align: middle !important;
    height: 120px !important;
    max-height: 120px !important;
    overflow: hidden !important;
}

body[data-panel-id="admin"] .fi-table-cell-main-image,
body[data-panel-id="admin"] .fi-table-cell-main-image .fi-ta-col-wrp {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}

body[data-panel-id="admin"] .fi-table-cell-main-image img,
body[data-panel-id="admin"] .fi-ta-image-item img {
    object-fit: contain !important;
    object-position: center center !important;
    border-radius: 4px !important;
}

body[data-panel-id="admin"] .fi-ta-table tbody tr:nth-child(even) {
    background-color: #f6f8ff;
}

body[data-panel-id="admin"] .fi-ta-table tbody tr:hover {
    background-color: #e9efff;
}

body[data-panel-id="admin"] .fi-ta-table tbody td {
    color: #0f172a;
    padding-left: 1rem !important;
    padding-right: 1rem !important;
}
.fi-ta-table tbody tr td {
    padding-right: 1rem !important;
}
body[data-panel-id="admin"] .fi-section,
body[data-panel-id="admin"] .fi-panel,
body[data-panel-id="admin"] .fi-card,
body[data-panel-id="admin"] .fi-simple-layout > div {
    background-color: #ffffff;
    border: 1px solid rgba(0, 0, 0, 0.75);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.7);
}

body[data-panel-id="admin"] .fi-input,
body[data-panel-id="admin"] .fi-select-input,
body[data-panel-id="admin"] .fi-textarea,
body[data-panel-id="admin"] .fi-rich-editor .ql-container.ql-snow,
body[data-panel-id="admin"] .fi-rich-editor .ql-toolbar.ql-snow,
body[data-panel-id="admin"] .fi-dropzone {
    background-color: #ffffff;
    border-color: rgba(0, 0, 0, 0.75) !important;
    color: #0f172a;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.6);
}

body[data-panel-id="admin"] .copy-name-icon {
    color: #b45309;
    opacity: 0.85;
}

body[data-panel-id="admin"] .copy-name-icon:hover {
    background-color: rgba(180, 83, 9, 0.12);
    color: #92400e;
}

body[data-panel-id="admin"] .fi-table-cell-name {
    padding-left: 1.5rem;
}

body[data-panel-id="admin"] .fi-input::placeholder,
body[data-panel-id="admin"] .fi-select-input::placeholder,
body[data-panel-id="admin"] .fi-textarea::placeholder {
    color: rgba(15, 23, 42, 0.55);
}

body[data-panel-id="admin"] .fi-ta-table tbody tr .fi-badge {
    border-radius: 9999px;
    font-weight: 600;
}

body[data-panel-id="admin"] .fi-checkbox-input {
    border: 1px solid #000 !important;
    box-shadow: none !important;
    outline: none !important;
}

body[data-panel-id="admin"] .fi-table > div > div:first-child {
    border: 1px solid #000 !important;
    border-radius: 6px;
}

body[data-panel-id="admin"] .fi-table > div > div:first-child .px-3.py-4 {
    border: 1px solid #000 !important;
    border-radius: 4px;
}

.ring-gray-950\/10 {
    --tw-ring-color: rgb(9 9 11) !important;
}

@media (prefers-color-scheme: dark) {
    body[data-panel-id="admin"] {
        background-color: #111827;
        color: #e5e7eb;
    }

    body[data-panel-id="admin"] .fi-section,
    body[data-panel-id="admin"] .fi-panel,
    body[data-panel-id="admin"] .fi-card,
    body[data-panel-id="admin"] .fi-simple-layout > div {
        background-color: #1f2937;
        border-color: rgba(148, 163, 184, 0.15);
        box-shadow: 0 6px 24px rgba(0, 0, 0, 0.35);
    }

    .product-display-settings {
        background: #1f2937;
        border-color: rgba(148, 163, 184, 0.15);
    }

    .product-display-settings label {
        color: #e5e7eb;
    }

    .product-display-settings select {
        background-color: #374151;
        border-color: rgba(148, 163, 184, 0.2);
        color: #e5e7eb;
    }
}

.fi-ta-search-field {
    position: relative;
}

.fi-ta-search-field::after {
    content: 'Enter для поиска';
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 11px;
    color: #9ca3af;
    pointer-events: none;
    background: #f3f4f6;
    padding: 2px 6px;
    border-radius: 4px;
    opacity: 0;
    transition: opacity 0.2s;
}

.fi-ta-search-field:focus-within::after {
    opacity: 1;
}

body.dark .fi-ta-search-field::after {
    background: #374151;
    color: #9ca3af;
}
</style>
@endpush

@section('content')
    @parent
@endsection

@push('scripts')
<script>
/**
 * Keeps the "Открыть действия" bulk actions button always visible.
 *
 * Root cause: Filament wraps the bulk actions dropdown in x-show="selectedTableRecords.length".
 * After any action completes, Alpine evaluates the condition and hides the button
 * when selectedTableRecords becomes empty. We attach a MutationObserver to the
 * table toolbar and immediately remove any inline "display: none" that Alpine applies
 * to [x-show] children. Alpine won't re-evaluate the directive again until reactive
 * data changes, so this does not cause an infinite loop.
 */
(function() {
    if (!/^\/admin\/old-products\/?$/.test(window.location.pathname)) return;

    let toolbarObserver = null;

    function keepBulkActionsVisible() {
        const toolbar = document.querySelector('.fi-ta-header-toolbar');
        if (!toolbar) return;
        toolbar.querySelectorAll('[x-show]').forEach(function(el) {
            if (el.style.display === 'none') {
                el.style.removeProperty('display');
            }
        });
    }

    function attachToolbarObserver() {
        if (toolbarObserver) {
            toolbarObserver.disconnect();
            toolbarObserver = null;
        }
        const toolbar = document.querySelector('.fi-ta-header-toolbar');
        if (!toolbar) {
            setTimeout(attachToolbarObserver, 200);
            return;
        }
        toolbarObserver = new MutationObserver(keepBulkActionsVisible);
        toolbarObserver.observe(toolbar, { attributes: true, subtree: true, attributeFilter: ['style'] });
        keepBulkActionsVisible();
    }

    function init() {
        attachToolbarObserver();
        setTimeout(attachToolbarObserver, 150);
        setTimeout(attachToolbarObserver, 500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    document.addEventListener('livewire:navigated', init);
    document.addEventListener('livewire:initialized', init);

    if (window.Livewire) {
        try {
            window.Livewire.hook('commit', function(payload) {
                payload.succeed(function() {
                    setTimeout(keepBulkActionsVisible, 50);
                    setTimeout(keepBulkActionsVisible, 200);
                });
            });
        } catch(e) {}
    }
})();
</script>
<script>
(function() {
    const currentPath = '/admin/old-products';
    const referer = document.referrer || '';
    const isFromSamePage = referer.includes(currentPath);
    
    let navType = 'navigate';
    if (window.performance && window.performance.getEntriesByType) {
        const navEntries = performance.getEntriesByType('navigation');
        if (navEntries.length > 0) {
            navType = navEntries[0].type;
        }
    }
    
    const isReload = navType === 'reload';
    const shouldReset = isReload || !isFromSamePage;
    
    if (shouldReset) {
        const url = new URL(window.location.href);
        const hasFilters = url.searchParams.has('tableFilters') || 
                          url.searchParams.has('tableSearch') ||
                          url.searchParams.has('tableSortColumn');
        
        if (hasFilters) {
            url.searchParams.delete('tableFilters');
            url.searchParams.delete('tableSearch');
            url.searchParams.delete('tableSortColumn');
            url.searchParams.delete('tableSortDirection');
            url.searchParams.delete('page');
            window.location.replace(url.toString());
        }
    }
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const settingsHTML = ``;
    let productStyleElement = null;
    let lastStyleContent = '';

    function insertSettings() {
        const existingSettings = document.querySelector('.product-display-settings');
        if (existingSettings) {
            initializeSettings();
            restoreSettings();
            return;
        }

        const selectors = [
            '.fi-ta-header-ctn',
            '.fi-ta-ctn',
            '.fi-ta',
            'div[wire\\:id]',
            '.fi-ta-content'
        ];

        let tableWrapper = null;
        for (const selector of selectors) {
            tableWrapper = document.querySelector(selector);
            if (tableWrapper) {
                break;
            }
        }

        if (tableWrapper) {
            tableWrapper.insertAdjacentHTML('beforebegin', settingsHTML);
            initializeSettings();
            restoreSettings();
        } else {
            setTimeout(insertSettings, 200);
        }
    }

    function restoreSettings() {
        const savedSize = '100';
        const savedScale = '1';
        const savedRounded = false;
        const savedHover = false;
        
        applySettings(savedSize, savedRounded, savedHover, savedScale);
    }

    insertSettings();
    
    restoreSettings();
    setTimeout(restoreSettings, 100);
    setTimeout(restoreSettings, 300);

    function saveScrollPosition() {
        const scrollY = window.scrollY || window.pageYOffset;
        sessionStorage.setItem('productListScrollPosition', scrollY);
        sessionStorage.setItem('productListScrollTimestamp', Date.now());
        window.wsLastScrollPosition = scrollY;
    }

    function restoreScrollPosition() {
        const savedScroll = sessionStorage.getItem('productListScrollPosition') || window.wsLastScrollPosition;
        const timestamp = sessionStorage.getItem('productListScrollTimestamp');
        
        if (savedScroll) {
            const age = timestamp ? (Date.now() - parseInt(timestamp)) : 0;
            if (!timestamp || age < 5000) {
                const scrollValue = parseInt(savedScroll);
                window.scrollTo({
                    top: scrollValue,
                    behavior: 'instant'
                });
            }
        }
    }

    document.addEventListener('livewire:navigating', function() {
        saveScrollPosition();
    });

    document.addEventListener('livewire:navigated', function() {
        insertSettings();
        setTimeout(insertSettings, 50);
        setTimeout(insertSettings, 150);
        setTimeout(restoreSettings, 0);
        setTimeout(restoreSettings, 100);
        setTimeout(restoreSettings, 250);
        setTimeout(restoreSettings, 500);
        setTimeout(restoreScrollPosition, 200);
        setTimeout(restoreScrollPosition, 400);
        setTimeout(restoreScrollPosition, 600);
    });

    window.addEventListener('livewire:load', function() {
        setTimeout(insertSettings, 50);
        setTimeout(restoreSettings, 0);
        setTimeout(restoreSettings, 100);
        setTimeout(restoreSettings, 300);
    });

    window.addEventListener('livewire:update', function() {
        setTimeout(insertSettings, 50);
        setTimeout(restoreSettings, 0);
        setTimeout(restoreSettings, 100);
    });

    if (window.Livewire) {
        window.Livewire.hook('message.processed', (message, component) => {
            setTimeout(insertSettings, 50);
            setTimeout(insertSettings, 150);
            setTimeout(restoreSettings, 100);
            setTimeout(restoreSettings, 300);
            setTimeout(restoreScrollPosition, 300);
        });
    }

    let lastKnownScrollPosition = 0;
    window.addEventListener('scroll', function() {
        lastKnownScrollPosition = window.scrollY || window.pageYOffset;
        window.wsLastScrollPosition = lastKnownScrollPosition;
    }, { passive: true });


    document.addEventListener('DOMContentLoaded', function() {
        const observer = new MutationObserver(function(mutations) {
            let needRestore = false;
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    needRestore = true;
                }
            });
            if (needRestore) {
                setTimeout(insertSettings, 50);
                setTimeout(restoreSettings, 100);
            }
        });
        
        const config = { childList: true, subtree: true };
        const targetNode = document.querySelector('.fi-ta-content') || document.body;
        observer.observe(targetNode, config);

        const setupPerPageObserver = () => {
            const perPageSelect = document.querySelector('select[wire\\:model*="tableRecordsPerPage"]');
            if (perPageSelect && !perPageSelect.hasAttribute('data-ws-listener')) {
                perPageSelect.setAttribute('data-ws-listener', 'true');
                perPageSelect.addEventListener('change', function() {
                    saveScrollPosition();
                    setTimeout(insertSettings, 100);
                    setTimeout(insertSettings, 300);
                    setTimeout(restoreSettings, 200);
                    setTimeout(restoreSettings, 400);
                    setTimeout(restoreSettings, 600);
                    setTimeout(restoreSettings, 1000);
                    setTimeout(restoreScrollPosition, 500);
                    setTimeout(restoreScrollPosition, 800);
                    setTimeout(restoreScrollPosition, 1200);
                });
            }
        };

        setupPerPageObserver();
        setInterval(setupPerPageObserver, 1000);

        document.addEventListener('click', function(e) {
            const paginationLink = e.target.closest('a[href*="page="]') || e.target.closest('button[wire\\:click*="page"]');
            if (paginationLink) {
                saveScrollPosition();
                setTimeout(insertSettings, 100);
                setTimeout(restoreSettings, 100);
                setTimeout(restoreSettings, 300);
                setTimeout(restoreSettings, 500);
                setTimeout(restoreScrollPosition, 400);
            }
        });
    });

    function initializeSettings() {
        const savedSize = '100';
        const savedScale = '1';
        const savedRounded = false;
        const savedHover = false;

        applySettings(savedSize, savedRounded, savedHover, savedScale);
    }

    function applySettings(size, rounded, hover, scale = '1') {
        // Только устанавливаем object-fit: contain на изображения.
        // НЕ трогаем размеры — пусть Filament управляет ими через size(100) в ресурсе.
        // Это предотвращает разницу между первым заходом и навигацией.

        const allImages = document.querySelectorAll('.fi-table-cell-main-image img, .fi-ta-image-item img');
        allImages.forEach(img => {
            img.style.objectFit = 'contain';
            img.style.objectPosition = 'center center';
            img.style.borderRadius = '4px';
        });

        if (!window.productImageObserver) {
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.addedNodes.length) {
                        mutation.addedNodes.forEach(node => {
                            if (node.nodeType === 1) {
                                const images = node.querySelectorAll ? node.querySelectorAll('.fi-table-cell-main-image img, .fi-ta-image-item img') : [];
                                images.forEach(img => {
                                    img.style.objectFit = 'contain';
                                    img.style.objectPosition = 'center center';
                                    img.style.borderRadius = '4px';
                                });
                            }
                        });
                    }
                });
            });

            const tableContainer = document.querySelector('.fi-ta-content') || document.body;
            observer.observe(tableContainer, {
                childList: true,
                subtree: true
            });

            window.productImageObserver = observer;
        }
    }

});
</script>
<script>
(function() {
    function buildExpandedPagination() {
        const selectors = [
            'nav[aria-label="Pagination"]',
            'nav[aria-label="Pagination Navigation"]',
            '.fi-pagination',
            '.fi-ta-pagination',
            '[wire\\:key*="pagination"]',
            '.fi-ta-ctn nav'
        ];
        
        let root = null;
        for (const sel of selectors) {
            root = document.querySelector(sel);
            if (root) break;
        }
        
        if (!root) {
            return false;
        }
        
        const wrapperId = 'ws-expanded-pagination-wrapper';
        let wrapper = document.getElementById(wrapperId);
        if (!wrapper) {
            wrapper = document.createElement('div');
            wrapper.id = wrapperId;
            root.parentElement.insertBefore(wrapper, root.nextSibling);
        }
        
        let current = 1;
        let last = 1;
        
        const numItems = Array.from(root.querySelectorAll('.fi-pagination-items .fi-pagination-item .fi-pagination-item-label, .fi-pagination-item-label'));
        numItems.forEach(el => {
            const txt = (el.textContent || '').trim();
            const n = parseInt(txt, 10);
            if (!isNaN(n)) {
                last = Math.max(last, n);
            }
        });
        
        const activeEl = root.querySelector('.fi-pagination-items .fi-pagination-item.fi-active .fi-pagination-item-label, .fi-active .fi-pagination-item-label');
        if (activeEl) {
            const n = parseInt((activeEl.textContent || '').trim(), 10);
            if (!isNaN(n)) current = n;
        } else {
            const urlParams = new URLSearchParams(window.location.search);
            const fromUrl = parseInt(urlParams.get('page') || '1', 10);
            if (!isNaN(fromUrl) && fromUrl >= 1) current = fromUrl;
        }
        
        if (last <= 1) {
            const totalText = document.body.innerText.match(/of\s+([\d,]+)\s+results/i);
            if (totalText) {
                const total = parseInt(totalText[1].replace(/,/g, ''), 10);
                const perPage = parseInt(document.querySelector('select[wire\\:model*="tableRecordsPerPage"]')?.value || '10', 10);
                if (total && perPage) {
                    last = Math.ceil(total / perPage);
                }
            }
        }
        
        if (!last || last < 1) {
            return false;
        }
        
        const containerId = 'ws-expanded-pagination';
        let container = document.createElement('div');
        container.id = containerId;
        container.style.display = 'flex';
        container.style.gap = '6px';
        container.style.alignItems = 'center';
        container.style.flexWrap = 'wrap';
        container.style.marginTop = '8px';
        wrapper.innerHTML = '';
        wrapper.appendChild(container);
        
        function pageUrl(p) {
            const url = new URL(window.location.href);
            url.searchParams.set('page', String(p));
            return url.toString();
        }
        
        function addCtrl(label, targetPage, disabled) {
            const a = document.createElement('a');
            a.textContent = label;
            a.style.padding = '6px 10px';
            a.style.border = '1px solid rgba(0, 0, 0, 0.2)';
            a.style.borderRadius = '6px';
            a.style.textDecoration = 'none';
            a.style.color = 'inherit';
            a.style.cursor = disabled ? 'default' : 'pointer';
            if (disabled) {
                a.style.opacity = '0.5';
                a.style.pointerEvents = 'none';
            } else {
                a.href = pageUrl(targetPage);
            }
            container.appendChild(a);
        }
        
        function addPage(p) {
            const a = document.createElement('a');
            a.textContent = String(p);
            a.href = pageUrl(p);
            a.style.padding = '6px 10px';
            a.style.border = '1px solid rgba(0,0,0,.2)';
            a.style.borderRadius = '6px';
            a.style.textDecoration = 'none';
            a.style.color = 'inherit';
            a.style.cursor = 'pointer';
            if (p === current) {
                a.setAttribute('aria-current', 'page');
                a.style.border = '1px solid rgba(0, 0, 0, 0.4)';
                const themeColor = getComputedStyle(document.documentElement).getPropertyValue('--theme-btn-primary').trim();
                a.style.background = themeColor || '#4A90E2';
                a.style.setProperty('color', '#ffffff', 'important');
                a.style.fontWeight = '600';
                a.style.pointerEvents = 'none';
            }
            container.appendChild(a);
        }
        
        function addEllipsis() {
            const s = document.createElement('span');
            s.textContent = '…';
            s.style.padding = '0 4px';
            container.appendChild(s);
        }
        
        addCtrl('<<', 1, current === 1);
        addCtrl('<', Math.max(1, current - 1), current === 1);
        
        const pagesSet = new Set();
        [1, 2, last].forEach(p => { if (p >= 1 && p <= last) pagesSet.add(p); });
        for (let p = current - 3; p <= current + 3; p++) {
            if (p >= 1 && p <= last) pagesSet.add(p);
        }
        for (let p = current + 6; p <= Math.min(last - 1, current + 30); p += 4) {
            pagesSet.add(p);
        }
        
        const pages = Array.from(pagesSet).sort((a, b) => a - b);
        for (let i = 0; i < pages.length; i++) {
            addPage(pages[i]);
            if (i < pages.length - 1 && pages[i + 1] - pages[i] > 1) {
                addEllipsis();
            }
        }
        
        addCtrl('>', Math.min(last, current + 1), current === last);
        addCtrl('>>', last, current === last);
        
        return true;
    }
    
    function ensurePagination() {
        const exists = document.getElementById('ws-expanded-pagination');
        if (!exists) {
            buildExpandedPagination();
        }
    }
    
    function initPagination() {
        buildExpandedPagination();
        
        const delays = [50, 100, 200, 300, 500, 800, 1000, 1500, 2000, 3000];
        delays.forEach(delay => {
            setTimeout(ensurePagination, delay);
        });
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPagination);
    } else {
        initPagination();
    }
    
    document.addEventListener('livewire:navigated', function() {
        setTimeout(initPagination, 0);
        setTimeout(initPagination, 100);
        setTimeout(initPagination, 300);
    });
    
    document.addEventListener('livewire:initialized', initPagination);
    
    window.addEventListener('livewire:load', initPagination);
    
    if (window.Livewire) {
        try {
            window.Livewire.hook('message.processed', () => {
                setTimeout(initPagination, 50);
                setTimeout(initPagination, 200);
            });
        } catch(e) {}
        
        try {
            window.Livewire.hook('commit', ({ succeed }) => {
                succeed(() => {
                    setTimeout(initPagination, 50);
                    setTimeout(initPagination, 200);
                });
            });
        } catch(e) {}
    }
    
    if (!window.wsExpandedPaginationObserver) {
        const obs = new MutationObserver((mutations) => {
            let shouldRebuild = false;
            
            for (const mutation of mutations) {
                if (mutation.addedNodes.length > 0) {
                    for (const node of mutation.addedNodes) {
                        if (node.nodeType === 1) {
                            if (node.matches && (
                                node.matches('nav, .fi-pagination, .fi-ta-pagination, [wire\\:key*="pagination"]') ||
                                node.querySelector && node.querySelector('nav, .fi-pagination, .fi-ta-pagination')
                            )) {
                                shouldRebuild = true;
                                break;
                            }
                        }
                    }
                }
                if (shouldRebuild) break;
            }
            
            if (shouldRebuild) {
                const existing = document.getElementById('ws-expanded-pagination-wrapper');
                if (existing) existing.remove();
                setTimeout(initPagination, 10);
            }
            
            ensurePagination();
        });
        
        obs.observe(document.body, { childList: true, subtree: true });
        window.wsExpandedPaginationObserver = obs;
    }
    
    if (!window.wsPaginationInterval) {
        window.wsPaginationInterval = setInterval(() => {
            const root = document.querySelector('nav[aria-label="Pagination"], .fi-pagination, .fi-ta-pagination');
            const exists = document.getElementById('ws-expanded-pagination');
            if (root && !exists) {
                buildExpandedPagination();
            }
        }, 1000);
    }
})();
</script>
<script>
(function() {
    const path = window.location.pathname;
    const isListPage = /^\/admin\/old-products\/?$/.test(path);
    if (!isListPage) return;

    function stopEvent(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
    }

    function setupSearchOnEnterOnly() {
        const searchInputs = document.querySelectorAll(
            '.fi-ta-search-field input, ' +
            'input[type="search"], ' +
            '[wire\\:model*="tableSearch"]'
        );

        searchInputs.forEach(function(input) {
            if (input.dataset.wsEnterOnly === 'true') return;
            input.dataset.wsEnterOnly = 'true';

            const wireAttrs = input.getAttributeNames().filter(attr => attr.startsWith('wire:model'));
            const wireAttr = wireAttrs[0];
            if (wireAttr) {
                input.dataset.wsWireModelAttr = wireAttr;
                input.dataset.wsWireModelValue = input.getAttribute(wireAttr);
                input.removeAttribute(wireAttr);
            }

            input.addEventListener('input', stopEvent, true);
            input.addEventListener('change', stopEvent, true);
            input.addEventListener('keyup', function(e) {
                if (e.key !== 'Enter') {
                    stopEvent(e);
                }
            }, true);

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    triggerSearch(input);
                }
            });
        });
    }

    function triggerSearch(input) {
        if (!window.Livewire) return;
        const property = input.dataset.wsWireModelValue || 'tableSearch';
        const componentEl = input.closest('[wire\\:id]') || document.querySelector('[wire\\:id]');
        if (!componentEl) return;
        const componentId = componentEl.getAttribute('wire:id');
        if (!componentId) return;
        const component = window.Livewire.find(componentId);
        if (!component) return;

        try {
            component.set(property, input.value);
            component.call('$refresh');
        } catch (e) {}
    }

    function init() {
        setupSearchOnEnterOnly();
        setTimeout(setupSearchOnEnterOnly, 100);
        setTimeout(setupSearchOnEnterOnly, 500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    document.addEventListener('livewire:navigated', init);
    document.addEventListener('livewire:initialized', init);

    const obs = new MutationObserver(function() {
        setupSearchOnEnterOnly();
    });
    obs.observe(document.body, { childList: true, subtree: true });
})();
</script>
<script>
(function() {
    const path = window.location.pathname;
    const route = document.body?.dataset?.route || document.documentElement?.dataset?.route || '';
    const active = /^\/admin\/old-products\/?$/.test(path) || route === 'filament.admin.resources.old-products.index';
    if (!active) return;

    const round = function(value) {
        return Math.round(value * 100) / 100;
    };

    const rect = function(el) {
        if (!el) return null;
        const r = el.getBoundingClientRect();
        return {
            top: round(r.top),
            left: round(r.left),
            width: round(r.width),
            height: round(r.height),
            bottom: round(r.bottom),
            right: round(r.right)
        };
    };

    const collect = function(tag) {
        const table = document.querySelector('.fi-ta-table');
        if (!table) return;
        const wrapper = document.querySelector('.fi-ta-table-wrapper');
        const headCells = Array.from(table.querySelectorAll('thead th')).map(function(cell, index) {
            return { section: 'head', index: index, text: (cell.textContent || '').trim(), box: rect(cell) };
        });
        const bodyCells = [];
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(function(row, rowIndex) {
            const cells = row.querySelectorAll('td');
            cells.forEach(function(cell, cellIndex) {
                bodyCells.push({
                    section: 'body',
                    row: rowIndex,
                    col: cellIndex,
                    box: rect(cell)
                });
            });
        });
        const payload = {
            tag: tag,
            wrapper: rect(wrapper),
            table: rect(table),
            head: headCells,
            body: bodyCells
        };
        console.log('[layout]', payload);
        console.table(headCells.map(function(item) {
            return { section: item.section, index: item.index, top: item.box?.top, left: item.box?.left, width: item.box?.width, height: item.box?.height };
        }));
        console.table(bodyCells.map(function(item) {
            return { section: item.section, row: item.row, col: item.col, top: item.box?.top, left: item.box?.left, width: item.box?.width, height: item.box?.height };
        }));
    };

    let pendingTag = null;

    const markAfterUpdate = function(tag) {
        pendingTag = tag;
    };

    const hookAfterUpdate = function() {
        if (!pendingTag) return;
        collect(pendingTag + ':after');
        pendingTag = null;
    };

    const bindLivewire = function() {
        if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;
        window.Livewire.hook('message.processed', hookAfterUpdate);
    };

    const bindSearch = function() {
        const inputs = document.querySelectorAll('.fi-ta-search-field input, input[type="search"], [wire\\:model*="tableSearch"]');
        inputs.forEach(function(input) {
            if (input.dataset.wsLayoutLogged === 'true') return;
            input.dataset.wsLayoutLogged = 'true';
            input.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter') return;
                collect('search:before');
                markAfterUpdate('search');
            }, true);
        });
    };

    const init = function() {
        collect('initial');
        bindSearch();
        bindLivewire();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    document.addEventListener('livewire:initialized', bindLivewire);
    document.addEventListener('livewire:navigated', function() {
        bindSearch();
    });

    const observer = new MutationObserver(function() {
        bindSearch();
    });
    observer.observe(document.body, { childList: true, subtree: true });
})();
</script>
@endpush
