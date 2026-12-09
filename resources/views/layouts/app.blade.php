<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1B6B47">
<meta name="color-scheme" content="light">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<title>@yield('title', 'Beranda') &mdash; SIM Madrasah Diniyah Miftahul Ulum</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
@stack('head')
{{-- Opening animation: hanya sekali, tepat setelah login (flash session 'play_opening') --}}
@php
  $playOpening = request()->routeIs('dashboard') && session('play_opening');
@endphp
@if ($playOpening)
<link rel="stylesheet" href="{{ asset('css/dashboard-opening.css') }}?v={{ filemtime(public_path('css/dashboard-opening.css')) }}">
<link rel="preload" href="{{ asset('assets/images/logo.png') }}" as="image">
<script>
  (function () {
    var d = document.documentElement;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    d.classList.add('is-dash-opening');
    // pengaman: jika script gagal dimuat, dashboard tetap tampil
    setTimeout(function () { d.classList.remove('is-dash-opening', 'is-dash-run', 'is-dash-skipping', 'dash-landed'); }, 12000);
  })();
</script>
@endif
</head>
<body>

@php
  $icons = [
    'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9a1 1 0 0 0 1 1H9a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1h2.5a1 1 0 0 0 1-1v-9"/></svg>',
    'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 14.6c2.7.3 4.5 2.2 4.5 5.4"/></svg>',
    'book' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.2C4 4.5 4.6 4 5.3 4H11a2 2 0 0 1 2 2v14a1.6 1.6 0 0 0-1.6-1.6H4Z"/><path d="M20 5.2c0-.7-.6-1.2-1.3-1.2H13a2 2 0 0 0-2 2v14a1.6 1.6 0 0 1 1.6-1.6H20Z"/></svg>',
    'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5 5 6v5.6c0 4.4 2.9 7.4 7 8.9 4.1-1.5 7-4.5 7-8.9V6z"/><path d="m9.3 12 1.9 1.9 3.5-3.9"/></svg>',
    'chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="12" width="3.6" height="8" rx="0.8"/><rect x="10.2" y="7" width="3.6" height="13" rx="0.8"/><rect x="16.4" y="3.5" width="3.6" height="16.5" rx="0.8"/></svg>',
    'printer' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 8.5V4h11v4.5"/><rect x="3.5" y="8.5" width="17" height="7.5" rx="1.6"/><path d="M6.5 14.5v5h11v-5"/></svg>',
    'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="2.8"/><path d="M19.4 12a7.4 7.4 0 0 0-.13-1.4l1.9-1.5-1.9-3.3-2.2.9a7.5 7.5 0 0 0-2.4-1.4L14.3 3h-4.6l-.37 2.3a7.5 7.5 0 0 0-2.4 1.4l-2.2-.9-1.9 3.3 1.9 1.5a7.4 7.4 0 0 0 0 2.8l-1.9 1.5 1.9 3.3 2.2-.9c.72.62 1.53 1.1 2.4 1.4L9.7 21h4.6l.37-2.3a7.5 7.5 0 0 0 2.4-1.4l2.2.9 1.9-3.3-1.9-1.5c.09-.46.13-.93.13-1.4Z"/></svg>',
    'account' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c0-3.9 3.1-6.5 7-6.5s7 2.6 7 6.5"/></svg>',
    'logout' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3"/><path d="M15 16.5 20 12l-5-4.5"/><path d="M20 12H9"/></svg>',
    'bell' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 10.5a6 6 0 0 1 12 0c0 4 1.2 5.2 1.7 5.8H4.3C4.8 15.7 6 14.5 6 10.5Z"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>',
    'chev' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>',
    'menu' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
    'mosque' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v2"/><circle cx="12" cy="7" r="1.4"/><path d="M6 21v-6a6 6 0 0 1 12 0v6"/><path d="M3 21h18"/><path d="M9 21v-4a3 3 0 0 1 6 0v4"/></svg>',
  ];

  $isAdmin = auth()->user()->isAdmin();

  $navItems = [
    ['route' => 'dashboard', 'label' => 'Beranda', 'icon' => 'home'],
    ['route' => 'siswa.index', 'label' => 'Data Siswa', 'icon' => 'users'],
    ['label' => 'Raport', 'icon' => 'book', 'children' => [
        ['route' => 'raport.input', 'label' => 'Input Nilai'],
        ['route' => 'raport.data', 'label' => 'Data Raport'],
    ]],
    ['route' => 'nilai-kegiatan.index', 'label' => 'Kegiatan', 'icon' => 'shield'],
    ['route' => 'keaktifan.index', 'label' => 'Keaktifan', 'icon' => 'chart'],
  ];
  if ($isAdmin) {
    $navItems[] = ['route' => 'cetak.index', 'label' => 'Cetak Raport', 'icon' => 'printer'];
  }

  $navItems[] = ['route' => 'pengaturan.index', 'label' => 'Pengaturan', 'icon' => 'settings'];

  if ($isAdmin) {
    $navItems[] = ['route' => 'akun.index', 'label' => 'Akun', 'icon' => 'account'];
  }
@endphp

