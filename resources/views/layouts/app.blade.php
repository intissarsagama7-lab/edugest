<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tableau de bord') — {{ auth()->user()->ecole->nom ?? config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f5f6fa; }
        .sidebar { background: #1e2a3a !important; } /* offcanvas-lg met un fond transparent sur grand écran */
        .sidebar .nav-link { color: #c9d1dc; border-radius: 8px; padding: .55rem .9rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #2f4058; color: #fff; }
        .sidebar .nav-link.disabled { color: #6b7685; }
        .sidebar .section { color: #8a96a8; font-size: .75rem; text-transform: uppercase; letter-spacing: .05em; margin: 1rem .9rem .3rem; }
        .kpi { border: 0; border-radius: 12px; }
        /* Ordinateur : menu fixe à gauche ; mobile : menu escamotable (bouton ☰) */
        @media (min-width: 992px) {
            .sidebar { width: 250px; min-height: 100vh; flex-shrink: 0; }
        }
        @media (max-width: 991.98px) {
            .sidebar.offcanvas-lg { width: 270px; }
            main { padding: 1rem !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $menu = collect(config('menu'))->filter(fn ($i) => in_array('*', $i['roles']) || in_array($user->role, $i['roles']));
    $nonLusMenu = \App\Models\MessageRecipient::where('user_id', $user->id)
        ->whereNull('read_at')->whereNull('hidden_at')
        ->whereHas('message', fn ($q) => $q->where('statut', '!=', 'brouillon'))
        ->count();
@endphp
<div class="d-lg-flex">
    {{-- Sidebar : fixe sur ordinateur, escamotable sur mobile --}}
    <nav class="sidebar offcanvas-lg offcanvas-start p-3" tabindex="-1" id="sidebar" aria-label="Menu principal">
        <div class="d-flex justify-content-between align-items-start text-white mb-3">
            <div>
                <div class="fw-bold"><i class="bi bi-mortarboard-fill me-1"></i> {{ $user->ecole->nom }}</div>
                <small class="text-secondary">Année {{ $user->ecole->annee_scolaire_courante }}</small>
            </div>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer"></button>
        </div>
        <ul class="nav flex-column gap-1">
            @foreach ($menu as $item)
                @isset($item['section'])
                    <li class="section">{{ $item['section'] }}</li>
                @endisset
                @php $exists = Route::has($item['route']); @endphp
                <li class="nav-item">
                    <a class="nav-link {{ $exists ? '' : 'disabled' }} {{ request()->routeIs(str_replace('.index', '.*', $item['route'])) ? 'active' : '' }}"
                       href="{{ $exists ? route($item['route']) : '#' }}">
                        <i class="bi bi-{{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
                        @if ($item['route'] === 'messages.index' && $nonLusMenu > 0)
                            <span class="badge text-bg-danger float-end">{{ $nonLusMenu }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Contenu --}}
    <div class="flex-grow-1" style="min-width: 0">
        <header class="bg-white border-bottom px-3 px-lg-4 py-2 d-flex justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2" style="min-width: 0">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir le menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 m-0 text-truncate">@yield('title', 'Tableau de bord')</h1>
            </div>
            <div class="d-flex align-items-center gap-2 gap-lg-3">
                <span class="badge text-bg-primary">{{ $user->role_label }}</span>
                <span class="d-none d-md-inline">{{ $user->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-sm btn-outline-secondary" title="Déconnexion">
                        <i class="bi bi-box-arrow-right"></i><span class="d-none d-md-inline"> Déconnexion</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@stack('scripts')
</body>
</html>
