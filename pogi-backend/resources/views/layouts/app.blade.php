<!DOCTYPE html>
<html lang="id" class="h-full bg-[#f4f7f6]">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Konsol pemantauan kecukupan 160 SKP dan pengurusan rekomendasi SIP Dokter Spesialis Obstetri & Ginekologi se-Indonesia — Pengurus Pusat POGI.">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
  
  <!-- Tailwind CSS CDN dengan fallback bundel lokal -->
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/tailwind.bundle.css') }}">
  
  <!-- Leaflet.js CDN for Interactive Vector Map -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>

  <!-- jQuery & Select2 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js" integrity="sha384-d3UHjPdzJkZuk5H3qKYMLRyWLAQBJbby2yr2Q58hXXtAGF8RSNO9jpLDlKKPv5v3" crossorigin="anonymous"></script>

  <!-- SheetJS (Excel XLSX Import & Export - deferred agar tidak render-blocking) -->
  <script defer src="/js/vendor/xlsx.full.min.js" onerror="var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js';document.head.appendChild(s);"></script>
  
  <!-- Core Styles & Reusable Drawer-Bottom Component -->
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/style.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('css/drawer-bottom.css') }}">
  <style>
    /* =========================================================
       Select2 Custom Tailwind Theme (Matching POGI SKP Tracker)
       ========================================================= */
    .select2-container {
      width: 100%;
      display: block;
    }
    .select2-container:has(> .select2-dropdown) {
      width: auto !important;
      max-width: calc(100vw - 16px) !important;
    }
    .select2-container.select2-container--inline-auto {
      width: auto !important;
      min-width: 155px !important;
      max-width: 100% !important;
      display: inline-block !important;
      vertical-align: middle !important;
    }
    .select2-container.select2-container--compact {
      width: auto !important;
      min-width: 70px !important;
      display: inline-block !important;
      vertical-align: middle !important;
    }
    .select2-container.select2-container--compact .select2-selection--single {
      height: 30px !important;
      border-radius: 0.625rem !important;
      padding: 0 2px !important;
      background: var(--neu-input-bg) !important;
      border: 1px solid var(--neu-input-border) !important;
      box-shadow: inset 2px 2px 4px rgba(148, 163, 184, 0.30), inset -2px -2px 4px rgba(255, 255, 255, 0.92) !important;
    }
    .select2-container.select2-container--compact .select2-selection--single .select2-selection__rendered {
      font-size: 11px !important;
      font-weight: 700 !important;
      line-height: 28px !important;
      padding-left: 8px !important;
      padding-right: 22px !important;
    }
    .select2-container.select2-container--pill {
      min-width: 108px !important;
    }
    .select2-container.select2-container--pill .select2-selection--single {
      height: 26px !important;
      border-radius: 9999px !important;
      padding: 0 4px !important;
    }
    .select2-container.select2-container--pill .select2-selection--single .select2-selection__rendered {
      font-size: 10px !important;
      font-weight: 800 !important;
      line-height: 24px !important;
      padding-left: 8px !important;
      padding-right: 20px !important;
    }
    .select2-container .select2-selection--single {
      height: 38px !important;
      background: var(--neu-input-bg) !important;
      border: 1px solid var(--neu-input-border) !important;
      box-shadow: var(--neu-input-shadow) !important;
      border-radius: 0.75rem !important; /* rounded-xl (12px) */
      display: flex !important;
      align-items: center !important;
      padding: 0 4px !important;
      outline: none !important;
      transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out, background-color 0.15s ease-in-out !important;
      box-sizing: border-box !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
      color: #1e293b !important; /* text-slate-800 */
      font-size: 0.75rem !important; /* text-xs (12px) */
      font-weight: 600 !important; /* font-semibold */
      line-height: 36px !important;
      padding-left: 8px !important;
      padding-right: 28px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
      color: #94a3b8 !important; /* text-slate-400 */
      font-weight: 500 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 100% !important;
      right: 8px !important;
      top: 0 !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow b {
      border-color: #64748b transparent transparent transparent !important;
      border-width: 5px 4px 0 4px !important;
    }
    .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
      border-color: transparent transparent #64748b transparent !important;
      border-width: 0 4px 5px 4px !important;
    }
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single {
      background: var(--neu-input-bg-focus) !important;
      border-color: rgba(22, 179, 172, 0.65) !important;
      box-shadow: var(--neu-input-shadow-focus) !important;
    }
    .select2-dropdown {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.88) 0%, rgba(240, 248, 253, 0.82) 100%) !important;
      backdrop-filter: blur(22px) saturate(165%) !important;
      -webkit-backdrop-filter: blur(22px) saturate(165%) !important;
      border: 1px solid rgba(255, 255, 255, 0.88) !important;
      border-radius: 0.875rem !important;
      box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
      overflow: hidden !important;
      z-index: 9999999 !important;
      font-family: inherit !important;
      padding-top: 4px !important;
      padding-bottom: 4px !important;
    }
    .select2-container--default .select2-search--dropdown {
      padding: 6px 8px !important;
    }
    .select2-container--default .select2-search--dropdown .select2-search__field {
      background: var(--neu-input-bg) !important;
      border: 1px solid var(--neu-input-border) !important;
      box-shadow: var(--neu-input-shadow) !important;
      border-radius: 0.625rem !important;
      padding: 6px 10px !important;
      font-size: 0.75rem !important;
      outline: none !important;
      color: #1e293b !important;
      box-sizing: border-box !important;
      width: 100% !important;
    }
    .select2-container--default .select2-search--dropdown .select2-search__field:focus {
      background: var(--neu-input-bg-focus) !important;
      border-color: rgba(22, 179, 172, 0.65) !important;
      box-shadow: var(--neu-input-shadow-focus) !important;
    }
    .select2-results__option {
      padding: 7px 12px !important;
      font-size: 0.75rem !important;
      font-weight: 500 !important;
      color: #334155 !important;
      cursor: pointer !important;
    }
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
      background-color: #16b3ac !important;
      color: #ffffff !important;
    }
    .select2-container--default .select2-results__option[aria-selected="true"] {
      background-color: #f0fdf4 !important;
      color: #0d9488 !important;
      font-weight: 700 !important;
    }
    #interactiveIndonesiaMap {
      background-color: transparent !important;
    }
    .leaflet-container {
      background: transparent !important;
      font-family: inherit;
    }
    .leaflet-tooltip {
      background: #0f172a !important;
      color: #ffffff !important;
      border: 1px solid rgba(255,255,255,0.2) !important;
      border-radius: 10px !important;
      box-shadow: 0 10px 25px -5px rgba(0,0,0,0.3) !important;
      padding: 6px 12px !important;
      font-size: 11px !important;
    }
    .leaflet-tooltip-top:before {
      border-top-color: #0f172a !important;
    }

    /* Modal Sticky Header & Footer, Scrollable Body */
    .modal-dialog-scrollable {
      max-height: 90vh !important;
      display: flex !important;
      flex-direction: column !important;
      overflow: hidden !important;
    }
    .modal-header-sticky {
      flex-shrink: 0 !important;
      position: sticky !important;
      top: 0 !important;
      z-index: 20 !important;
    }
    .modal-body-scrollable {
      flex: 1 1 auto !important;
      overflow-y: auto !important;
      min-height: 0 !important;
    }
    .modal-footer-sticky {
      flex-shrink: 0 !important;
      position: sticky !important;
      bottom: 0 !important;
      z-index: 20 !important;
    }

    /* Utility: Hide scrollbar across all browsers globally so UI stays clean */
    html, body, main, * {
      -ms-overflow-style: none !important;
      scrollbar-width: none !important;
    }
    html::-webkit-scrollbar,
    body::-webkit-scrollbar,
    main::-webkit-scrollbar,
    *::-webkit-scrollbar,
    .no-scrollbar::-webkit-scrollbar,
    .scrollbar-none::-webkit-scrollbar {
      display: none !important;
      width: 0 !important;
      height: 0 !important;
    }
    .no-scrollbar,
    .scrollbar-none {
      -ms-overflow-style: none !important;
      scrollbar-width: none !important;
    }

    /* Tabel & kontainer horizontal (.overflow-x-auto): tampilkan scrollbar horizontal ramping agar mudah digeser di desktop & mobile */
    .overflow-x-auto {
      overflow-x: auto !important;
      max-width: 100%;
      -webkit-overflow-scrolling: touch;
      overscroll-behavior-x: contain;
      scrollbar-width: thin !important;
      scrollbar-color: rgba(15, 118, 110, 0.42) rgba(226, 232, 240, 0.72) !important;
      -ms-overflow-style: auto !important;
    }
    .overflow-x-auto::-webkit-scrollbar {
      display: block !important;
      height: 8px !important;
      width: 6px !important;
    }
    .overflow-x-auto::-webkit-scrollbar-track {
      background: rgba(226, 232, 240, 0.72) !important;
      border-radius: 9999px !important;
    }
    .overflow-x-auto::-webkit-scrollbar-thumb {
      background: rgba(15, 118, 110, 0.42) !important;
      border-radius: 9999px !important;
    }
    .overflow-x-auto::-webkit-scrollbar-thumb:hover {
      background: rgba(15, 118, 110, 0.68) !important;
    }

    @media (max-width: 639.98px) {
      /* Global Mobile Responsive Guardrails */
      html, body, main {
        overflow-x: hidden !important;
        max-width: 100vw !important;
      }
      main {
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
      }
      main .neu-surface,
      main .neu-card-interactive {
        border-radius: 1.25rem !important;
      }
      main select,
      main input,
      main textarea {
        max-width: 100% !important;
      }
      input::placeholder,
      textarea::placeholder {
        font-size: 11px !important;
      }
      .select2-container {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
      }
      .pogi-select2-portal-open,
      .select2-container--open:has(> .select2-dropdown) {
        position: fixed !important;
        inset: 0 !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100dvh !important;
        max-width: 100vw !important;
        background: rgba(15, 23, 42, 0.45) !important;
        z-index: 10050 !important;
      }
      .pogi-select2-portal-open .select2-dropdown,
      .select2-container--open:has(> .select2-dropdown) .select2-dropdown {
        position: fixed !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        top: auto !important;
        width: 100% !important;
        max-width: 100vw !important;
        border: none !important;
        border-radius: 24px 24px 0 0 !important;
        padding: 12px 16px 20px 16px !important;
        background: #ffffff !important;
        box-shadow: 0 -10px 35px rgba(15, 23, 42, 0.22) !important;
        max-height: 75dvh !important;
        display: flex !important;
        flex-direction: column !important;
        z-index: 10051 !important;
      }
      .pogi-select2-portal-open .select2-results__options,
      .select2-container--open:has(> .select2-dropdown) .select2-results__options {
        max-height: 55dvh !important;
        overflow-y: auto !important;
      }
      .pogi-select2-portal-open .select2-results__option,
      .select2-container--open:has(> .select2-dropdown) .select2-results__option {
        padding: 11px 14px !important;
        border-radius: 12px !important;
        font-size: 13px !important;
      }
      [data-mobile-filter-drawer] > div {
        min-width: 0 !important;
        max-width: 100% !important;
      }
      .pogi-filter-drawer-body {
        display: flex !important;
        flex-direction: column !important;
        gap: 0.875rem !important;
      }
      .pogi-filter-drawer-body > * {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
      }
    }
    /* =====================================================================
     * Global Unified Glassmorphism Design System — POGI SKP Tracker
     * Satu bahasa visual frosted-glass yang konsisten di seluruh komponen,
     * halaman, tabel, form, modal, drawer, dan sidebar.
     * ===================================================================== */
    :root {
      --glass-surface: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(255, 255, 255, 0.46) 100%);
      --glass-surface-strong: linear-gradient(135deg, rgba(255, 255, 255, 0.84) 0%, rgba(244, 250, 253, 0.72) 100%);
      --glass-subtle: rgba(255, 255, 255, 0.40);
      --glass-input: rgba(255, 255, 255, 0.44);
      --glass-border: rgba(255, 255, 255, 0.78);
      --glass-border-hover: rgba(22, 179, 172, 0.52);
      --glass-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.88);
      --glass-shadow-hover: 0 16px 36px -12px rgba(22, 179, 172, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.95);
      --neu-input-bg: #eef3f8;
      --neu-input-bg-focus: #f4f8fc;
      --neu-input-border: rgba(255, 255, 255, 0.78);
      --neu-input-shadow: inset 3px 3px 7px rgba(148, 163, 184, 0.34), inset -3px -3px 7px rgba(255, 255, 255, 0.94);
      --neu-input-shadow-focus: inset 2px 2px 5px rgba(22, 179, 172, 0.16), inset -2px -2px 5px rgba(255, 255, 255, 0.96), 0 0 0 3px rgba(22, 179, 172, 0.15);
    }
    body, main {
      overflow-x: hidden;
      background-color: #ebf1f6 !important;
      background-image:
        radial-gradient(at 10% 8%, rgba(22, 179, 172, 0.17) 0px, transparent 48%),
        radial-gradient(at 88% 12%, rgba(56, 189, 248, 0.16) 0px, transparent 44%),
        radial-gradient(at 52% 92%, rgba(16, 185, 129, 0.11) 0px, transparent 52%),
        radial-gradient(at 85% 78%, rgba(99, 102, 241, 0.06) 0px, transparent 40%) !important;
      background-attachment: fixed !important;
    }
    .neu-surface,
    .glass-surface {
      background: var(--glass-surface) !important;
      backdrop-filter: blur(18px) saturate(160%);
      -webkit-backdrop-filter: blur(18px) saturate(160%);
      border: 1px solid var(--glass-border) !important;
      box-shadow: var(--glass-shadow) !important;
    }
    .neu-card-interactive,
    .glass-card-interactive {
      background: var(--glass-surface) !important;
      backdrop-filter: blur(18px) saturate(160%);
      -webkit-backdrop-filter: blur(18px) saturate(160%);
      border: 1px solid var(--glass-border) !important;
      box-shadow: var(--glass-shadow) !important;
      transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, border-color 0.22s ease, background-color 0.22s ease;
    }
    .neu-card-interactive:hover,
    .glass-card-interactive:hover {
      transform: translateY(-2px);
      background: var(--glass-surface-strong) !important;
      border-color: var(--glass-border-hover) !important;
      box-shadow: var(--glass-shadow-hover) !important;
    }
    .neu-card-interactive:active,
    .glass-card-interactive:active {
      transform: translateY(0) scale(0.992);
    }
    .neu-inset,
    .glass-inset {
      background: var(--glass-subtle) !important;
      backdrop-filter: blur(12px) saturate(145%);
      -webkit-backdrop-filter: blur(12px) saturate(145%);
      border: 1px solid rgba(255, 255, 255, 0.72) !important;
      box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.04), 0 1px 0 rgba(255, 255, 255, 0.7) !important;
    }
    .neu-icon-well,
    .glass-icon-well {
      background: rgba(255, 255, 255, 0.68) !important;
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.85) !important;
      box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    .neu-hero {
      background: linear-gradient(135deg, rgba(6, 56, 50, 0.9) 0%, rgba(9, 74, 67, 0.86) 52%, rgba(5, 38, 35, 0.92) 100%);
      backdrop-filter: blur(20px) saturate(155%);
      -webkit-backdrop-filter: blur(20px) saturate(155%);
      border: 1px solid rgba(255, 255, 255, 0.22);
      box-shadow: 0 20px 44px -16px rgba(6, 51, 47, 0.42), inset 0 1px 0 rgba(255, 255, 255, 0.24);
      position: relative;
      overflow: hidden;
    }
    /* Unifikasi Glassmorphism murni ke seluruh kartu, sub-kartu, tabel, input, dan kontainer di seluruh halaman */
    main .bg-white.rounded-2xl,
    main .bg-white.rounded-3xl,
    main .bg-white.rounded-xl {
      background: var(--glass-surface) !important;
      backdrop-filter: blur(18px) saturate(160%);
      -webkit-backdrop-filter: blur(18px) saturate(160%);
      border-color: var(--glass-border) !important;
      box-shadow: var(--glass-shadow) !important;
    }
    /* Semantic Tinted Glassmorphism KPI Cards (Warna-warni sesuai judul & makna KPI) */
    main .glass-kpi-sky,
    main .glass-kpi-teal,
    main .glass-kpi-emerald,
    main .glass-kpi-amber,
    main .glass-kpi-rose,
    main .glass-kpi-indigo {
      backdrop-filter: blur(18px) saturate(165%) !important;
      -webkit-backdrop-filter: blur(18px) saturate(165%) !important;
    }
    main .glass-kpi-sky {
      background: linear-gradient(135deg, rgba(224, 242, 254, 0.82) 0%, rgba(255, 255, 255, 0.56) 100%) !important;
      border-color: rgba(125, 211, 252, 0.65) !important;
      box-shadow: 0 10px 28px -10px rgba(2, 132, 199, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main .glass-kpi-teal {
      background: linear-gradient(135deg, rgba(204, 251, 241, 0.80) 0%, rgba(255, 255, 255, 0.56) 100%) !important;
      border-color: rgba(94, 234, 212, 0.65) !important;
      box-shadow: 0 10px 28px -10px rgba(13, 148, 136, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main .glass-kpi-emerald {
      background: linear-gradient(135deg, rgba(209, 250, 229, 0.82) 0%, rgba(255, 255, 255, 0.56) 100%) !important;
      border-color: rgba(110, 231, 183, 0.65) !important;
      box-shadow: 0 10px 28px -10px rgba(5, 150, 105, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main .glass-kpi-amber {
      background: linear-gradient(135deg, rgba(254, 243, 199, 0.84) 0%, rgba(255, 255, 255, 0.56) 100%) !important;
      border-color: rgba(252, 211, 77, 0.68) !important;
      box-shadow: 0 10px 28px -10px rgba(217, 119, 6, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main .glass-kpi-rose {
      background: linear-gradient(135deg, rgba(255, 228, 230, 0.84) 0%, rgba(255, 255, 255, 0.56) 100%) !important;
      border-color: rgba(253, 164, 175, 0.68) !important;
      box-shadow: 0 10px 28px -10px rgba(225, 29, 72, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main .glass-kpi-indigo {
      background: linear-gradient(135deg, rgba(224, 231, 255, 0.82) 0%, rgba(255, 255, 255, 0.56) 100%) !important;
      border-color: rgba(165, 180, 252, 0.65) !important;
      box-shadow: 0 10px 28px -10px rgba(79, 70, 229, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main .bg-slate-50.rounded-xl,
    main .bg-slate-50.rounded-2xl,
    main .bg-slate-50\/80,
    main .bg-slate-50\/90,
    main .bg-slate-100.rounded-xl,
    main .bg-slate-100.rounded-2xl,
    main .bg-slate-100\/90 {
      background: var(--glass-subtle) !important;
      border-color: rgba(255, 255, 255, 0.68) !important;
    }
    main table thead {
      background: rgba(255, 255, 255, 0.46) !important;
      border-color: rgba(255, 255, 255, 0.72) !important;
    }
    main table tbody tr:hover {
      background: rgba(255, 255, 255, 0.56) !important;
    }
    /* Standar Form Master Dokter: label, input, select2, dan textarea seragam di seluruh halaman, modal & drawer */
    main form label:not(:has(input[type="checkbox"])):not(:has(input[type="radio"])),
    .pogi-modal-card label:not(:has(input[type="checkbox"])):not(:has(input[type="radio"])),
    .pogi-drawer-sheet label:not(:has(input[type="checkbox"])):not(:has(input[type="radio"])) {
      font-size: 0.75rem;
      font-weight: 700;
      color: #334155;
      margin-bottom: 0.375rem;
    }
    body input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),
    body select,
    body textarea {
      background-color: var(--neu-input-bg) !important;
      border: 1px solid var(--neu-input-border) !important;
      box-shadow: var(--neu-input-shadow) !important;
      border-radius: 0.75rem !important;
      color: #1e293b;
      transition: box-shadow 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
    }
    .pogi-modal-card input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),
    .pogi-drawer-sheet input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),
    .pogi-modal-card textarea,
    .pogi-drawer-sheet textarea {
      padding-top: 0.625rem;
      padding-bottom: 0.625rem;
      font-size: 0.75rem;
      font-weight: 600;
    }
    body input[type="date"] {
      min-height: 38px !important;
      line-height: 1.4 !important;
    }
    body input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]):focus,
    body select:focus,
    body textarea:focus {
      background-color: var(--neu-input-bg-focus) !important;
      border-color: rgba(22, 179, 172, 0.65) !important;
      box-shadow: var(--neu-input-shadow-focus) !important;
      outline: none !important;
    }
    /* Glassmorphism untuk seluruh tombol Filter, Aksi, Pagination & CTA (kecuali underline tabs .border-b-2 & dark hero) */
    main button.bg-white:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main a.bg-white:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main button.bg-slate-50:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main a.bg-slate-50:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main button.bg-slate-100:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main a.bg-slate-100:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main button[class*="bg-white/"]:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    main a[class*="bg-white/"]:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab),
    .pogi-modal-card button.bg-white:not(.border-b-2),
    .pogi-modal-card button.bg-slate-100:not(.border-b-2) {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.52) 0%, rgba(241, 248, 252, 0.28) 100%) !important;
      backdrop-filter: blur(14px) saturate(165%);
      -webkit-backdrop-filter: blur(14px) saturate(165%);
      border: 1px solid rgba(148, 163, 184, 0.26) !important;
      box-shadow: 0 4px 14px -4px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    main button.bg-white:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main a.bg-white:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main button.bg-slate-50:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main a.bg-slate-50:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main button.bg-slate-100:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main a.bg-slate-100:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main button[class*="bg-white/"]:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    main a[class*="bg-white/"]:not(.border-b-2):not(.pogi-hero-btn):not(.pogi-hero-tab):hover,
    .pogi-modal-card button.bg-white:not(.border-b-2):hover,
    .pogi-modal-card button.bg-slate-100:not(.border-b-2):hover {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.78) 0%, rgba(240, 253, 250, 0.58) 100%) !important;
      border-color: rgba(22, 179, 172, 0.46) !important;
      box-shadow: 0 8px 18px -6px rgba(22, 179, 172, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.98) !important;
    }
    main button[class*="bg-[#16b3ac]"],
    main a[class*="bg-[#16b3ac]"],
    main button[class*="bg-[#0f766e]"],
    main a[class*="bg-[#0f766e]"],
    .pogi-modal-card button[class*="bg-[#16b3ac]"],
    .pogi-modal-card button[class*="bg-[#0f766e]"] {
      background: linear-gradient(135deg, rgba(22, 179, 172, 0.88) 0%, rgba(15, 118, 110, 0.92) 100%) !important;
      backdrop-filter: blur(12px) saturate(160%);
      -webkit-backdrop-filter: blur(12px) saturate(160%);
      border: 1px solid rgba(255, 255, 255, 0.36) !important;
      box-shadow: 0 8px 20px -6px rgba(15, 118, 110, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.38) !important;
    }
    main button:not(.border-b-2):is([class*="bg-teal-50"], [class*="bg-emerald-50"], [class*="bg-sky-50"], [class*="bg-amber-50"], [class*="bg-rose-50"], [class*="bg-indigo-50"]):not([class*="-500"]),
    main a:not(.border-b-2):is([class*="bg-teal-50"], [class*="bg-emerald-50"], [class*="bg-sky-50"], [class*="bg-amber-50"], [class*="bg-rose-50"], [class*="bg-indigo-50"]):not([class*="-500"]),
    .pogi-modal-card button:not(.border-b-2):is([class*="bg-teal-50"], [class*="bg-emerald-50"], [class*="bg-sky-50"], [class*="bg-amber-50"], [class*="bg-rose-50"], [class*="bg-indigo-50"]):not([class*="-500"]) {
      backdrop-filter: blur(12px) saturate(165%);
      -webkit-backdrop-filter: blur(12px) saturate(165%);
      box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.88);
    }
    /* Standar Ukuran Tombol Konsisten di Seluruh Halaman (Tabel, Kartu Mobile & Aksi) */
    main table tbody button:not(.pogi-ghost-btn):not(.rounded-full),
    main table tbody a[class*="rounded-"]:not(.pogi-ghost-btn):not(.rounded-full) {
      min-height: 34px;
      height: 34px;
      padding-top: 0;
      padding-bottom: 0;
      padding-left: 0.75rem;
      padding-right: 0.75rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.375rem;
      white-space: nowrap;
      line-height: 1;
    }
    main table tbody button .material-symbols-outlined,
    main table tbody a[class*="rounded-"] .material-symbols-outlined {
      font-size: 15px !important;
      line-height: 1 !important;
    }
    main .md\:hidden button[class*="rounded-xl"]:not(.pogi-ghost-btn):not([class*="w-8"]):not([class*="w-9"]):not([class*="w-10"]),
    main .md\:hidden a[class*="rounded-xl"]:not(.pogi-ghost-btn):not([class*="w-8"]):not([class*="w-9"]):not([class*="w-10"]) {
      min-height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.375rem;
      line-height: 1.15;
    }
    main .md\:hidden button[class*="rounded-xl"] .material-symbols-outlined,
    main .md\:hidden a[class*="rounded-xl"] .material-symbols-outlined {
      font-size: 16px !important;
      line-height: 1 !important;
    }
    /* Glassmorphism untuk seluruh pill badge (tab count, status SKP, verifikasi, persentase) */
    main span.rounded-full:not(.pogi-ghost-badge):is([class*="bg-emerald-50"], [class*="bg-emerald-100"], [class*="bg-teal-50"], [class*="bg-teal-100"], [class*="bg-amber-50"], [class*="bg-amber-100"], [class*="bg-rose-50"], [class*="bg-rose-100"], [class*="bg-sky-50"], [class*="bg-sky-100"], [class*="bg-indigo-50"], [class*="bg-indigo-100"], [class*="bg-slate-100"]):not([class*="-500"]),
    main span.rounded-lg:not(.pogi-ghost-badge):is([class*="bg-emerald-50"], [class*="bg-emerald-100"], [class*="bg-teal-50"], [class*="bg-teal-100"], [class*="bg-amber-50"], [class*="bg-amber-100"], [class*="bg-rose-50"], [class*="bg-rose-100"], [class*="bg-sky-50"], [class*="bg-sky-100"], [class*="bg-indigo-50"], [class*="bg-indigo-100"], [class*="bg-slate-100"]):not([class*="-500"]) {
      backdrop-filter: blur(8px) saturate(160%);
      -webkit-backdrop-filter: blur(8px) saturate(160%);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85), 0 2px 6px -2px rgba(15, 23, 42, 0.07);
    }
    /* Ghost / Borderless style untuk tombol Filter, Refresh, Action & Badge tanpa background/border */
    main .pogi-ghost-btn,
    main button.pogi-ghost-btn,
    main a.pogi-ghost-btn,
    main .pogi-ghost-badge {
      background: transparent !important;
      background-image: none !important;
      backdrop-filter: none !important;
      -webkit-backdrop-filter: none !important;
      border: none !important;
      box-shadow: none !important;
    }
    main .pogi-ghost-btn:hover,
    main button.pogi-ghost-btn:hover,
    main a.pogi-ghost-btn:hover {
      background: rgba(15, 118, 110, 0.08) !important;
    }
    /* Ikon badge di header modal/drawer, section heading, & kartu tanpa background, shadow, dan border */
    main .neu-icon-well,
    main .glass-icon-well,
    .pogi-icon-plain,
    .pogi-modal-card .pogi-drawer-header [id$="IconWrap"],
    .pogi-drawer-sheet .pogi-drawer-header [id$="IconWrap"],
    main div[class*="w-"][class*="h-"][class*="rounded-"]:has(> .material-symbols-outlined:only-child),
    main span[class*="w-"][class*="h-"][class*="rounded-"]:has(> .material-symbols-outlined:only-child),
    .pogi-modal-card div[class*="w-"][class*="h-"][class*="rounded-"]:has(> .material-symbols-outlined:only-child),
    .pogi-modal-card span[class*="w-"][class*="h-"][class*="rounded-"]:has(> .material-symbols-outlined:only-child),
    .pogi-drawer-sheet div[class*="w-"][class*="h-"][class*="rounded-"]:has(> .material-symbols-outlined:only-child),
    .pogi-drawer-sheet span[class*="w-"][class*="h-"][class*="rounded-"]:has(> .material-symbols-outlined:only-child) {
      background: transparent !important;
      background-image: none !important;
      backdrop-filter: none !important;
      -webkit-backdrop-filter: none !important;
      border: none !important;
      box-shadow: none !important;
    }
    #doctorQuickActionModal,
    #rowActionMenu {
      background: var(--glass-surface-strong) !important;
      backdrop-filter: blur(24px) saturate(170%) !important;
      -webkit-backdrop-filter: blur(24px) saturate(170%) !important;
      border-color: rgba(255, 255, 255, 0.86) !important;
      box-shadow: 0 22px 48px -12px rgba(15, 23, 42, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.92) !important;
    }
    /* Peningkatan rasio kontras WCAG AA untuk teks sekunder di atas kanvas #ebf1f6 */
    main .text-slate-400 {
      color: #64748b !important;
    }
    @media (min-width: 1024px) {
      #appSidebar {
        transition: width 0.22s ease, transform 0.3s ease-in-out;
      }
      #appSidebar.sidebar-mini {
        width: 4.75rem !important;
      }
      #appSidebar.sidebar-mini .sidebar-brand-text,
      #appSidebar.sidebar-mini .uppercase,
      #appSidebar.sidebar-mini .nav-item > span:not(.material-symbols-outlined),
      #appSidebar.sidebar-mini .nav-item > span.flex > span:not(.material-symbols-outlined),
      #appSidebar.sidebar-mini .nav-item > .material-symbols-outlined.shrink-0,
      #appSidebar.sidebar-mini #sidebarUserInfo,
      #appSidebar.sidebar-mini #sidebarLogoutBtn {
        display: none !important;
      }
      #appSidebar.sidebar-mini .nav-item {
        justify-content: center !important;
        padding-left: 0.5rem !important;
        padding-right: 0.5rem !important;
      }
      #appSidebar.sidebar-mini #sidebarHeaderRow {
        flex-direction: column;
        justify-content: center;
        gap: 0.5rem;
        padding-left: 0.5rem;
        padding-right: 0.5rem;
      }
      #appSidebar.sidebar-mini #sidebarUserProfileCard {
        justify-content: center !important;
        padding: 0.375rem !important;
      }
    }
  </style>
  @yield('styles')
