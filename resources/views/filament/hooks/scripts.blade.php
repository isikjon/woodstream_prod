<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
(function() {
    var savedTheme = localStorage.getItem('adminTheme');
    if (savedTheme) {
        if (document.body) {
            document.body.setAttribute('data-admin-theme', savedTheme);
        }
        if (document.documentElement) {
            document.documentElement.setAttribute('data-admin-theme', savedTheme);
        }
    }
    
    var tableLayoutApplied = false;
    
    function applyTableLayoutOnce() {
        if (tableLayoutApplied) return;
        
        var isOldProducts = window.location.pathname.includes('/admin/old-products');
        if (!isOldProducts) return;
        
        var table = document.querySelector('.fi-ta-table');
        if (!table) return;
        
        tableLayoutApplied = true;
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyTableLayoutOnce);
    } else {
        applyTableLayoutOnce();
    }
})();
</script>
<script>
(function() {
    'use strict';
    
    const route = document.body?.dataset?.route || document.documentElement?.dataset?.route || '';
    const isOldProducts = /^\/admin\/old-products\/?$/.test(window.location.pathname) || route === 'filament.admin.resources.old-products.index';
    const suppressProductLightboxLogs = isOldProducts;
    const isAdminPanel = document.body?.dataset.panelId === 'admin';
    if (isAdminPanel && !isOldProducts && typeof window !== 'undefined') {
        const noop = function() {};
        ['log', 'debug', 'info', 'warn', 'error', 'trace'].forEach(function(method) {
            if (window.console && typeof window.console[method] === 'function') {
                window.console[method] = noop;
            }
        });
    }
    
    function logWithContext(message, payload) {
        if (suppressProductLightboxLogs) {
            return;
        }
        if (payload !== undefined) {
            console.log('[product-lightbox]', message, payload);
        } else {
            console.log('[product-lightbox]', message);
        }
    }

    let hoverPreviewContainer = null;
    let hoverPreviewImage = null;
    let currentPreviewSrc = '';
    let copyIconsRefreshTimer = null;

    function ensureBodyRelative() {
        const body = document.body;
        if (!body) {
            return;
        }
        const position = window.getComputedStyle(body).position;
        if (position === 'static' || !position) {
            body.style.position = 'relative';
            logWithContext('body position enforced to relative');
        }
    }

    function ensureHoverPreviewContainer() {
        if (hoverPreviewContainer && hoverPreviewImage) {
            return hoverPreviewContainer;
        }
        ensureBodyRelative();
        hoverPreviewContainer = document.createElement('div');
        hoverPreviewContainer.className = 'product-hover-preview';
        hoverPreviewImage = document.createElement('img');
        hoverPreviewImage.alt = '';
        hoverPreviewContainer.appendChild(hoverPreviewImage);
        document.body.appendChild(hoverPreviewContainer);
        logWithContext('created hover preview container');
        return hoverPreviewContainer;
    }

    function resolveImageSource(element) {
        if (!element) {
            return '';
        }
        if (element.tagName === 'IMG') {
            return element.currentSrc || element.src || '';
        }
        const dataSrc = element.getAttribute('data-full-src') || element.getAttribute('data-image-src');
        if (dataSrc) {
            return dataSrc;
        }
        const inlineBackground = element.style ? element.style.backgroundImage : '';
        const matchInline = inlineBackground && inlineBackground !== 'none' ? inlineBackground.match(/url\((['"]?)(.*?)\1\)/) : null;
        if (matchInline && matchInline[2]) {
            return matchInline[2];
        }
        const computedBackground = window.getComputedStyle(element).backgroundImage;
        const matchComputed = computedBackground && computedBackground !== 'none' ? computedBackground.match(/url\((['"]?)(.*?)\1\)/) : null;
        if (matchComputed && matchComputed[2]) {
            return matchComputed[2];
        }
        const imgInside = element.querySelector && element.querySelector('img');
        if (imgInside) {
            return imgInside.currentSrc || imgInside.src || '';
        }
        return '';
    }

    function resolveCellImageSource(cell) {
        if (!cell) {
            return '';
        }
        const cached = cell.dataset.previewSrc;
        if (cached) {
            return cached;
        }
        const candidates = [
            cell.querySelector('img'),
            cell.querySelector('.product-image-preview'),
            cell.closest('tr')?.querySelector('img'),
        ].filter(Boolean);
        for (const candidate of candidates) {
            const src = resolveImageSource(candidate);
            if (src) {
                cell.dataset.previewSrc = src;
                return src;
            }
        }
        return '';
    }

    function isHoverPreviewEnabled() {
        return localStorage.getItem('productHoverPreview') !== 'false';
    }

    function showHoverPreview(src) {
        if (!isHoverPreviewEnabled()) {
            logWithContext('showHoverPreview skipped (disabled by settings)');
            return;
        }
        if (!src) {
            logWithContext('showHoverPreview skipped empty source');
            return;
        }
        ensureHoverPreviewContainer();
        if (currentPreviewSrc !== src) {
            currentPreviewSrc = src;
            hoverPreviewImage.src = src;
            logWithContext('hover preview source updated', { src });
        }
        hoverPreviewContainer.classList.add('is-visible');
    }

    function hideHoverPreview() {
        if (!hoverPreviewContainer) {
            return;
        }
        if (hoverPreviewContainer.classList.contains('is-visible')) {
            hoverPreviewContainer.classList.remove('is-visible');
            logWithContext('hover preview hidden');
        }
    }

    function bindHoverPreviewToCell(cell, index) {
        if (cell.dataset.hoverPreviewBound === 'true') {
            return;
        }
        cell.dataset.hoverPreviewBound = 'true';
        cell.classList.add('product-image-preview-wrapper');
        const handlers = {
            enter(eventType) {
                if (!isHoverPreviewEnabled()) {
                    return;
                }
                const src = resolveCellImageSource(cell);
                logWithContext(`cell ${eventType}`, { index, src });
                if (src) {
                    showHoverPreview(src);
                } else {
                    hideHoverPreview();
                }
            },
            leave(eventType) {
                logWithContext(`cell ${eventType}`, { index });
                hideHoverPreview();
            },
        };
        cell.addEventListener('mouseenter', () => handlers.enter('mouseenter'));
        cell.addEventListener('focusin', () => handlers.enter('focusin'));
        cell.addEventListener('mouseleave', () => handlers.leave('mouseleave'));
        cell.addEventListener('focusout', () => handlers.leave('focusout'));
        cell.addEventListener('mousemove', () => handlers.enter('mousemove'));
    }

    function initProductHoverPreview() {
        logWithContext('initProductHoverPreview start');
        ensureHoverPreviewContainer();
        const cells = document.querySelectorAll('td.fi-table-cell-main-image');
        logWithContext('hover preview cells detected', { count: cells.length });
        cells.forEach(function(cell, index) {
            bindHoverPreviewToCell(cell, index);
        });
        logWithContext('initProductHoverPreview complete');
    }

    document.addEventListener('scroll', function() {
        hideHoverPreview();
    }, true);
    window.addEventListener('blur', function() {
        hideHoverPreview();
    });
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            hideHoverPreview();
        }
    });
    
    if (document.readyState === 'loading') {
        logWithContext('document still loading, waiting for DOMContentLoaded');
        document.addEventListener('DOMContentLoaded', function() {
            logWithContext('DOMContentLoaded fired');
            initProductHoverPreview();
        });
    } else {
        logWithContext('document already ready, initializing immediately');
        initProductHoverPreview();
    }
    
    // Re-initialize when Filament Livewire updates
    if (window.Livewire) {
        logWithContext('Livewire detected, registering hooks');
        Livewire.hook('morph.updated', () => {
            logWithContext('Livewire morph.updated hook triggered');
            setTimeout(initProductHoverPreview, 100);
        });
        Livewire.hook('morph.added', () => {
            logWithContext('Livewire morph.added hook triggered');
            setTimeout(initProductHoverPreview, 100);
        });
    } else {
        logWithContext('Livewire not detected');
    }
    
    // Also listen for DOM mutations (for SPA navigation)
    const observer = new MutationObserver(function(mutations) {
        let shouldUpdateImages = false;
        mutations.forEach(function(mutation) {
            logWithContext('mutation observed', { addedNodes: mutation.addedNodes.length });
            if (mutation.addedNodes.length > 0) {
                for (let node of mutation.addedNodes) {
                    if (node.nodeType === 1) {
                        if (node.classList?.contains('product-image-preview') ||
                            node.querySelector?.('.product-image-preview')) {
                            shouldUpdateImages = true;
                        }
                    }
                }
            }
        });
        logWithContext('mutation observer summary', { shouldUpdateImages });
        if (shouldUpdateImages) {
            setTimeout(initProductHoverPreview, 100);
        }
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
    logWithContext('mutation observer attached');
    
    function addCopyButtons() {
        console.log('=== Adding copy buttons ===');
        
        const nameLabels = document.querySelectorAll('.fi-ta-table tbody .fi-ta-text-item-label');
        console.log('Found name labels:', nameLabels.length);
        
        nameLabels.forEach((label, index) => {
            const cell = label.closest('td');
            if (!cell) {
                console.log(`Label ${index}: no cell found`);
                return;
            }
            
            const row = cell.closest('tr');
            if (!row) {
                console.log(`Label ${index}: no row found`);
                return;
            }
            
            const cells = Array.from(row.querySelectorAll('td'));
            const cellIndex = cells.indexOf(cell);
            console.log(`Label ${index}: cellIndex = ${cellIndex}, cell classes:`, cell.className);
            
            // Check if this is the name column (it should have fi-table-cell-name class)
            if (!cell.classList.contains('fi-table-cell-name')) {
                console.log(`Label ${index}: not name column, skipping`);
                return;
            }
            
            if (label.querySelector('.copy-btn')) {
                console.log(`Label ${index}: already has copy button`);
                return;
            }
            
            const text = label.textContent.trim();
            console.log(`Adding button to: "${text}"`);
            
            const btn = document.createElement('span');
            btn.className = 'copy-btn';
            btn.innerHTML = '📋';
            btn.style.cssText = 'cursor:pointer;margin-left:8px;font-size:14px;user-select:none;display:inline-block;opacity:0.6;transition:opacity 0.2s;';
            btn.title = 'Копировать';
            btn.onmouseenter = function() { btn.style.opacity = '1'; };
            btn.onmouseleave = function() { btn.style.opacity = '0.6'; };
            btn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(() => {
                        const originalEmoji = btn.innerHTML;
                        btn.innerHTML = '✓';
                        btn.style.opacity = '1';
                        setTimeout(() => { 
                            btn.innerHTML = originalEmoji;
                            btn.style.opacity = '0.6';
                        }, 1000);
                    });
                }
            };
            label.appendChild(btn);
        });
        
        const artParagraphs = document.querySelectorAll('.fi-ta-table tbody td p');
        console.log('Found paragraphs:', artParagraphs.length);
        
        artParagraphs.forEach((p, index) => {
            const cell = p.closest('td');
            if (!cell) {
                console.log(`Paragraph ${index}: no cell found`);
                return;
            }
            
            const row = cell.closest('tr');
            if (!row) {
                console.log(`Paragraph ${index}: no row found`);
                return;
            }
            
            // Check if this is the name column
            if (!cell.classList.contains('fi-table-cell-name')) {
                console.log(`Paragraph ${index}: not name column, skipping`);
                return;
            }
            
            if (p.querySelector('.copy-btn')) {
                console.log(`Paragraph ${index}: already has copy button`);
                return;
            }
            
            // Trim whitespace and normalize spaces
            const text = p.textContent.replace(/\s+/g, ' ').trim();
            const artMatch = text.match(/Арт:\s*(.+)$/i);
            if (!artMatch) {
                console.log(`Paragraph ${index}: no art match in "${text}"`);
                return;
            }
            
            const artText = artMatch[1].trim();
            console.log(`Adding button to art: "${artText}"`);
            
            const btn = document.createElement('span');
            btn.className = 'copy-btn';
            btn.innerHTML = '📋';
            btn.style.cssText = 'cursor:pointer;margin-left:8px;font-size:14px;user-select:none;display:inline-block;opacity:0.6;transition:opacity 0.2s;';
            btn.title = 'Копировать артикул';
            btn.onmouseenter = function() { btn.style.opacity = '1'; };
            btn.onmouseleave = function() { btn.style.opacity = '0.6'; };
            btn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(artText).then(() => {
                        const originalEmoji = btn.innerHTML;
                        btn.innerHTML = '✓';
                        btn.style.opacity = '1';
                        setTimeout(() => { 
                            btn.innerHTML = originalEmoji;
                            btn.style.opacity = '0.6';
                        }, 1000);
                    });
                }
            };
            p.appendChild(btn);
        });
        
        console.log('=== Done ===');
    }
    
    // Wait for table to be rendered by Livewire
    function initCopyButtons() {
        const table = document.querySelector('.fi-ta-table tbody');
        if (table) {
            addCopyButtons();
        } else {
            // Table not ready yet, try again
            setTimeout(initCopyButtons, 100);
        }
    }
    
    // Call after a small delay to let Livewire render
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => setTimeout(initCopyButtons, 100));
    } else {
        setTimeout(initCopyButtons, 100);
    }
    
    // Re-add buttons after table updates
    if (window.Livewire) {
        Livewire.hook('morph.updated', () => {
            requestAnimationFrame(addCopyButtons);
        });
        
        Livewire.hook('morph.added', () => {
            requestAnimationFrame(addCopyButtons);
        });
    }

    function applyAdminTheme() {
        var savedTheme = localStorage.getItem('adminTheme');
        if (savedTheme) {
            if (document.body) {
                document.body.setAttribute('data-admin-theme', savedTheme);
            }
            if (document.documentElement) {
                document.documentElement.setAttribute('data-admin-theme', savedTheme);
            }
        }
    }
    
    applyAdminTheme();
    
    if (window.Livewire) {
        Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                setTimeout(applyAdminTheme, 50);
            });
        });
        Livewire.hook('morph.updated', () => {
            setTimeout(applyAdminTheme, 50);
        });
    }
    
    document.addEventListener('livewire:navigated', applyAdminTheme);
    document.addEventListener('livewire:init', applyAdminTheme);
})();
</script>

<x-image-cropper-modal />

