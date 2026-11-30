<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title', 'Admin Panel') - Desa Rambipuji</title>

  <!-- Favicon Logo Desa Rambipuji -->
  <link rel="icon" type="image/png" href="{{ asset('image/logo/logo.png') }}">
  <link rel="shortcut icon" type="image/png" href="{{ asset('image/logo/logo.png') }}">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  {{-- General CSS Files --}}
  <link rel="stylesheet" href="{{ asset('assets/modules/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/modules/fontawesome/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/modules/summernote/summernote-bs4.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/modules/jquery-selectric/selectric.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/modules/select2/dist/css/select2.min.css') }}" >
  
  {{-- CSS Libraries (per halaman) --}}
  @stack('css-lib')

  {{-- Template CSS --}}
  <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/theme-switcher.css') }}">

  <!-- Custom Modern White Admin Theme Stylesheet -->
  <style>
    :root {
      --primary: #0057A6;
      --primary-hover: #004080;
      --primary-light: #f0f7ff;
      --bg-main: #f8fafc;
      --card-bg: #ffffff;
      --border-color: #e2e8f0;
      --text-dark: #0f172a;
      --text-muted: #64748b;
    }

    html, body {
      overflow-x: hidden !important;
      max-width: 100vw !important;
      width: 100% !important;
    }

    body {
      font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
      background-color: var(--bg-main) !important;
      color: var(--text-dark) !important;
    }

    /* ===== PAGINATION STYLING (mencegah SVG raksasa) ===== */
    .pagination svg, nav svg { width: 14px !important; height: 14px !important; max-width: 14px !important; max-height: 14px !important; }
    .pagination { margin-bottom: 0 !important; }
    .page-item.active .page-link { background-color: #6777ef !important; border-color: #6777ef !important; color: #fff !important; }
    .page-link { color: #6777ef; border-radius: 6px !important; margin: 0 2px; }

    .main-wrapper {
      overflow-x: hidden !important;
      max-width: 100vw !important;
      width: 100% !important;
    }

    /* ===== NAVBAR STYLING ===== */
    .navbar-bg {
      background-color: #ffffff !important;
      height: 70px !important;
      border-bottom: 1px solid var(--border-color) !important;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02) !important;
    }

    .main-navbar {
      height: 70px !important;
      left: 250px !important;
      right: 0 !important;
      width: calc(100% - 250px) !important;
      background: #ffffff !important;
      transition: left 0.3s ease, width 0.3s ease;
    }

    .main-navbar .nav-link {
      color: var(--text-dark) !important;
    }

    .main-navbar .nav-link:hover {
      color: var(--primary) !important;
    }

    /* ===== SIDEBAR & CONTENT LAYOUT (Desktop) ===== */
    @media (min-width: 1025px) {
      body:not(.sidebar-mini) .main-sidebar {
        width: 250px !important;
        background-color: #ffffff !important;
        border-right: 1px solid var(--border-color) !important;
        box-shadow: 2px 0 12px rgba(0, 0, 0, 0.02) !important;
        overflow-x: hidden !important;
      }

      body:not(.sidebar-mini) #sidebar-wrapper {
        width: 250px !important;
        overflow-x: hidden !important;
      }

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu{
    padding-right:28px;
}

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu > li > a {
        color: #475569 !important;
        font-weight: 600 !important;
        border-radius: 12px !important;
        margin: 3px 12px !important;
        padding: 10px 14px !important;
        font-size: 13.5px !important;
        transition: all 0.2s ease !important;
        display: flex;
        align-items: center;
      }

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu > li > a i {
        font-size: 16px !important;
        width: 24px !important;
        margin-right: 10px !important;
        color: #64748b !important;
        transition: color 0.2s ease !important;
      }

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu > li > a:hover {
        background-color: var(--primary-light) !important;
        color: var(--primary) !important;
      }

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu > li > a:hover i {
        color: var(--primary) !important;
      }

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu > li.active > a {
        background: var(--grad-primary, linear-gradient(135deg, #0057A6 0%, #004080 100%)) !important;
        color: #ffffff !important;
        box-shadow: var(--shadow-glow-theme, 0 4px 14px rgba(0, 87, 166, 0.22)) !important;
      }

      body:not(.sidebar-mini) .main-sidebar .sidebar-menu > li.active > a i {
        color: #ffffff !important;
      }

      body:not(.sidebar-mini) .normal-logo {
        display: flex !important;
        align-items: center;
        padding: 12px 18px !important;
        height: 70px !important;
        border-bottom: 1px solid var(--border-color);
      }

      body:not(.sidebar-mini) .collapsed-logo {
        display: none !important;
      }

      body:not(.sidebar-mini) .main-content {
        padding-left: 275px !important;
        padding-top: 100px !important;
        padding-right: 25px !important;
        padding-bottom: 40px !important;
        background-color: var(--bg-main) !important;
        min-height: 100vh;
        box-sizing: border-box !important;
        width: 100% !important;
        transition: padding-left 0.3s ease;
      }

      /* ===== SIDEBAR MINI / COLLAPSED STATE (Desktop) ===== */
      body.sidebar-mini .main-sidebar {
        width: 65px !important;
        background-color: #ffffff !important;
        border-right: 1px solid var(--border-color) !important;
        box-shadow: 2px 0 12px rgba(0, 0, 0, 0.02) !important;
        overflow: visible !important;
      }

      body.sidebar-mini .main-sidebar #sidebar-wrapper {
        width: 65px !important;
      }

      body.sidebar-mini .main-navbar {
        left: 65px !important;
      }

      body.sidebar-mini .main-content {
        padding-left: 90px !important;
        padding-top: 90px !important;
        padding-right: 25px !important;
        padding-bottom: 40px !important;
        transition: padding-left 0.3s ease;
      }

      body.sidebar-mini .normal-logo {
        display: none !important;
      }

      body.sidebar-mini .collapsed-logo {
        display: flex !important;
        align-items: center;
        justify-content: center;
        height: 70px !important;
        width: 65px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-bottom: 1px solid var(--border-color);
      }

      body.sidebar-mini .collapsed-logo img {
        height: 38px !important;
        width: 38px !important;
        object-fit: contain;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li.menu-header {
        display: none !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li > a {
        width: 44px !important;
        height: 44px !important;
        margin: 6px auto !important;
        padding: 0 !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        color: #475569 !important;
        transition: all 0.2s ease !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li > a span {
        display: none !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li > a i {
        margin-right: 0 !important;
        font-size: 18px !important;
        width: auto !important;
        color: #64748b !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li > a:hover {
        background-color: var(--primary-light) !important;
        color: var(--primary) !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li > a:hover i {
        color: var(--primary) !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li.active > a {
        background: var(--grad-primary, linear-gradient(135deg, #0057A6 0%, #004080 100%)) !important;
        color: #ffffff !important;
        box-shadow: var(--shadow-glow-theme, 0 4px 12px rgba(0, 87, 166, 0.25)) !important;
      }

      body.sidebar-mini .main-sidebar .sidebar-menu > li.active > a i {
        color: #ffffff !important;
      }

      /* Submenu dropdown positioning in sidebar-mini */
      body.sidebar-mini .main-sidebar .sidebar-menu li.dropdown .dropdown-menu {
        background-color: #ffffff !important;
        border: 1px solid var(--border-color) !important;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08) !important;
        border-radius: 12px !important;
      }
    }

    /* Section Header Modern White */
    .section-header {
      background: #ffffff !important;
      border-radius: 16px !important;
      border: 1px solid var(--border-color) !important;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02) !important;
      padding: 20px 24px !important;
      margin-bottom: 24px !important;
    }

    .section-header h1 {
      font-family: 'Poppins', sans-serif !important;
      font-size: 1.35rem !important;
      font-weight: 700 !important;
      color: var(--text-dark) !important;
    }

    /* Modern Card White Theme */
    .card {
      background: #ffffff !important;
      border: 1px solid var(--border-color) !important;
      border-radius: 16px !important;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.02) !important;
      margin-bottom: 24px !important;
    }

    .card .card-header {
      background-color: #ffffff !important;
      border-bottom: 1px solid #f1f5f9 !important;
      border-radius: 16px 16px 0 0 !important;
      padding: 18px 24px !important;
    }

    .card .card-header h4 {
      font-family: 'Poppins', sans-serif !important;
      font-size: 1rem !important;
      font-weight: 700 !important;
      color: var(--text-dark) !important;
    }

    .card .card-body {
      padding: 20px 24px !important;
    }

    /* Modern Card Statistic Cards */
    .card-statistic-1 {
      display: flex !important;
      align-items: center !important;
      padding: 16px !important;
      border-radius: 16px !important;
    }

    .card-statistic-1 .card-icon {
      width: 52px !important;
      height: 52px !important;
      line-height: 52px !important;
      border-radius: 14px !important;
      font-size: 20px !important;
      margin-right: 14px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }

    .card-statistic-1 .card-wrap {
      flex: 1 !important;
    }

    .card-statistic-1 .card-header {
      padding: 0 !important;
      border: none !important;
      background: transparent !important;
    }

    .card-statistic-1 .card-header h4 {
      font-size: 0.8rem !important;
      font-weight: 600 !important;
      color: var(--text-muted) !important;
      text-transform: uppercase !important;
      letter-spacing: 0.5px !important;
      margin-bottom: 2px !important;
    }

    .card-statistic-1 .card-body {
      padding: 0 !important;
      font-size: 1.4rem !important;
      font-weight: 800 !important;
      color: var(--text-dark) !important;
    }

    /* ===== RESPONSIVE & MOBILE DESIGN SYSTEM ===== */
    .sidebar-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(15, 23, 42, 0.45);
      backdrop-filter: blur(3px);
      z-index: 1040;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
    }

    body.sidebar-show .sidebar-overlay {
      opacity: 1;
      visibility: visible;
    }

    @media (max-width: 1024px) {
      body .main-sidebar,
      body:not(.sidebar-mini) .main-sidebar {
        left: -260px !important;
        position: fixed !important;
        top: 0 !important;
        height: 100vh !important;
        width: 260px !important;
        z-index: 1050 !important;
        background-color: #ffffff !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
      }

      body .main-sidebar #sidebar-wrapper {
        width: 260px !important;
        overflow-x: hidden !important;
      }

      body.sidebar-show .main-sidebar,
      body.sidebar-show:not(.sidebar-mini) .main-sidebar {
        left: 0 !important;
        width: 260px !important;
        box-shadow: 4px 0 25px rgba(0, 0, 0, 0.18) !important;
      }

      body .main-navbar,
      body:not(.sidebar-mini) .main-navbar {
        left: 0 !important;
        width: 100% !important;
        position: fixed !important;
        top: 0 !important;
        z-index: 1030 !important;
      }

      body .main-content,
      body:not(.sidebar-mini) .main-content,
      body.sidebar-mini .main-content {
        padding-left: 16px !important;
        padding-right: 16px !important;
        padding-top: 85px !important;
        padding-bottom: 30px !important;
        width: 100% !important;
        margin: 0 !important;
      }

      .section-header {
        padding: 16px 18px !important;
        margin-bottom: 16px !important;
      }

      .card-header {
        padding: 14px 16px !important;
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 12px !important;
      }

      .card-header > div {
        width: 100% !important;
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 8px !important;
      }

      .card-header .btn {
        flex: 1 1 auto !important;
        text-align: center !important;
        justify-content: center !important;
      }
    }

    @media (max-width: 768px) {
      .main-content {
        padding-left: 12px !important;
        padding-right: 12px !important;
        padding-top: 80px !important;
      }

      .section-header h1 {
        font-size: 1.15rem !important;
      }

      /* Card & Table adjustments on mobile */
      .card-body {
        padding: 14px 14px !important;
      }

      .table-responsive {
        border-radius: 12px !important;
        border: 1px solid var(--border-color) !important;
        -webkit-overflow-scrolling: touch;
      }

      .table td, .table th {
        white-space: nowrap !important;
        padding: 10px 12px !important;
        font-size: 13px !important;
      }

      /* Stack columns in forms inside modals on mobile */
      .modal-dialog {
        margin: 12px auto !important;
        max-width: 95% !important;
      }

      .modal-body {
        padding: 16px !important;
      }

      .modal-body .row > .col,
      .modal-body .row > [class*="col-"] {
        flex: 0 0 100% !important;
        max-width: 100% !important;
        margin-bottom: 8px !important;
      }

      /* Filter forms wrapping */
      .d-flex.justify-content-between.align-items-center {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 12px !important;
      }

      /* Stat cards responsive grid */
      .card-statistic-1 {
        margin-bottom: 12px !important;
      }
    }

    @media (max-width: 576px) {
      .navbar-expand-lg {
        padding-left: 10px !important;
        padding-right: 10px !important;
      }

      .btn {
        font-size: 12.5px !important;
        padding: 8px 12px !important;
      }

      .btn-sm {
        font-size: 11.5px !important;
        padding: 5px 8px !important;
      }
    }

    /* ===== MODERN BEAUTIFUL MODAL CLOSE BUTTON ===== */
    .modal-header {
      display: flex !important;
      align-items: center !important;
      justify-content: space-between !important;
      position: relative !important;
      padding: 1.25rem 1.5rem !important;
    }

    .modal-header .btn-close,
    .modal-header .close,
    .btn-close-modern {
      position: relative !important;
      width: 36px !important;
      height: 36px !important;
      min-width: 36px !important;
      min-height: 36px !important;
      padding: 0 !important;
      margin: -0.5rem -0.5rem -0.5rem auto !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      border-radius: 50% !important;
      background-color: #f1f5f9 !important;
      border: 1px solid #e2e8f0 !important;
      color: #64748b !important;
      font-size: 1.35rem !important;
      line-height: 1 !important;
      font-weight: 300 !important;
      opacity: 1 !important;
      cursor: pointer !important;
      transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1) !important;
      text-shadow: none !important;
      outline: none !important;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06) !important;
      z-index: 2 !important;
    }

    /* Auto render times icon if element is empty */
    .modal-header .btn-close:empty::before,
    .modal-header .close:empty::before,
    .btn-close-modern:empty::before {
      content: "\00d7" !important;
      font-size: 1.45rem !important;
      line-height: 1 !important;
      font-weight: 400 !important;
      color: #64748b !important;
      display: block !important;
      margin-top: -2px !important;
    }

    .modal-header .btn-close span,
    .modal-header .close span,
    .btn-close-modern span {
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      font-size: 1.45rem !important;
      line-height: 1 !important;
      font-weight: 400 !important;
      color: inherit !important;
      margin-top: -2px !important;
    }

    .modal-header .btn-close:hover,
    .modal-header .close:hover,
    .btn-close-modern:hover {
      background-color: #fee2e2 !important;
      color: #ef4444 !important;
      border-color: #fca5a5 !important;
      transform: rotate(90deg) scale(1.08) !important;
      box-shadow: 0 3px 10px rgba(239, 68, 68, 0.28) !important;
    }

    .modal-header .btn-close:hover:empty::before,
    .modal-header .close:hover:empty::before,
    .btn-close-modern:hover:empty::before {
      color: #ef4444 !important;
    }

    .modal-header .btn-close:focus,
    .modal-header .close:focus,
    .btn-close-modern:focus {
      outline: none !important;
      box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.25) !important;
    }
  </style>

  @stack('head')
</head>

<body>
  <div id="app">
    <div class="main-wrapper">
      <div class="sidebar-overlay"></div>

      @include('admin.layout.alerts')
      
      {{-- Navbar --}}
      @include('admin.layout.navbar')

      {{-- Sidebar --}}
      @include('admin.layout.sidebar')

      {{-- Main Content --}}
      <div class="main-content">
        @yield('content')
      </div>

    </div>
  </div>

  {{-- General JS Scripts --}}
  <script src="{{ asset('assets/modules/jquery.min.js') }}"></script>
  <script src="{{ asset('assets/modules/popper.js') }}"></script>
  <script src="{{ asset('assets/modules/tooltip.js') }}"></script>
  <script src="{{ asset('assets/modules/bootstrap/js/bootstrap.min.js') }}"></script>
  <script src="{{ asset('assets/modules/nicescroll/jquery.nicescroll.min.js') }}"></script>
  <script src="{{ asset('assets/modules/moment.min.js') }}"></script>
  <script src="{{ asset('assets/js/stisla.js') }}"></script>

  <!-- Bootstrap 4 / 5 JS Compatibility Polyfill -->
  <script>
    (function($) {
      if (typeof window.bootstrap === 'undefined') {
        window.bootstrap = {};
      }

      // Polyfill bootstrap.Modal
      window.bootstrap.Modal = window.bootstrap.Modal || class {
        constructor(el) {
          this.el = typeof el === 'string' ? document.querySelector(el) : el;
        }
        show() {
          if (this.el) $(this.el).modal('show');
        }
        hide() {
          if (this.el) $(this.el).modal('hide');
        }
        toggle() {
          if (this.el) $(this.el).modal('toggle');
        }
        static getInstance(el) {
          return new window.bootstrap.Modal(el);
        }
        static getOrCreateInstance(el) {
          return new window.bootstrap.Modal(el);
        }
      };

      // Auto-ensure all close buttons have both data attributes and cross icon
      function setupModalCloseButtons() {
        $('.modal-header .btn-close, .modal-header .close, [data-bs-dismiss="modal"], [data-dismiss="modal"]').each(function() {
          var $btn = $(this);
          $btn.attr('data-dismiss', 'modal').attr('data-bs-dismiss', 'modal');
          if ($btn.hasClass('btn-close') || $btn.hasClass('close')) {
            if ($btn.is(':empty') || $btn.text().trim() === '') {
              $btn.html('<span aria-hidden="true">&times;</span>');
            }
          }
        });
      }

      // Handle Bootstrap 5 data attributes (data-bs-dismiss & data-bs-toggle) for Bootstrap 4
      $(document).ready(function() {
        setupModalCloseButtons();

        $(document).on('show.bs.modal shown.bs.modal', '.modal', function() {
          setupModalCloseButtons();
        });

        // Bulletproof click handler for any modal close/dismiss action
        $(document).on('click', '.btn-close, .close, [data-bs-dismiss="modal"], [data-dismiss="modal"]', function(e) {
          e.preventDefault();
          var $modal = $(this).closest('.modal');
          if (!$modal.length) {
            $modal = $('.modal.show, .modal.in');
          }
          if ($modal.length) {
            $modal.modal('hide');
            setTimeout(function() {
              if (!$('.modal.show, .modal.in').length) {
                $('body').removeClass('modal-open').css('padding-right', '');
                $('.modal-backdrop').remove();
              }
            }, 300);
          }
        });
        $(document).on('click', '[data-bs-toggle="modal"]', function(e) {
          e.preventDefault();
          var target = $(this).attr('data-bs-target') || $(this).attr('href');
          if (target) $(target).modal('show');
        });
        $(document).on('click', '[data-bs-toggle="dropdown"]', function(e) {
          e.preventDefault();
          $(this).dropdown('toggle');
        });

        // Handle mobile sidebar toggle & overlay backdrop
        $(document).on('click', '[data-toggle="sidebar"], .sidebar-overlay', function(e) {
          e.preventDefault();
          $('body').toggleClass('sidebar-show');
        });

        // Close mobile sidebar when clicking menu items on small screens
        if ($(window).width() <= 1024) {
          $(document).on('click', '.main-sidebar .sidebar-menu a:not(.has-dropdown)', function() {
            $('body').removeClass('sidebar-show');
          });
        }
      });
    })(jQuery);
  </script>

  <script src="{{ asset('assets/modules/simple-weather/jquery.simpleWeather.min.js') }}"></script>
  <script src="{{ asset('assets/modules/chart.min.js') }}"></script>
  <script src="{{ asset('assets/modules/jqvmap/dist/jquery.vmap.min.js') }}"></script>
  <script src="{{ asset('assets/modules/jqvmap/dist/maps/jquery.vmap.world.js') }}"></script>
  <script src="{{ asset('assets/modules/summernote/summernote-bs4.min.js') }}"></script>
  <script src="{{ asset('assets/modules/chocolat/dist/js/jquery.chocolat.min.js') }}"></script>
  <script src="{{ asset('assets/modules/jquery-selectric/jquery.selectric.min.js') }}"></script>
  <script src="{{ asset('assets/modules/select2/dist/js/select2.full.min.js') }}" ></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  {{-- JS Libraries (per halaman) --}}
  @stack('js-lib')

  {{-- Page Specific JS --}}
  @stack('page-js')

  {{-- Template JS --}}
  <script src="{{ asset('assets/js/scripts.js') }}"></script>
  <script src="{{ asset('assets/js/custom.js') }}"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  @include('admin.layout.theme_switcher')
  <script src="{{ asset('js/theme-switcher.js') }}"></script>

  @stack('scripts')
</body>
</html>