<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Menu utama">
    <div class="brand">
      <div class="brand-mark"><img src="{{ asset('assets/images/logo.png') }}" alt="Logo Madrasah Diniyah Miftahul Ulum"></div>
      <div class="brand-text">
        <div class="b1">MADRASAH DINIYAH</div>
        <div class="b2">MIFTAHUL ULUM</div>
        <div class="b3">Sukorejo</div>
      </div>
    </div>

    <nav class="menu">
      @foreach ($navItems as $item)
        @if (isset($item['children']))
          @php $open = collect($item['children'])->contains(fn($c) => request()->routeIs($c['route'])); @endphp
          <span class="nav-item {{ $open ? 'active open' : '' }}" data-toggle="submenu" role="button" tabindex="0" aria-expanded="{{ $open ? 'true' : 'false' }}" style="cursor:pointer;">
            {!! $icons[$item['icon']] !!}<span>{{ $item['label'] }}</span>
            <span class="chev">{!! $icons['chev'] !!}</span>
          </span>
          <div class="submenu" data-submenu style="display:{{ $open ? 'flex' : 'none' }}">
            @foreach ($item['children'] as $child)
              <a href="{{ route($child['route']) }}" class="{{ request()->routeIs($child['route']) ? 'active' : '' }}">{{ $child['label'] }}</a>
            @endforeach
          </div>
        @else
          <a href="{{ route($item['route']) }}" class="nav-item {{ request()->routeIs($item['route']) ? 'active' : '' }}">
            {!! $icons[$item['icon']] !!}<span>{{ $item['label'] }}</span>
          </a>
        @endif
      @endforeach
    </nav>

    <div class="sidebar-spacer"></div>

        <div class="account-card">
      <div class="avatar">{{ auth()->user()->inisial }}</div>
      <div>
        <div class="account-name">{{ auth()->user()->name }}</div>
        <div class="account-role">{{ '@' . auth()->user()->username }}</div>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="logout-btn" type="submit">{!! $icons['logout'] !!}<span>Keluar</span></button>
    </form>
  </aside>

  <div class="scrim" id="scrim" aria-hidden="true"></div>

  <main>
    {{-- Bar atas khusus tablet/HP: tombol menu + nama madrasah, menempel saat scroll --}}
    <div class="mobile-bar">
      <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">{!! $icons['menu'] !!}</button>
      <div class="mobile-brand">
        <img src="{{ asset('assets/images/logo.png') }}" alt="">
        <span>Madrasah Diniyah Miftahul Ulum</span>
      </div>
    </div>

    <div class="topbar">
      <div style="display:flex;align-items:center;gap:12px;min-width:0;">
        <div class="greeting">
          <h1>@yield('greet-title', 'Beranda')</h1>
          <p class="sub">@yield('greet-sub', '')</p>
        </div>
      </div>
      <div class="topbar-right">
        <div class="year-select">
          <span class="lbl">Tahun Pelajaran</span>
          <select><option>1444/1445</option><option>1443/1444</option></select>
        </div>
        <div class="profile-chip">
          <div class="avatar">{{ auth()->user()->inisial }}</div>
          <span class="pname">{{ auth()->user()->name }}</span>
        </div>
      </div>
    </div>

    @yield('content')

    <footer class="page-note">Sistem Informasi Pondok Madrasah Diniyah Miftahul Ulum &middot; Sukorejo</footer>
  </main>
</div>

@yield('modals')

<div class="toast" id="toast"></div>
@if (session('success'))
  <div id="toastData" data-message="{{ session('success') }}" style="display:none;"></div>
@endif
@if (session('error'))
  <div id="toastDataError" data-message="{{ session('error') }}" style="display:none;"></div>
@endif

@if ($playOpening)
<button type="button" class="dash-skip" id="dashSkip" aria-label="Lewati animasi pembuka">Lewati</button>
@endif

<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
<script src="{{ asset('js/siswa-autocomplete.js') }}?v={{ filemtime(public_path('js/siswa-autocomplete.js')) }}"></script>
@if ($playOpening)
<script src="{{ asset('js/dashboard-opening.js') }}?v={{ filemtime(public_path('js/dashboard-opening.js')) }}"></script>
@endif
<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle="submenu"]').forEach((toggle) => {
      const run = () => {
        const submenu = toggle.nextElementSibling;
        if (!submenu || !submenu.hasAttribute('data-submenu')) return;

        const isOpen = submenu.style.display === 'flex';
        submenu.style.display = isOpen ? 'none' : 'flex';
        toggle.classList.toggle('open', !isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
      };
      toggle.addEventListener('click', run);
      toggle.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); run(); }
      });
    });

    function showToast(message) {
      const toast = document.getElementById('toast');
      if (!toast || !message) return;
      toast.textContent = message;
      toast.classList.add('show');
      setTimeout(() => toast.classList.remove('show'), 3200);
    }
    window.showToast = showToast;

    const successData = document.getElementById('toastData');
    if (successData) showToast(successData.dataset.message);

    const errorData = document.getElementById('toastDataError');
    if (errorData) showToast(errorData.dataset.message);
  });
</script>
</body>
</html>