</head>
<body class="h-full bg-[#ebf1f6] text-slate-800 antialiased font-sans">
  <!-- Skip to main content (WCAG 2.4.1 / a11y-skip-link-heading-order) -->
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[10001] focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-[#0d9488] focus:text-white focus:font-extrabold focus:text-xs focus:shadow-xl">
    Lewati ke konten utama
  </a>
  <!-- Mobile Backdrop Overlay -->
  <div id="sidebarOverlay" onclick="toggleMobileSidebar(false)" class="fixed inset-0 bg-slate-900/45 backdrop-blur-sm z-40 hidden pointer-events-none transition-opacity lg:hidden"></div>

  <div class="flex min-h-dvh lg:h-screen lg:overflow-hidden">
    <!-- APP SIDEBAR -->
    @include('layouts.sidebar')

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0 lg:overflow-hidden">
      <!-- Top Sticky Header -->
      @include('layouts.header')

      <!-- Main Body Scrollable View -->
      <main id="main-content" tabindex="-1" class="flex-1 lg:overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6 page-fade-in focus:outline-none">
        @yield('content')
      </main>
    </div>
  </div>

  <!-- Global Application Modals (Outside Main Stacking Context for Full Viewport Overlay) -->
  @yield('modals')

  @php
    $pogiAuthUserPayload = [
      'id'     => Auth::id() ?? 'auth-user',
      'name'   => Auth::user()?->full_name ?? Auth::user()?->name ?? 'Super Admin',
      'email'  => Auth::user()?->email ?? '',
      'role'   => Auth::user()?->role ?? 'SUPER_ADMIN',
      'branch' => Auth::user()?->branch ?? 'Pusat',
    ];
    $pogiPermissionsPayload = \App\Support\Rbac::permissions();
    $pogiRbacRulesPayload = \App\Support\Rbac::uiRules();
    $pogiRoleMetaPayload = \App\Support\Rbac::roleMeta();
    $pogiRegulationPayload = $activeRegulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings();
  @endphp
  <script>
    window.AUTH_USER = @json($pogiAuthUserPayload);
    window.AUTH_PERMISSIONS = @json($pogiPermissionsPayload);
    window.AUTH_RBAC_RULES = @json($pogiRbacRulesPayload);
    window.AUTH_ROLE_META = @json($pogiRoleMetaPayload);
    window.ACTIVE_REGULATION_SETTINGS = @json($pogiRegulationPayload);
  </script>
  <!-- Core Scripts -->
  <script src="{{ \App\Support\AssetUrl::versioned('js/vendor/lottie.min.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pogi_lottie.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/drawer-bottom.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/navigation.js') }}"></script>
  @yield('scripts')
  @php
    $layoutRoleVal = Auth::user()?->role instanceof \App\Domain\Entities\SystemRole
      ? Auth::user()->role->value
      : strtoupper((string) (Auth::user()?->role ?? ''));
  @endphp
  @if(in_array($layoutRoleVal, ['DOKTER', 'USER_DOKTER'], true) && !Request::is('chat*'))
    @include('partials.doctor-chat-widget')
  @endif
  @include('partials.mobile-bottom-nav')
</body>
</html>
