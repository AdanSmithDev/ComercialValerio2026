<?php

return [
    'demo' => env('METIS_DEMO', false),
    'navigation' => [
        [
            'label' => 'Panel',
            'ability' => null,
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'active' => 'dashboard'],
            ],
        ],
        [
            'label' => 'Aplicación',
            'ability' => null,
            'items' => [
                ['label' => 'Clientes', 'icon' => 'users', 'route' => 'customers.index', 'active' => 'customers.*'],
                ['label' => 'Productos', 'icon' => 'package', 'route' => 'products.index', 'active' => 'products.*'],
                ['label' => 'Inventario', 'icon' => 'boxes', 'route' => 'inventory.index', 'active' => 'inventory.*'],
                ['label' => 'Ventas', 'icon' => 'cart', 'route' => 'sales.index', 'active' => 'sales.*', 'preview' => true],
                ['label' => 'Pedidos', 'icon' => 'truck', 'route' => 'orders.index', 'active' => 'orders.*', 'preview' => true],
            ],
        ],
        [
            'label' => 'Administración',
            'ability' => 'access-administration',
            'items' => [
                ['label' => 'Empleados', 'icon' => 'user', 'route' => 'admin.employees.index', 'active' => 'admin.employees.*'],
                ['label' => 'Categorías', 'icon' => 'package', 'route' => 'admin.categories.index', 'active' => 'admin.categories.*'],
                ['label' => 'Administrar productos', 'icon' => 'package', 'route' => 'admin.products.index', 'active' => 'admin.products.*'],
                ['label' => 'Movimientos de inventario', 'icon' => 'boxes', 'route' => 'admin.inventory.movements.index', 'active' => 'admin.inventory.movements.*'],
                ['label' => 'Alertas de stock', 'icon' => 'activity', 'route' => 'admin.inventory.alerts.index', 'active' => 'admin.inventory.alerts.*'],
                ['label' => 'Bitácora', 'icon' => 'activity', 'route' => 'admin.access-log.index', 'active' => 'admin.access-log.*'],
                ['label' => 'Reportes', 'icon' => 'chart', 'route' => 'admin.reports.daily', 'active' => 'admin.reports.*', 'preview' => true],
                ['label' => 'Parámetros', 'icon' => 'settings', 'route' => 'admin.settings.index', 'active' => 'admin.settings.*'],
            ],
        ],
    ],
    'statistics' => [
        ['label' => 'Clientes', 'icon' => 'users', 'variant' => 'primary'],
        ['label' => 'Ventas', 'icon' => 'trend', 'variant' => 'success'],
        ['label' => 'Pedidos', 'icon' => 'order', 'variant' => 'warning'],
        ['label' => 'Inventario', 'icon' => 'boxes', 'variant' => 'info'],
    ],
];
