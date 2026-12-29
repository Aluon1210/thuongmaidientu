{{-- VH-17. Co bam toi thieu 24px: nut kieu chu, nut sap xep cot va nut bo chon cua Filament chi cao 16-22px.
     The chuyen trang xuong dong thay vi cuon ngang, de man hinh hep khong co the bi khuat. --}}
<style>
    .fi-tabs { flex-wrap: wrap; }
    .fi-link, .fi-ta-header-cell-sort-btn { min-height: 1.5rem; }
    .fi-select-input-value-remove-btn { display: inline-flex; min-width: 1.5rem; min-height: 1.5rem; align-items: center; justify-content: center; }

    /* VH-18: duoi 640px thanh tren cung chi giu nut thanh ben, o tim kiem, chuong, anh dai dien. */
    @media (max-width: 639px) {
        .fi-topbar .dv-thanh-tren, .fi-topbar-end > .nn { display: none; }
        .fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn { width: 2.5rem; height: 2.5rem; }
        .fi-topbar-end { flex: 1; min-width: 0; column-gap: 1rem; justify-content: flex-end; }
        .fi-topbar-end .fi-global-search-ctn, .fi-topbar-end .fi-global-search { flex: 1; min-width: 0; }
    }
    @media (min-width: 640px) {
        .dv-thanh-ben, .fi-dropdown-panel .nn--tai-khoan { display: none; }
    }
    .dv-thanh-ben .fi-dropdown-trigger, .dv-thanh-ben .fi-btn { width: 100%; justify-content: flex-start; text-align: start; }
</style>
