<?php

/*
|--------------------------------------------------------------------------
| Admin permissions
|--------------------------------------------------------------------------
| Single source of truth for the permission slugs. They are seeded into the
| "permissions" table and registered as Gates in AppServiceProvider, so
| routes can use the "can:<slug>" middleware and Blade can use @can.
*/

return [

    'permissions' => [
        'dashboard.view' => ['name' => 'View dashboard', 'group' => 'Dashboard'],
        'products.manage' => ['name' => 'Manage products', 'group' => 'Catalog'],
        'categories.manage' => ['name' => 'Manage categories & attributes', 'group' => 'Catalog'],
        'inventory.manage' => ['name' => 'Manage inventory', 'group' => 'Catalog'],
        'orders.manage' => ['name' => 'Manage orders & payments', 'group' => 'Sales'],
        'customers.manage' => ['name' => 'Manage customers', 'group' => 'Sales'],
        'coupons.manage' => ['name' => 'Manage coupons', 'group' => 'Sales'],
        'reviews.manage' => ['name' => 'Moderate reviews', 'group' => 'Sales'],
        'content.manage' => ['name' => 'Manage content', 'group' => 'Content'],
        'reports.view' => ['name' => 'View & export reports', 'group' => 'Insights'],
        'settings.manage' => ['name' => 'Manage store settings', 'group' => 'System'],
        'users.manage' => ['name' => 'Manage users & roles', 'group' => 'System'],
    ],

    'roles' => [
        'super-admin' => [
            'name' => 'Super Admin',
            'description' => 'Unrestricted access to every module.',
            'permissions' => ['*'],
        ],
        'admin' => [
            'name' => 'Admin',
            'description' => 'Manages the store. Cannot manage users & roles.',
            'permissions' => [
                'dashboard.view', 'products.manage', 'categories.manage', 'inventory.manage',
                'orders.manage', 'customers.manage', 'coupons.manage', 'reviews.manage',
                'content.manage', 'reports.view', 'settings.manage',
            ],
        ],
        'staff' => [
            'name' => 'Staff',
            'description' => 'Day-to-day operations: orders, inventory and reviews.',
            'permissions' => ['dashboard.view', 'orders.manage', 'inventory.manage', 'reviews.manage'],
        ],
    ],
];
