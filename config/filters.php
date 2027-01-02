<?php

// El primer array son los valores por defecto de los filtros.
// El segundo array de cada filtro es la definición que usa la clase para grabar el filtro y pintar las etiquetas
// El tercero son los valores por defecto.

return [
    'decos' => [
        [
            'sort' => 'decos_sales_orders.id',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'decos_ids' => '',
            'subscription_id' => '',
            'date' => [],
            'states_ids' => '',
            'carrier_reference' => '',
            'address' => '',
            'with_carrier_reference' => '',
        ],
        [
            'search' => ['text', null, 'filtro rápido'],
            'decos_ids' => ['text', null, 'id'],
            'subscription_id' => ['text', null, 'id suscripción'],
            'date' => ['date', null, 'fecha'],
            'states_ids' => ['array', 'Autocomplete:states', 'estados'],
            'carrier_reference' => ['text', null, 'ref. transporte'],
            'address' => ['text', null, 'destinatorio'],
            'with_carrier_reference' => ['boolean', null, 'con ref. transporte'],
        ],
    ],
    'admin-users' => [
        [
            'sort' => 'users.name',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'group_id' => '',
            'level_id' => '',
            'active' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'group_id' => ['text', null, 'Grupo'],
            'level_id' => ['text', null, 'Tipo'],
            'active' => ['text', null, 'Usuarios activos'],
        ],
    ],
    'admin-groups' => [
        [
            'sort' => 'roles.id',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'level_id' => ['text', null, 'Tipo'],
        ],
    ],
    'admin-schedules' => [
        [
            'sort' => 'schedules.description',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'admin-permissions' => [
        [
            'sort' => 'permissions.name',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'admin-menus' => [
        [
            'sort' => 'menus.description',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'admin-bank-accounts' => [
        [
            'sort' => 'treasury_banks_accounts.alias',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'admin-procedures' => [
        [
            'sort' => 'treasury_procedures.description',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'admin-townhalls' => [
        [
            'sort' => 'town_halls.name',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'sports-events' => [
        [
            'sort' => 'sports_events.from_date',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'sports-registrations' => [
        [
            'sort' => 'sports_events_registrations.sequential',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'events_id' => '',
            'activities_ids' => '',
            'states_id' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'events_id' => ['array', 'Select:sports_events', 'Eventos'],
            'activities_ids' => ['array', 'Select:sports_events_activities', 'Actividades'],
            'states_id' => ['array', 'Select:states', 'Estados'],
        ],
    ],
    'sports-registrations-payments' => [
        [
            'sort' => 'sports_events_registrations_payments.created_at',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'events_id' => '',
            'payments_id' => '',
            'activities_ids' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'events_id' => ['array', 'Select:sports_events', 'Eventos'],
            'activities_ids' => ['array', 'Select:sports_events_activities', 'Actividades'],
            'payments_id' => ['array', 'Select:sports_events_payments', 'Tipos de pago'],
            'states_id' => ['array', 'Select:states', 'Estados'],
        ],
    ],
    'sports-installations' => [
        [
            'sort' => 'sports_installations.created_at',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'services-deaths' => [
        [
            'sort' => 'cementery_deaths.created_at',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'types_id' => '',
            'date' => [],
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'types_id' => ['array', 'Select:cementery_services_types', 'Tipo'],
            'date' => ['date', null, 'Fecha'],
        ],
    ],
    'services-events' => [
        [
            'sort' => 'services_events.created_at',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'categories_id' => '',
            'states_ids' => '',
            'assigned_users' => '',
            'date' => [],
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'categories_id' => ['array', 'Select:services_categories', 'Categoría'],
            'states_ids' => ['array', 'Select:states', 'Estados'],
            'assigned_users' => ['array', 'Select:services_events_assigned_users', 'Asignado a'],
            'date' => ['date', null, 'Fecha'],
        ],
    ],
    'social-services-files' => [
        [
            'sort' => 'social_services_files.file_order',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'date' => [],
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'date' => ['date', null, 'Fecha'],
        ],
    ],
    'staff-employees' => [
        [
            'sort' => 'staff_employees.surname',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'areas_id' => '',
            'states_ids' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'areas_id' => ['array', 'Select:staff_areas', 'Área'],
            'states_ids' => ['array', 'Select:states', 'Estados'],
        ],
    ],
    'staff-areas' => [
        [
            'sort' => 'staff_areas.description',
            'order' => 'asc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
        ],
    ],
    'staff-signings' => [
        [
            'sort' => 'staff_signings.date',
            'order' => 'desc',
            'iPerPage' => config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            'search' => '',
            'employees_id' => '',
            'date' => [],
        ],
        [
            'search' => ['text', null, 'Filtro rápido'],
            'employees_id' => ['array', 'Select:staff_employees', 'Empleado'],
            'date' => ['date', null, 'Fecha'],
        ],
    ],
];
