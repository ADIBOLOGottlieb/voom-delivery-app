<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration') · VOOM Delivery</title>
    <link rel="icon" type="image/png" href="{{ asset('images/voom-icon.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { voom: { DEFAULT: '#FAC223', dark: '#E0A800' } } } } };
    </script>
    @stack('head')
</head>
{{-- Fond : photo du livreur VOOM (casquette jaune) sous un voile crème, pour garder le contenu lisible. --}}
<body class="text-gray-900 min-h-screen"
      style="background: linear-gradient(rgba(255, 243, 214, 0.76), rgba(255, 243, 214, 0.80)), url('{{ asset('images/photo-courier.jpg') }}') center top / cover fixed no-repeat, #FFF3D6;">
@auth
    @php
        $navGroups = [
            'Activité' => [
                ['admin.dashboard', 'Tableau de bord', 'admin.dashboard'],
                ['admin.deliveries.index', 'Livraisons', 'admin.deliveries.*'],
                ['admin.deliveries.cancelled', 'Colis annulés', 'admin.deliveries.cancelled'],
                ['admin.requests.index', 'Demandes', 'admin.requests.*'],
            ],
            'Équipe' => [
                ['admin.couriers.index', 'Livreurs', 'admin.couriers.*'],
                ['admin.couriers.locations', 'Suivi livreurs', 'admin.couriers.locations'],
                ['admin.couriers.stats', 'Stats livreurs', 'admin.couriers.stats'],
                ['admin.reviews.index', 'Avis', 'admin.reviews.*'],
            ],
            'Gestion' => [
                ['admin.expenses.index', 'Dépenses', 'admin.expenses.*'],
                ['admin.clients.index', 'Clients', 'admin.clients.*'],
                ['admin.products.index', 'Courses alimentaires', 'admin.products.*'],
                ['admin.promotions.index', 'Promos', 'admin.promotions.*'],
                ['admin.settings.edit', 'Réglages', 'admin.settings.*'],
            ],
        ];
        $unreadRequests = \App\Http\Controllers\Admin\RequestController::unreadCount();
    @endphp
    <header class="bg-black text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/voom-logo-light.png') }}" alt="VOOM Delivery" class="h-9">
                    <span class="border-l border-white/20 pl-3 text-lg font-light tracking-wide">Administration</span>
                </a>
                <div class="flex items-center justify-between gap-4 sm:justify-end">
                    <span class="max-w-48 truncate text-sm font-medium text-gray-300">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="inline-flex min-h-9 items-center gap-2 rounded-md px-2.5 text-xs text-gray-400 transition hover:bg-white/5 hover:text-gray-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-voom">
                            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-4 w-4">
                                <path d="M8 3H4.75A1.75 1.75 0 0 0 3 4.75v10.5A1.75 1.75 0 0 0 4.75 17H8m4-3 4-4-4-4m4 4H7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Déconnexion
                        </button>
                    </form>
                </div>
            </div>
            <nav aria-label="Navigation principale" class="border-t border-white/10 py-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($navGroups as $group => $links)
                        <section aria-label="{{ $group }}">
                            <h2 class="mb-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-gray-400">{{ $group }}</h2>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($links as [$route, $label, $pattern])
                                    <a href="{{ route($route) }}"
                                       @if (request()->routeIs($pattern)) aria-current="page" @endif
                                       class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-medium transition {{ request()->routeIs($pattern) ? 'bg-voom text-black shadow-sm' : 'text-gray-200 hover:bg-white/10 hover:text-white' }}">
                                        {{ $label }}@if ($route === 'admin.requests.index' && $unreadRequests > 0)<span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 py-0.5 text-[10px] font-bold leading-none text-white">{{ $unreadRequests }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </nav>
        </div>
    </header>
@endauth

<main class="max-w-7xl mx-auto px-4 py-6">
    @if (session('success'))
        <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
@stack('scripts')
</body>
</html>
