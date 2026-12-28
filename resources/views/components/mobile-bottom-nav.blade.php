@php
    $navUser = auth()->user();
    $canOrders = (bool) $navUser?->canAny(['order_books:read', 'order_books:read-self']);

    $navItems = [];

    $navItems[] = [
        'value' => 'dashboard',
        'kind' => 'link',
        'href' => route('dashboard'),
        'icon' => 'home',
        'label' => 'Beranda',
        'routes' => ['dashboard'],
    ];

    if ($canOrders) {
        $navItems[] = [
            'value' => 'orders',
            'kind' => 'link',
            'href' => route('order-books.index'),
            'icon' => 'book-open',
            'label' => 'Pesanan',
            'routes' => ['order-books.*'],
        ];
    } elseif ($navUser?->canAny(['stock_mutations:read', 'stock_mutations:read-self'])) {
        $navItems[] = [
            'value' => 'stock',
            'kind' => 'link',
            'href' => route('stock-mutations.index'),
            'icon' => 'clipboard-document-list',
            'label' => 'Stok',
            'routes' => ['stock-mutations.*'],
        ];
    }

    if ($navUser?->canAny(['markets:read', 'customers:read', 'employees:read', 'items:read', 'customer_categories:read', 'item_categories:read', 'warehouses:read'])) {
        $navItems[] = [
            'value' => 'database',
            'kind' => 'button',
            'icon' => 'circle-stack',
            'label' => 'Database',
            'open' => 'toggle-mobile-master-data',
            'close' => 'close-mobile-more',
            'routes' => ['markets.*', 'market-targets.*', 'customers.*', 'employees.*', 'items.*', 'customer-categories.*', 'item-categories.*', 'warehouses.*', 'teams.*'],
        ];
    }

    $navItems[] = [
        'value' => 'more',
        'kind' => 'button',
        'icon' => 'ellipsis-horizontal',
        'label' => 'Lainnya',
        'open' => 'toggle-mobile-more',
        'close' => 'close-mobile-master-data',
        'routes' => [],
    ];

    $navActive = 'more';
    foreach ($navItems as $it) {
        if (!empty($it['routes']) && request()->routeIs(...$it['routes'])) {
            $navActive = $it['value'];
            break;
        }
    }

    $navPayload = [
        'active' => $navActive,
        'items' => collect($navItems)->map(fn ($it) => collect($it)->except('routes')->all())->values()->all(),
    ];
@endphp

{{-- State terkini --}}
<div id="mobile-nav-state" class="hidden" data-nav-props='@json($navPayload)'></div>

{{-- Official Lightswind Liquid Glass Tab Bar (WebGL2 Engine) --}}
<div class="fixed bottom-0 left-0 right-0 z-[100] lg:hidden px-3 pb-4 pointer-events-none print:hidden"
    style="padding-bottom: calc(1rem + env(safe-area-inset-bottom));">
    <div id="liquid-glass-mobile-nav-root" wire:ignore class="pointer-events-auto w-full flex justify-center"></div>
</div>
