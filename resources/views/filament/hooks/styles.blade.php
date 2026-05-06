<link rel="stylesheet" href="{{ asset('css/fancybox.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin-themes.css') }}?v={{ time() }}">
<style>
    html,
    html *,
    body,
    body * {
        scrollbar-width: thin !important;
        scrollbar-color: rgba(155, 155, 155, 0.5) transparent !important;
        -ms-overflow-style: -ms-autohiding-scrollbar !important;
    }

    html::-webkit-scrollbar,
    html *::-webkit-scrollbar,
    body::-webkit-scrollbar,
    body *::-webkit-scrollbar,
    *::-webkit-scrollbar {
        width: 6px !important;
        height: 6px !important;
        background: transparent !important;
        background-color: transparent !important;
    }

    html::-webkit-scrollbar-track,
    html *::-webkit-scrollbar-track,
    body::-webkit-scrollbar-track,
    body *::-webkit-scrollbar-track,
    *::-webkit-scrollbar-track {
        background: transparent !important;
        background-color: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    html::-webkit-scrollbar-thumb,
    html *::-webkit-scrollbar-thumb,
    body::-webkit-scrollbar-thumb,
    body *::-webkit-scrollbar-thumb,
    *::-webkit-scrollbar-thumb {
        background: rgba(155, 155, 155, 0.5) !important;
        background-color: rgba(155, 155, 155, 0.5) !important;
        border-radius: 10px !important;
        border: none !important;
        min-height: 30px !important;
    }

    html::-webkit-scrollbar-thumb:hover,
    html *::-webkit-scrollbar-thumb:hover,
    body::-webkit-scrollbar-thumb:hover,
    body *::-webkit-scrollbar-thumb:hover,
    *::-webkit-scrollbar-thumb:hover {
        background: rgba(155, 155, 155, 0.8) !important;
        background-color: rgba(155, 155, 155, 0.8) !important;
    }

    html::-webkit-scrollbar-thumb:active,
    html *::-webkit-scrollbar-thumb:active,
    body::-webkit-scrollbar-thumb:active,
    body *::-webkit-scrollbar-thumb:active,
    *::-webkit-scrollbar-thumb:active {
        background: rgba(155, 155, 155, 1) !important;
        background-color: rgba(155, 155, 155, 1) !important;
    }

    html::-webkit-scrollbar-corner,
    html *::-webkit-scrollbar-corner,
    body::-webkit-scrollbar-corner,
    body *::-webkit-scrollbar-corner,
    *::-webkit-scrollbar-corner {
        background: transparent !important;
        background-color: transparent !important;
    }

    html::-webkit-scrollbar-button,
    html *::-webkit-scrollbar-button,
    body::-webkit-scrollbar-button,
    body *::-webkit-scrollbar-button,
    *::-webkit-scrollbar-button {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    html::-webkit-resizer,
    html *::-webkit-resizer,
    body::-webkit-resizer,
    body *::-webkit-resizer,
    *::-webkit-resizer {
        background: transparent !important;
    }

    body.dark,
    body.dark *,
    body[data-panel-id="admin"].dark,
    body[data-panel-id="admin"].dark *,
    .dark,
    .dark * {
        scrollbar-color: rgba(100, 100, 100, 0.6) transparent !important;
    }

    body.dark::-webkit-scrollbar-thumb,
    body.dark *::-webkit-scrollbar-thumb,
    body[data-panel-id="admin"].dark::-webkit-scrollbar-thumb,
    body[data-panel-id="admin"].dark *::-webkit-scrollbar-thumb,
    .dark::-webkit-scrollbar-thumb,
    .dark *::-webkit-scrollbar-thumb {
        background: rgba(100, 100, 100, 0.6) !important;
        background-color: rgba(100, 100, 100, 0.6) !important;
    }

    body.dark::-webkit-scrollbar-thumb:hover,
    body.dark *::-webkit-scrollbar-thumb:hover,
    body[data-panel-id="admin"].dark::-webkit-scrollbar-thumb:hover,
    body[data-panel-id="admin"].dark *::-webkit-scrollbar-thumb:hover,
    .dark::-webkit-scrollbar-thumb:hover,
    .dark *::-webkit-scrollbar-thumb:hover {
        background: rgba(120, 120, 120, 0.8) !important;
        background-color: rgba(120, 120, 120, 0.8) !important;
    }

    .fi-sidebar::-webkit-scrollbar,
    .fi-sidebar-nav::-webkit-scrollbar,
    .fi-main::-webkit-scrollbar,
    .fi-main-ctn::-webkit-scrollbar,
    .fi-ta-ctn::-webkit-scrollbar,
    .fi-modal::-webkit-scrollbar,
    [class*="fi-"]::-webkit-scrollbar {
        width: 6px !important;
        height: 6px !important;
        background: transparent !important;
    }

    .fi-sidebar::-webkit-scrollbar-track,
    .fi-sidebar-nav::-webkit-scrollbar-track,
    .fi-main::-webkit-scrollbar-track,
    .fi-main-ctn::-webkit-scrollbar-track,
    .fi-ta-ctn::-webkit-scrollbar-track,
    .fi-modal::-webkit-scrollbar-track,
    [class*="fi-"]::-webkit-scrollbar-track {
        background: transparent !important;
    }

    .fi-sidebar::-webkit-scrollbar-thumb,
    .fi-sidebar-nav::-webkit-scrollbar-thumb,
    .fi-main::-webkit-scrollbar-thumb,
    .fi-main-ctn::-webkit-scrollbar-thumb,
    .fi-ta-ctn::-webkit-scrollbar-thumb,
    .fi-modal::-webkit-scrollbar-thumb,
    [class*="fi-"]::-webkit-scrollbar-thumb {
        background: rgba(155, 155, 155, 0.5) !important;
        border-radius: 10px !important;
    }

    /* Product Image Hover Preview */
    .product-image-preview-wrapper {
        position: relative !important;
        overflow: visible !important;
    }

    .product-image-preview {
        position: relative;
        display: inline-block;
        z-index: 1;
        margin-top: -10px !important;
    }

    body.dark .product-image-preview img,
    body[data-panel-id="admin"].dark .product-image-preview img {
        background: #2a3040 !important;
    }

.product-hover-preview {
    position: fixed;
    top: 1.5rem;
    right: 53%;
    width: 380px;
    max-width: 36vw;
    border-radius: 8px;
    border: 2px solid #000;
    background: #fff;
    padding: 0.75rem;
    display: none;
    pointer-events: none;
    z-index: 5000;
}

body.dark .product-hover-preview,
body[data-panel-id="admin"].dark .product-hover-preview {
    border-color: #4D5965;
    background: #1f2937;
}

.product-hover-preview.is-visible {
    display: block;
}

.product-hover-preview img {
    width: 100%;
    height: auto;
    object-fit: contain;
    border-radius: 4px;
    background: transparent;
}
    
    /* Also target the image directly in the first column */
    .fi-ta-table tbody tr td:first-child .product-image-preview,
    .fi-ta-table tbody tr td:first-child img {
        margin-top: -10px !important;
    }

    .product-image-preview-tooltip {
        display: none !important;
    }

    /* Ensure tooltip doesn't break layout */
    .fi-ta-table td.product-image-preview-wrapper {
        overflow: visible !important;
    }
    
    .fi-ta-table th:first-child,
    .fi-ta-table td:first-child {
        position: relative;
        overflow: visible !important;
    }
    
    /* Prevent table overflow issues */
    .fi-ta-table-wrapper {
        overflow: visible !important;
    }
    
    .fi-ta-table {
        position: relative;
    }
    
    .copy-icon {
        display: inline-flex !important;
        align-items: center !important;
        cursor: pointer !important;
        margin-left: 4px !important;
        transition: color 0.2s !important;
    }
    
    .copy-icon:hover {
        color: #f59e0b !important;
    }
    
    .copy-icon svg {
        width: 16px !important;
        height: 16px !important;
    }
    
    /* Search input full width */
    .fi-ta-search-field {
        width: 1150px !important;
    }
    
    .fi-ta-header-toolbar {
        padding-left: 0 !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table {
        table-layout: fixed !important;
        width: 1800px !important;
        min-width: 1800px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td {
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        box-sizing: border-box !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(1),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(1)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(1),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(1)[style] {
        width: 50px !important;
        min-width: 50px !important;
        max-width: 50px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(2),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(2)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(2),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(2)[style] {
        width: 170px !important;
        min-width: 170px !important;
        max-width: 170px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(3),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(3)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(3),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(3)[style] {
        width: 490px !important;
        min-width: 490px !important;
        max-width: 490px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(4),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(4)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(4),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(4)[style] {
        width: 320px !important;
        min-width: 320px !important;
        max-width: 320px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(5),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(5)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(5),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(5)[style] {
        width: 160px !important;
        min-width: 160px !important;
        max-width: 160px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(6),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(6)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(6),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(6)[style] {
        width: 170px !important;
        min-width: 170px !important;
        max-width: 170px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(7),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(7)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(7),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(7)[style] {
        width: 170px !important;
        min-width: 170px !important;
        max-width: 170px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(8),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(8)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(8),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(8)[style] {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(9),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(9)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(9),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(9)[style] {
        width: 120px !important;
        min-width: 120px !important;
        max-width: 120px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(10),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(10)[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(10),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(10)[style] {
        width: 200px !important;
        min-width: 200px !important;
        max-width: 200px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table .fi-ta-text-item-label {
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        display: block !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table-wrapper {
        min-width: 1800px !important;
        width: max-content !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-ctn,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-ctn[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-ctn[class] {
        overflow: auto !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-ctn:not(.fi-ta-table):not(th):not(td):not(tr) {
        overflow-x: auto !important;
        overflow-y: auto !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table[class] {
        display: table !important;
        table-layout: fixed !important;
        width: 1800px !important;
        min-width: 1800px !important;
        max-width: 1800px !important;
        border-collapse: collapse !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead[style] {
        display: table-header-group !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tbody,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tbody[style] {
        display: table-row-group !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tr,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tr[style] {
        display: table-row !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td[style] {
        display: table-cell !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td[style] {
        box-sizing: border-box !important;
        padding: 10px !important;
        margin: 0 !important;
        vertical-align: middle !important;
        line-height: 1.5 !important;
        height: auto !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tbody tr {
        height: 120px !important;
        min-height: 120px !important;
        max-height: 120px !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead tr {
        height: 56px !important;
        min-height: 56px !important;
        max-height: 56px !important;
    }
    
    /* Изображения в таблице — НЕ зависим от data-route, чтобы стили были одинаковые на первом заходе и после навигации */
    body[data-panel-id="admin"] .fi-ta-table img {
        object-fit: contain !important;
        object-position: center center !important;
        border-radius: 4px !important;
    }
    
    body[data-panel-id="admin"] .fi-ta-table {
        font-size: 14px !important;
        line-height: 1.5 !important;
    }

    body[data-panel-id="admin"] {
        zoom: 0.9;
        --admin-table-header-offset: 0px;
    }

    body[data-panel-id="admin"] .fi-grid {
        gap: 0.75rem !important;
    }

    body[data-panel-id="admin"] .fi-fo-field-wrp {
        padding-top: 0.25rem;
        padding-bottom: 0.25rem;
    }

    html,
    html:has(body[data-panel-id="admin"]) {
        overflow-y: auto !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table-wrapper,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table-wrapper[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table-wrapper[class] {
        min-width: 1800px !important;
    }

    body[data-panel-id="admin"] .fi-label,
    body[data-panel-id="admin"] .fi-fo-label,
    body[data-panel-id="admin"] label.fi-label,
    body[data-panel-id="admin"] .fi-input-wrp label,
    body[data-panel-id="admin"] .fi-select-wrp label,
    body[data-panel-id="admin"] .fi-textarea-wrp label,
    body[data-panel-id="admin"] .fi-checkbox-wrp label,
    body[data-panel-id="admin"] .fi-toggle-wrp label,
    body[data-panel-id="admin"] .fi-radio-wrp label,
    body[data-panel-id="admin"] .fi-rich-editor-wrp label,
    body[data-panel-id="admin"] .fi-date-time-picker-wrp label,
    body[data-panel-id="admin"] .fi-file-upload-wrp label,
    body[data-panel-id="admin"] .fi-color-picker-wrp label {
        font-weight: 600 !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.edit"] .fi-fo-field-wrp input:not([type="checkbox"]):not([type="radio"]),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.edit"] .fi-fo-field-wrp select,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.edit"] .fi-fo-field-wrp textarea,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.edit"] .choices__inner,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.edit"] .choices__list .choices__item {
        font-weight: 700 !important;
    }

    body[data-panel-id="admin"]:not(.dark):not([data-admin-theme]) *,
    body[data-panel-id="admin"]:not(.dark):not([data-admin-theme]) *::before,
    body[data-panel-id="admin"]:not(.dark):not([data-admin-theme]) *::after {
        border-color: #000 !important;
    }

    .choices__list--dropdown .choices__item--selectable,
    .choices__list[aria-expanded] .choices__item--selectable {
        transition: background-color 0.12s ease, color 0.12s ease;
    }

    body:not([data-admin-theme]) .choices__list--dropdown .choices__item--choice:hover,
    body:not([data-admin-theme]) .choices__list--dropdown .choices__item--choice.is-highlighted,
    body:not([data-admin-theme]) .choices__list[aria-expanded] .choices__item--choice:hover,
    body:not([data-admin-theme]) .choices__list[aria-expanded] .choices__item--choice.is-highlighted {
        background-color: #fbbf24 !important;
        color: #000 !important;
        font-weight: 600 !important;
    }

    body:not([data-admin-theme]) .choices__list--dropdown .choices__item--selectable:hover,
    body:not([data-admin-theme]) .choices__list--dropdown .choices__item--selectable.is-highlighted,
    body:not([data-admin-theme]) .choices__list[aria-expanded] .choices__item--selectable:hover,
    body:not([data-admin-theme]) .choices__list[aria-expanded] .choices__item--selectable.is-highlighted {
        background-color: #fbbf24 !important;
        color: #000 !important;
        font-weight: 600 !important;
    }

    @media (prefers-color-scheme: dark) {
        body[data-panel-id="admin"] .fi-ta-header {
            background-color: var(--fi-color-surface, #111827);
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.35);
        }

        body[data-panel-id="admin"] .fi-ta-table thead tr {
            background-color: var(--fi-color-surface, #111827);
        }
    }
    
    .fi-no,
    [x-data*="notificationsComponent"],
    [role="status"],
    .filament-notifications {
        position: fixed !important;
        top: 50% !important;
        left: 50% !important;
        transform: translate(-50%, -50%) !important;
        right: auto !important;
        bottom: auto !important;
        z-index: 99999 !important;
        width: auto !important;
        max-width: 90vw !important;
    }
    
    .fi-no-notification,
    .filament-notification,
    [role="status"] > div {
        min-width: 320px !important;
        padding: 1rem 1.5rem !important;
        font-size: 1rem !important;
        border-radius: 8px !important;
        border: 2px solid #000 !important;
        background: #fff !important;
        animation: notification-slide 0.3s ease-out !important;
    }

    body.dark .fi-no-notification,
    body.dark .filament-notification,
    body.dark [role="status"] > div,
    body[data-panel-id="admin"].dark .fi-no-notification,
    body[data-panel-id="admin"].dark .filament-notification,
    body[data-panel-id="admin"].dark [role="status"] > div {
        border-color: #4D5965 !important;
        background: #1f2937 !important;
    }
    
    .fi-no-notification-title,
    .filament-notification-title {
        font-size: 1rem !important;
        font-weight: 700 !important;
        text-align: center !important;
        color: #1D2229 !important;
    }

    body.dark .fi-no-notification-title,
    body.dark .filament-notification-title,
    body[data-panel-id="admin"].dark .fi-no-notification-title,
    body[data-panel-id="admin"].dark .filament-notification-title {
        color: #e5e7eb !important;
    }
    
    .fi-no-notification-body {
        font-size: 0.9rem !important;
        margin-top: 0.5rem !important;
        text-align: center !important;
    }
    
    @keyframes notification-slide {
        0% {
            transform: translateY(-10px);
            opacity: 0;
        }
        100% {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    .file-upload-container {
        margin-bottom: 1.5rem;
        position: relative;
        z-index: 10;
        isolation: isolate;
        pointer-events: auto;
    }

    .file-upload-input {
        display: block;
        width: 100%;
        padding: 1rem;
        border: 2px solid #000;
        border-radius: 8px;
        background: transparent;
        transition: all 0.2s ease;
        color: var(--color-text, #1D2229);
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        position: relative;
        z-index: 10;
    }

    .file-upload-input::file-selector-button {
        padding: 6px 14px;
        margin-right: 10px;
        border: 1px solid #000;
        border-radius: 6px;
        background: var(--theme-btn-primary, #fbbf24);
        color: #fff;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    body:not([data-admin-theme]) .file-upload-input::file-selector-button {
        background: #fbbf24;
        color: #000;
    }

    .file-upload-input::file-selector-button:hover {
        background: var(--theme-btn-primary-hover, #f59e0b);
    }

    body.dark .file-upload-input,
    body[data-panel-id="admin"].dark .file-upload-input {
        border-color: #4D5965;
        color: #e5e7eb;
    }

    body.dark .file-upload-input::file-selector-button,
    body[data-panel-id="admin"].dark .file-upload-input::file-selector-button {
        border-color: #4D5965;
        background: var(--theme-btn-primary, #fbbf24);
        color: #fff;
    }

    .file-upload-input:hover {
        border-color: var(--theme-btn-primary, #fbbf24);
    }

    body.dark .file-upload-input:hover,
    body[data-panel-id="admin"].dark .file-upload-input:hover {
        border-color: var(--theme-btn-primary, #fbbf24);
    }

    .preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 12px;
        margin-top: 1rem;
        margin-bottom: 1rem;
    }

    .preview-item {
        position: relative;
        aspect-ratio: 3/4;
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.2s ease;
        background: #fff;
        border: 2px solid #000;
    }

    body.dark .preview-item,
    body[data-panel-id="admin"].dark .preview-item {
        background: #1f2937;
        border-color: #4D5965;
    }

    .preview-item:hover {
        border-color: var(--theme-btn-primary, #fbbf24);
    }

    .preview-image {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #f5f5f5;
    }

    body.dark .preview-image,
    body[data-panel-id="admin"].dark .preview-image {
        background: #1f2937;
    }

    .preview-overlay {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.75);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 10px;
        gap: 6px;
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    body.dark .preview-overlay,
    body[data-panel-id="admin"].dark .preview-overlay {
        background: rgba(0, 0, 0, 0.85);
    }

    .preview-item:hover .preview-overlay {
        opacity: 1;
    }

    .preview-btn {
        width: 100%;
        padding: 7px 10px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 5px;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.15s ease;
        color: #fff;
    }

    .preview-btn-edit {
        background: #475769;
        border-color: #475769;
    }

    .preview-btn-edit:hover {
        background: var(--theme-btn-primary, #fbbf24);
        border-color: var(--theme-btn-primary, #fbbf24);
        color: #fff;
    }

    body:not([data-admin-theme]) .preview-btn-edit:hover {
        background: #fbbf24;
        border-color: #fbbf24;
        color: #000;
    }

    .preview-btn-delete {
        background: transparent;
        border-color: #fff;
    }

    .preview-btn-delete:hover {
        background: #FF543E;
        border-color: #FF543E;
    }

    .preview-status {
        position: absolute;
        top: 6px;
        right: 6px;
        background: #000;
        padding: 3px 8px;
        border-radius: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    body.dark .preview-status,
    body[data-panel-id="admin"].dark .preview-status {
        background: #fff;
    }

    .preview-number {
        color: #fff;
        font-size: 11px;
        font-weight: 700;
    }

    body.dark .preview-number,
    body[data-panel-id="admin"].dark .preview-number {
        color: #000;
    }

    .preview-drag-icon {
        width: 12px;
        height: 12px;
        color: #fff;
        opacity: 0.7;
    }

    body.dark .preview-drag-icon,
    body[data-panel-id="admin"].dark .preview-drag-icon {
        color: #000;
    }

    .preview-item {
        cursor: grab;
    }

    .preview-item:active {
        cursor: grabbing;
    }

    .preview-item-dragging {
        opacity: 0.5;
        transform: scale(0.95);
    }

    .preview-item-dragover {
        border-color: var(--theme-btn-primary, #fbbf24) !important;
        background: rgba(74, 144, 226, 0.1);
        transform: scale(1.05);
    }

    body:not([data-admin-theme]) .preview-item-dragover {
        border-color: #fbbf24 !important;
        background: rgba(251, 191, 36, 0.1);
    }

    body.dark .preview-item-dragover,
    body[data-panel-id="admin"].dark .preview-item-dragover {
        background: rgba(74, 144, 226, 0.15);
    }

    .preview-info {
        padding: 10px;
        background: transparent;
        border: 1px solid #000;
        border-radius: 6px;
        text-align: center;
        margin-top: 10px;
        font-size: 13px;
        font-weight: 500;
        color: var(--color-text, #1D2229);
    }

    body.dark .preview-info,
    body[data-panel-id="admin"].dark .preview-info {
        border-color: #4D5965;
        color: #e5e7eb;
    }

    .preview-info strong {
        color: var(--theme-btn-primary, #fbbf24);
        font-weight: 700;
    }

    body[data-admin-theme] .copy-name-icon {
        color: var(--theme-btn-primary, #4A90E2) !important;
    }

    body[data-admin-theme] .copy-name-icon:hover {
        color: var(--theme-btn-primary-hover, #357ABD) !important;
        background-color: rgba(74, 144, 226, 0.1) !important;
    }

    body[data-admin-theme] .file-upload-input::file-selector-button {
        background: var(--theme-btn-primary, #4A90E2) !important;
        color: #fff !important;
    }

    body[data-admin-theme] .file-upload-input::file-selector-button:hover {
        background: var(--theme-btn-primary-hover, #357ABD) !important;
    }

    body[data-admin-theme] .file-upload-input:hover {
        border-color: var(--theme-btn-primary, #4A90E2) !important;
    }

    body[data-admin-theme] .preview-item:hover {
        border-color: var(--theme-btn-primary, #4A90E2) !important;
    }

    body[data-admin-theme] .preview-btn-edit:hover {
        background: var(--theme-btn-primary, #4A90E2) !important;
        border-color: var(--theme-btn-primary, #4A90E2) !important;
    }

    body[data-admin-theme] .preview-item-dragover {
        border-color: var(--theme-btn-primary, #4A90E2) !important;
        background: rgba(74, 144, 226, 0.1) !important;
    }

    body[data-admin-theme] .preview-info strong {
        color: var(--theme-btn-primary, #4A90E2) !important;
    }

    body[data-admin-theme] .choices__list--dropdown .choices__item--choice:hover,
    body[data-admin-theme] .choices__list--dropdown .choices__item--choice.is-highlighted,
    body[data-admin-theme] .choices__list[aria-expanded] .choices__item--choice:hover,
    body[data-admin-theme] .choices__list[aria-expanded] .choices__item--choice.is-highlighted,
    body[data-admin-theme] .choices__list--dropdown .choices__item--selectable:hover,
    body[data-admin-theme] .choices__list--dropdown .choices__item--selectable.is-highlighted,
    body[data-admin-theme] .choices__list[aria-expanded] .choices__item--selectable:hover,
    body[data-admin-theme] .choices__list[aria-expanded] .choices__item--selectable.is-highlighted {
        background-color: var(--theme-btn-primary, #4A90E2) !important;
        color: #fff !important;
    }

    body[data-admin-theme]:not(.dark) *,
    body[data-admin-theme]:not(.dark) *::before,
    body[data-admin-theme]:not(.dark) *::after {
        border-color: var(--theme-border, #D3DAE3) !important;
    }
    
    body[data-admin-theme]:not(.dark) .fi-sidebar *,
    body[data-admin-theme]:not(.dark) .fi-sidebar *::before,
    body[data-admin-theme]:not(.dark) .fi-sidebar *::after {
        border-color: rgba(255, 255, 255, 0.1) !important;
    }

    .admin-theme-btn {
        background-color: var(--theme-btn-primary, #4A90E2) !important;
        color: #fff !important;
        border: 2px solid var(--theme-btn-primary, #4A90E2) !important;
    }

    .admin-theme-btn:hover {
        background-color: var(--theme-btn-primary-hover, #357ABD) !important;
        border-color: var(--theme-btn-primary-hover, #357ABD) !important;
    }

    body:not([data-admin-theme]) .admin-theme-btn {
        background-color: #fbbf24 !important;
        color: #000 !important;
        border: 2px solid #000 !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar,
    [data-admin-theme]:not(.dark) .fi-sidebar-nav,
    [data-admin-theme]:not(.dark) .fi-sidebar-header {
        background-color: var(--theme-sidebar-bg, #2F3A45) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-group-label,
    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-group-button span,
    [data-admin-theme]:not(.dark) .fi-sidebar-brand span {
        color: rgba(255, 255, 255, 0.6) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-item:not(.fi-sidebar-item-active):not(.fi-active) .fi-sidebar-item-label {
        color: rgba(255, 255, 255, 0.7) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-item:not(.fi-sidebar-item-active):not(.fi-active) svg {
        color: rgba(255, 255, 255, 0.45) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar .fi-icon-btn-icon {
        color: rgba(255, 255, 255, 0.5) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar-item-button:hover,
    [data-admin-theme]:not(.dark) .fi-sidebar-nav-flat-item-button:hover {
        background-color: var(--theme-sidebar-hover, #394754) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar-item-active .fi-sidebar-item-button,
    [data-admin-theme]:not(.dark) .fi-sidebar-nav-flat-item-active .fi-sidebar-nav-flat-item-button,
    [data-admin-theme]:not(.dark) .fi-sidebar li.fi-active .fi-sidebar-item-button,
    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-item.fi-active .fi-sidebar-item-button {
        background-color: var(--theme-sidebar-active, #3E4C59) !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-item:not(.fi-sidebar-item-active):not(.fi-active) .fi-sidebar-item-button {
        background-color: transparent !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar-item-active .fi-sidebar-item-label,
    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    [data-admin-theme]:not(.dark) .fi-sidebar li.fi-active .fi-sidebar-item-label {
        color: #FFFFFF !important;
    }

    [data-admin-theme]:not(.dark) .fi-sidebar-item-active svg,
    [data-admin-theme]:not(.dark) .fi-sidebar .fi-sidebar-item.fi-active svg,
    [data-admin-theme]:not(.dark) .fi-sidebar li.fi-active svg {
        color: #FFFFFF !important;
    }

    html {
        overflow-y: auto !important;
    }
    
    html,
    html[data-admin-theme],
    html:has(body[data-panel-id="admin"]),
    html:has(body[data-panel-id]) {
        overflow-y: auto !important;
        overflow-x: auto !important;
    }
    
    html[style],
    html[style*="overflow"] {
        overflow-y: auto !important;
    }

    body[data-panel-id="admin"],
    body[data-panel-id="admin"] * {
        backface-visibility: hidden !important;
        -webkit-backface-visibility: hidden !important;
        -moz-backface-visibility: hidden !important;
        -webkit-font-smoothing: antialiased !important;
        -moz-osx-font-smoothing: grayscale !important;
    }

    body[data-panel-id="admin"] .fi-main,
    body[data-panel-id="admin"] .fi-ta,
    body[data-panel-id="admin"] .fi-ta-ctn {
        will-change: auto !important;
        contain: layout style paint !important;
    }

    /* ONLY for old-products page - fixed table layout */
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tr {
        transition: none !important;
        animation: none !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table {
        table-layout: fixed !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td {
        box-sizing: border-box !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(1),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(1) {
        width: 50px !important;
        min-width: 50px !important;
        max-width: 50px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(2),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(2) {
        width: 170px !important;
        min-width: 170px !important;
        max-width: 170px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(3),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(3) {
        width: 490px !important;
        min-width: 490px !important;
        max-width: 490px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(4),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(4) {
        width: 320px !important;
        min-width: 320px !important;
        max-width: 320px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(5),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(5) {
        width: 160px !important;
        min-width: 160px !important;
        max-width: 160px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(6),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(6) {
        width: 170px !important;
        min-width: 170px !important;
        max-width: 170px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(7),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(7) {
        width: 170px !important;
        min-width: 170px !important;
        max-width: 170px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(8),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(8) {
        width: 150px !important;
        min-width: 150px !important;
        max-width: 150px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(9),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(9) {
        width: 120px !important;
        min-width: 120px !important;
        max-width: 120px !important;
    }

    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table th:nth-child(10),
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table td:nth-child(10) {
        width: 200px !important;
        min-width: 200px !important;
        max-width: 200px !important;
    }
    
    /* Padding для содержимого ячеек таблицы */
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tbody td .fi-ta-text,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tbody td .fi-ta-text-item,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table tbody td .fi-ta-text > div {
        padding: 10px !important;
    }
    
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead th,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead th[style],
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead th > *,
    body[data-panel-id="admin"][data-route="filament.admin.resources.old-products.index"] .fi-ta-table thead th > *[style] {
        padding: 10px !important;
    }
    
    /* ========================================
       СТАБИЛИЗАЦИЯ ВЕРСТКИ ФОРМЫ РЕДАКТИРОВАНИЯ
       ======================================== */
    
    /* Фиксированные размеры для формы редактирования товара */
    body[data-panel-id="admin"][data-route*="old-products"][data-route*="edit"] .fi-fo-field-wrp,
    body[data-panel-id="admin"][data-route*="old-products"][data-route*="create"] .fi-fo-field-wrp {
        min-height: 0;
        transition: none !important;
    }
    
    /* Стабильная высота для контейнеров изображений */
    .avatar-preview-wrapper {
        min-height: 420px;
        transition: none !important;
    }
    
    .gallery-manager-wrapper {
        min-height: 200px;
        transition: none !important;
    }
    
    .croppable-file-upload-wrapper {
        min-height: 80px;
        transition: none !important;
    }
    
    /* Предотвращаем прыжки при загрузке Livewire */
    [wire\:loading] {
        min-height: inherit;
    }
    
    /* Стабильная сетка для главной формы */
    body[data-panel-id="admin"][data-route*="old-products"] .fi-fo-component-ctn {
        contain: layout style;
    }
    
    /* Фиксированная ширина для колонок формы */
    body[data-panel-id="admin"][data-route*="old-products"][data-route*="edit"] .fi-fo > .fi-fo-component-ctn > .grid {
        grid-template-columns: 1fr 400px !important;
        gap: 1.5rem !important;
    }
    
    @media (max-width: 1024px) {
        body[data-panel-id="admin"][data-route*="old-products"][data-route*="edit"] .fi-fo > .fi-fo-component-ctn > .grid {
            grid-template-columns: 1fr !important;
        }
    }
    
    /* Предотвращаем CLS (Cumulative Layout Shift) для изображений */
    .gallery-image,
    .preview-image,
    .avatar-preview-wrapper img {
        aspect-ratio: 3/4;
        object-fit: contain;
        background: #f5f5f5;
    }
    
    body.dark .gallery-image,
    body.dark .preview-image,
    body[data-panel-id="admin"].dark .gallery-image,
    body[data-panel-id="admin"].dark .preview-image {
        background: #1f2937;
    }
    
    /* Кнопка "Скачать фото" — всегда чёрный текст и иконки */
    .fi-btn.fi-btn-color-info,
    .fi-btn.fi-color-info {
        background: #3b82f6 !important;
        color: #000 !important;
    }
    .fi-btn.fi-btn-color-info .fi-btn-label,
    .fi-btn.fi-color-info .fi-btn-label {
        color: #000 !important;
    }
    .fi-btn.fi-btn-color-info .fi-btn-icon,
    .fi-btn.fi-btn-color-info svg,
    .fi-btn.fi-color-info .fi-btn-icon,
    .fi-btn.fi-color-info svg {
        color: #000 !important;
    }

    /* Плавные переходы только для интерактивных элементов */
    .gallery-item,
    .preview-item,
    .gallery-btn,
    .preview-btn {
        transition: border-color 0.15s ease, transform 0.15s ease, opacity 0.15s ease !important;
    }
    
    /* Убираем transition для контейнеров */
    .gallery-grid,
    .preview-grid,
    .fi-fo-field-wrp,
    .fi-fo-component-ctn {
        transition: none !important;
    }
</style>

