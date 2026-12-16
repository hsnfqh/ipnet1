@php
    $user = auth()->user();
    $currentRoute = request()->route() ? request()->route()->getName() : '';

    // Dual-role check (Novan: BDM & Lead Security)
    $activeRoleView = session('active_dashboard_view', 'bdm');
    $isDualRoleNovan = $user && (
        str_contains(strtolower($user->email ?? ''), 'novan') ||
        ($user->hasRole('BDM') && $user->hasAnyRole(['Lead Engineer', 'Team Leader Engineering', 'Security Engineer', 'Lead Security', 'Team Leader']))
    );

    $isExecutiveOrGl = $user && $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur', 'Division Head', 'Kepala Divisi', 'Head of Division', 'Group Leader', 'Group Leader Commercial & Solution', 'Group Leader Delivery & Operation']);
    $isPmoUser = $user && ($user->hasAnyRole(['PMO', 'Project Manager']) || str_contains(strtolower($user->email ?? ''), 'rizki') || str_contains(strtolower($user->email ?? ''), 'kuncoro') || str_contains(strtolower($user->position ?? ''), 'project manager') || str_contains(strtolower($user->position ?? ''), 'pmo'));
    $isMaintenance = $user && ($user->hasAnyRole(['Lead Maintenance', 'Maintenance', 'Managed Service']) || ($user->division && str_contains(strtolower($user->division->name), 'maintenance')));
    $isArchitect = $user && $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA', 'Tech Develop', 'Tech.Develp (R&D)', 'R&D']);
    $isBdm = $user && $user->hasAnyRole(['BDM', 'BusDev', 'Business Development']);
    if ($isDualRoleNovan && $activeRoleView === 'lead_security') {
        $isBdm = false; // Saat mode Lead Security aktif, sidebar beralih ke Team Leader Engineering
    }
    $isPresales = $user && $user->hasAnyRole(['Presales', 'Pre-Sales', 'Lead Pre Sales']);
    $isAdminSupport = $user && $user->hasAnyRole(['Admin Support', 'Admin Logistik', 'Admin']);
    $isCro = $user && $user->hasAnyRole(['CRO', 'Customer Relation Officer', 'Customer Relationship Officer']);
    $isSales = $user && $user->hasAnyRole(['Sales', 'Account Manager']);
    $isWarehouse = $user && ($user->hasRole('Warehouse') || str_contains(strtolower($user->email ?? ''), 'warehouse') || str_contains(strtolower($user->position ?? ''), 'warehouse'));

    $navItems = [];

    if ($isWarehouse || str_starts_with($currentRoute, 'warehouse.')) {
        $navItems = [
            ['key' => 'wh_dashboard',     'label' => 'Dashboard',             'route' => 'warehouse.dashboard'],
            ['key' => 'wh_products',      'label' => 'Produk & Perangkat',    'route' => 'warehouse.products.index'],
            ['key' => 'wh_suppliers',     'label' => 'Supplier / Rekanan',    'route' => 'warehouse.suppliers.index'],
            ['key' => 'wh_po',            'label' => 'Purchase Order (PO)',   'route' => 'warehouse.purchase_orders.index'],
            ['key' => 'wh_do',            'label' => 'Delivery Order (DO)',   'route' => 'warehouse.delivery_orders.index'],
            ['key' => 'wh_stock_opname',  'label' => 'Stock Opname',          'route' => 'warehouse.stock_opname.index'],
            ['key' => 'wh_denah',         'label' => 'Denah Gudang',          'route' => 'warehouse.denah.index'],
        ];
    } elseif ($isExecutiveOrGl) {
        $isHeadDivision = \App\Helpers\ScopeHelper::isHeadDivision($user);

        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',         'route' => 'dashboard.lead'],
            ['key' => 'projects',           'label' => 'Projects',          'route' => $isHeadDivision ? 'head.projects.index' : 'sales.pipeline.index'],
        ];
        if (!$isHeadDivision) {
            $navItems[] = ['key' => 'activities', 'label' => 'Activity Log', 'route' => 'engineer.activity_log.index'];
        }
        $navItems[] = ['key' => 'schedules', 'label' => 'Work Schedule', 'route' => 'schedules.index'];
        $navItems[] = ['key' => 'clients',   'label' => 'Clients',       'route' => 'clients.index'];
        if ($isHeadDivision) {
            $navItems[] = ['key' => 'ms_assets', 'label' => 'Asset', 'route' => 'ms.assets.internal'];
        } else {
            $navItems[] = ['key' => 'inventory', 'label' => 'Inventory', 'route' => 'inventory.index'];
            $navItems[] = ['key' => 'warehouse', 'label' => 'Warehouse', 'route' => 'warehouse.dashboard'];
            $navItems[] = ['key' => 'vendors',   'label' => 'Vendors',   'route' => 'vendors.index'];
        }
        $navItems = array_merge($navItems, [
            ['key' => 'users',              'label' => 'Team & Users',      'route' => 'users.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature', 'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',         'route' => 'timesheets.index'],
        ]);
    } elseif ($isAdminSupport) {
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',             'route' => 'admin_support.dashboard'],
            ['key' => 'admin_documents',    'label' => 'Document Register',     'route' => 'admin_support.documents.index'],
            ['key' => 'admin_checklists',   'label' => 'Document Checklists',   'route' => 'admin_support.checklists.index'],
            ['key' => 'admin_logistics',    'label' => 'Logistics & DO',        'route' => 'admin_support.logistics.index'],
            ['key' => 'warehouse',          'label' => 'Warehouse (Gudang)',    'route' => 'warehouse.dashboard'],
            ['key' => 'admin_inventory',    'label' => 'Serial Number Master',  'route' => 'admin_support.inventory.index'],
            ['key' => 'admin_assets',       'label' => 'Assets & Work Tools',   'route' => 'admin_support.assets.index'],
            ['key' => 'admin_handovers',    'label' => 'Archives & Handover',   'route' => 'admin_support.handovers.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature',     'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',             'route' => 'timesheets.index'],
        ];
    } elseif ($isCro) {
        $navItems = [
            ['key' => 'cro',               'label' => 'Dashboard',             'route' => 'cro.dashboard'],
            ['key' => 'clients',           'label' => 'Client Database',       'route' => 'clients.index'],
            ['key' => 'cro_engagements',   'label' => 'Engagements & Meetings','route' => 'cro.engagements.index'],
            ['key' => 'cro_satisfaction',  'label' => 'Satisfaction (CSAT)',   'route' => 'cro.satisfaction.index'],
            ['key' => 'cro_concerns',      'label' => 'Concerns & Issues',     'route' => 'cro.concerns.index'],
            ['key' => 'cro_retention',     'label' => 'Account Retention',     'route' => 'cro.retention.index'],
            ['key' => 'cro_opportunities', 'label' => 'Expansion Leads',       'route' => 'cro.opportunities.index'],
            // ['key' => 'digital_signatures','label' => 'Digital Signature',     'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',        'label' => 'Timesheet',             'route' => 'timesheets.index'],
        ];
    } elseif ($isMaintenance) {
        // Dedicated Managed Service & Maintenance Portal (Doris, Mario, Eris)
        $navItems = [
            ['key' => 'dashboard',         'label' => 'Dashboard',         'route' => 'ms.dashboard'],
            ['key' => 'ms_projects',       'label' => 'Projects',          'route' => 'ms.projects.index'],
            ['key' => 'ms_tickets',        'label' => 'Tickets & SLA',     'route' => 'ms.tickets.index'],
            ['key' => 'ms_reporting',      'label' => 'Reporting',         'route' => 'ms.reporting.index'],
            // ['key' => 'tasks',             'label' => 'Maintenance Tasks', 'route' => 'tasks.index'],
            // ['key' => 'activities',        'label' => 'Activity Log',      'route' => 'engineer.activity_log.index'],
            ['key' => 'ms_activity_eos',   'label' => 'Activity EOS',      'route' => 'ms.activity_eos.index'],
            ['key' => 'ms_internal_letters','label' => 'Internal Letters', 'route' => 'ms.internal_letters.index'],
            ['key' => 'ms_certificates',   'label' => 'Certificates',      'route' => 'ms.certificates.index'],
            ['key' => 'schedules',         'label' => 'Work Schedule',     'route' => 'schedules.index'],
            ['key' => 'ms_assets',         'label' => 'Asset',             'route' => 'ms.assets.internal'],
            // ['key' => 'digital_signatures','label' => 'Digital Signature', 'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',        'label' => 'Timesheet',         'route' => 'timesheets.index'],
            // ['key' => 'attendance',   'label' => 'Attendance',        'route' => \App\Helpers\ScopeHelper::isTeamLeader($user) ? 'attendance.recap' : 'attendance.index'],
        ];
    } elseif ($isPmoUser) {
        // Project Manager & PMO: Pusat Kontrol Portofolio & Serah Terima Proyek
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',         'route' => 'pmo.dashboard'],
            ['key' => 'projects',           'label' => 'Projects',          'route' => 'pmo.implementations.index'],
            ['key' => 'pmo_reporting',      'label' => 'Reporting',         'route' => 'pmo.reporting.index'],
            // ['key' => 'tasks',               'label' => 'Team Tasks',        'route' => 'tasks.index'],
            ['key' => 'activities',          'label' => 'Activity Log',      'route' => 'engineer.activity_log.index'],
            ['key' => 'schedules',           'label' => 'Work Schedule',     'route' => 'schedules.index'],
            // ['key' => 'digital_signatures',  'label' => 'Digital Signature', 'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',          'label' => 'Timesheet',         'route' => 'timesheets.index'],
        ];
    } elseif ($isArchitect) {
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',          'route' => 'dashboard.architect'],
            ['key' => 'projects',           'label' => 'Projects',           'route' => 'sales.pipeline.index'],
            ['key' => 'schedules',          'label' => 'Work Schedule',      'route' => 'schedules.index'],
            ['key' => 'clients',            'label' => 'Clients',            'route' => 'clients.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature',  'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',          'route' => 'timesheets.index'],
        ];
    } elseif ($isBdm) {
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',     'route' => 'dashboard.bdm'],
            ['key' => 'projects',           'label' => 'Projects',      'route' => 'sales.pipeline.index'],
            ['key' => 'schedules',          'label' => 'Work Schedule', 'route' => 'schedules.index'],
            ['key' => 'clients',            'label' => 'Clients',       'route' => 'clients.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature', 'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',     'route' => 'timesheets.index'],
        ];
    } elseif ($isPresales) {
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',          'route' => 'dashboard.presales'],
            ['key' => 'projects',           'label' => 'Projects',           'route' => 'sales.pipeline.index'],
            ['key' => 'schedules',          'label' => 'Work Schedule',      'route' => 'schedules.index'],
            ['key' => 'clients',            'label' => 'Clients',            'route' => 'clients.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature',  'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',           'route' => 'timesheets.index'],
        ];
    } elseif ($isSales) {
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',           'route' => 'dashboard.sales'],
            ['key' => 'projects',           'label' => 'Projects',            'route' => 'sales.pipeline.index'],
            ['key' => 'activities',         'label' => 'Activity Log',        'route' => 'sales.activities.index'],
            ['key' => 'schedules',          'label' => 'Work Schedule',       'route' => 'schedules.index'],
            ['key' => 'clients',            'label' => 'Clients',             'route' => 'clients.index'],
            ['key' => 'inventory',          'label' => 'Inventory',           'route' => 'inventory.index'],
            ['key' => 'vendors',            'label' => 'Vendors',             'route' => 'vendors.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature',   'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',            'route' => 'timesheets.index'],
        ];
    } elseif (\App\Helpers\ScopeHelper::isTeamLeader($user)) {
        $navItems = [
            ['key' => 'dashboard',         'label' => 'Dashboard',         'route' => 'dashboard.lead'],
            ['key' => 'projects',          'label' => 'Projects',          'route' => 'projects.index'],
            ['key' => 'tasks',             'label' => 'Team Tasks',        'route' => 'tasks.index'],
            ['key' => 'activities',        'label' => 'Activity Log',      'route' => 'engineer.activity_log.index'],
            ['key' => 'ms_activity_eos',   'label' => 'Activity EOS',      'route' => 'engineer.activity_eos.index'],
            ['key' => 'schedules',         'label' => 'Work Schedule',     'route' => 'schedules.index'],
            // ['key' => 'digital_signatures','label' => 'Digital Signature', 'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',        'label' => 'Timesheet',         'route' => 'timesheets.index'],
            // ['key' => 'attendance',  'label' => 'Attendance',        'route' => 'attendance.recap'],
        ];
    } else {
        $navItems = [
            ['key' => 'dashboard',          'label' => 'Dashboard',          'route' => 'dashboard.engineer'],
            // ['key' => 'tasks',              'label' => 'My Tasks',           'route' => 'tasks.index'],
            // ['key' => 'activities',         'label' => 'Activity Log',       'route' => 'engineer.activity_log.index'],
            ['key' => 'ms_activity_eos',    'label' => 'Activity EOS',       'route' => 'engineer.activity_eos.index'],
            ['key' => 'schedules',          'label' => 'Work Schedule',      'route' => 'schedules.index'],
            // ['key' => 'digital_signatures', 'label' => 'Digital Signature',  'route' => 'digital_signatures.index'],
            // ['key' => 'timesheets',         'label' => 'Timesheet',          'route' => 'timesheets.index'],
            // ['key' => 'attendance',  'label' => 'Attendance',         'route' => 'attendance.index'],
        ];
    }

    // Menu Settings selalu ada untuk semua Role
    $navItems[] = ['key' => 'settings', 'label' => 'Settings', 'route' => 'settings.index'];
@endphp

<style>
    #app-sidebar.is-ready {
        transition: width 0.2s ease;
    }

    @media (hover: hover) {
        #app-sidebar .sidebar-nav-item:not(.sidebar-nav-item-active):hover,
        #app-sidebar .sidebar-action:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            color: #fff !important;
            transform: translateX(3px);
        }

        #app-sidebar .sidebar-nav-item:hover svg,
        #app-sidebar .sidebar-action:hover svg {
            opacity: 1;
            transform: scale(1.05);
        }

        #app-sidebar .sidebar-nav-item-active:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.24) !important;
            transform: translateX(2px);
        }
    }

    #app-sidebar .sidebar-nav-item:active,
    #app-sidebar .sidebar-action:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    #app-sidebar .sidebar-nav-item:focus-visible,
    #app-sidebar .sidebar-action:focus-visible {
        outline: 2px solid rgba(255, 255, 255, 0.9);
        outline-offset: 2px;
    }

    @media (prefers-reduced-motion: reduce) {
        #app-sidebar,
        #app-sidebar .sidebar-nav-item,
        #app-sidebar .sidebar-action,
        #app-sidebar .sidebar-action svg {
            transition: none !important;
        }
    }
</style>

<div
    x-data="{
        mobileOpen: false,
        collapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        isHovered: false,
        get isExpanded() {
            return !this.collapsed || this.isHovered || this.mobileOpen;
        },
        toggle() {
            this.collapsed = !this.collapsed;
            localStorage.setItem('sidebarCollapsed', this.collapsed);
        },
        toggleMobile() {
            this.mobileOpen = !this.mobileOpen;
        },
        closeMobile() {
            this.mobileOpen = false;
        }
    }"
    @toggle-sidebar.window="if (window.innerWidth < 1024) { toggleMobile(); } else { toggle(); }"
    @open-sidebar.window="mobileOpen = true"
    @close-sidebar.window="closeMobile()"
    @keydown.escape.window="closeMobile()"
    class="relative"
>
    <!-- MOBILE BACKDROP OVERLAY -->
    <div
        x-show="mobileOpen"
        x-cloak
        @click="closeMobile()"
        x-transition:enter="transition-opacity ease-linear duration-250"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-[#0E0D12]/65 backdrop-blur-xs z-40 lg:hidden"
        style="display: none;"
    ></div>

    <!-- SIDEBAR CONTAINER -->
    <aside
        id="app-sidebar"
        @mouseenter="if (collapsed && window.innerWidth >= 1024) isHovered = true"
        @mouseleave="isHovered = false"
        :class="[
            mobileOpen ? 'translate-x-0 shadow-[0_0_40px_rgba(0,0,0,0.45)]' : '-translate-x-full lg:translate-x-0',
            (collapsed && !isHovered) ? 'lg:w-[76px]' : 'lg:w-[246px]',
            'w-[256px]'
        ]"
        class="fixed inset-y-0 left-0 z-50 lg:static lg:sticky lg:top-0 h-screen bg-[#7A0813] border-r border-white/10 flex flex-col overflow-hidden transition-all duration-300 ease-in-out select-none"
    >

    {{-- Layered Geometric Faceted Red Planes (Matching Official Reference Image) --}}
    <div style="position:absolute; inset:0; pointer-events:none; overflow:hidden; user-select:none; z-index:0;">
        <svg style="width:100%; height:100%; object-fit:cover;" viewBox="0 0 300 1000" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="sbGradBase" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#9E0E1D" />
                    <stop offset="50%" stop-color="#730810" />
                    <stop offset="100%" stop-color="#4D030A" />
                </linearGradient>
                <linearGradient id="sbGrad1" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#C61828" />
                    <stop offset="100%" stop-color="#9E0E1D" />
                </linearGradient>
                <linearGradient id="sbGrad2" x1="100%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#B01423" />
                    <stop offset="100%" stop-color="#7A0813" />
                </linearGradient>
                <linearGradient id="sbGrad3" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#940E1B" />
                    <stop offset="100%" stop-color="#5A040C" />
                </linearGradient>
                <linearGradient id="sbGradHighlight" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#FFA8B2" stop-opacity="0.32" />
                    <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                </linearGradient>
                <filter id="sbDropShadow" x="-20%" y="-20%" width="140%" height="140%">
                    <feDropShadow dx="-6" dy="12" stdDeviation="16" flood-color="#2D0206" flood-opacity="0.55" />
                </filter>
            </defs>

            <!-- Base Gradient Background -->
            <rect width="300" height="1000" fill="url(#sbGradBase)" />

            <!-- Top Facet Plane -->
            <polygon points="0,0 300,0 300,260 0,140" fill="url(#sbGrad1)" />

            <!-- Crossing Diagonal Facet 1 -->
            <polygon points="0,90 300,340 300,580 0,330" fill="url(#sbGrad2)" filter="url(#sbDropShadow)" />

            <!-- Reverse Intersecting Facet 2 -->
            <polygon points="300,240 0,510 0,740 300,470" fill="url(#sbGrad1)" opacity="0.92" filter="url(#sbDropShadow)" />

            <!-- Lower Diagonal Facet 3 -->
            <polygon points="0,590 300,840 300,1000 0,1000" fill="url(#sbGrad3)" filter="url(#sbDropShadow)" />

            <!-- Ambient Luminous Highlight Streaks along Facet Angles -->
            <polygon points="0,90 300,340 300,352 0,102" fill="url(#sbGradHighlight)" />
            <polygon points="300,240 0,510 0,522 300,252" fill="url(#sbGradHighlight)" />
            <polygon points="0,590 300,840 300,852 0,602" fill="url(#sbGradHighlight)" />
        </svg>
    </div>

    <!-- LOGO & BRAND -->
    <div style="position:relative; z-index:10; display:flex; align-items:center; justify-content:space-between; gap:11px; padding:20px 16px 18px; border-bottom:1px solid rgba(255,255,255,0.12); flex-shrink:0;">
        <div style="display:flex; align-items:center; gap:11px; min-width:0;">
            <div style="width:34px; height:34px; flex-shrink:0; display:flex; align-items:center; justify-content:center;">
                <img src="{{ asset('images/ipnet1.png') }}"
                     alt="IPNET Logo"
                     style="width:100%; height:100%; object-fit:contain;">
            </div>
            <div x-show="isExpanded" x-cloak style="transition:opacity 0.2s; min-width:0;">
                <div style="font-family:'Inter',sans-serif; font-weight:700; font-size:14.5px; color:white; line-height:1.1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">IP Network Solusindo</div>
                <div style="font-size:8.5px; color:rgba(255,255,255,0.65); letter-spacing:0.8px; font-weight:700; margin-top:2px; white-space:nowrap;">FIELD SYSTEM MANAGEMENT</div>
            </div>
        </div>

        <!-- Mobile Close Button (X) -->
        <button
            type="button"
            @click="closeMobile()"
            class="lg:hidden w-8 h-8 rounded-lg flex items-center justify-center text-white/70 hover:text-white hover:bg-white/15 transition-all focus:outline-none shrink-0"
            title="Tutup Menu"
            aria-label="Close sidebar"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- NAVIGATION -->
    <div style="position:relative; z-index:10; flex:1; padding:16px 12px; display:flex; flex-direction:column; gap:3px; overflow-y:auto;">
        <div x-show="isExpanded" x-cloak style="font-size:10.5px; font-weight:700; letter-spacing:0.8px; color:rgba(255,255,255,0.48); padding:0 10px 8px; white-space:nowrap;">MAIN MENU</div>

        @foreach($navItems as $item)
            @if(!empty($item['is_header']))
                <div x-show="isExpanded" x-cloak style="font-size:10px; font-weight:800; letter-spacing:0.8px; color:rgba(255,255,255,0.52); padding:14px 10px 6px; text-transform:uppercase;">
                    {{ $item['label'] }}
                </div>
                @continue
            @endif
            @php
                $itemParams = $item['params'] ?? [];
                $itemUrl = !empty($itemParams) ? route($item['route'], $itemParams) : route($item['route']);
                $hasChildren = !empty($item['children']);
                $childActive = false;
                if ($hasChildren) {
                    foreach ($item['children'] as $child) {
                        if ($currentRoute === $child['route']) {
                            $childActive = true;
                            break;
                        }
                    }
                }
                if (isset($itemParams['status'])) {
                    $isActive = ($currentRoute === $item['route']) && (request('status') === $itemParams['status']);
                } else {
                    $isActive = (($currentRoute === $item['route']) || 
                                 ($item['key'] === 'projects' && (in_array($currentRoute, ['sales.pipeline.index', 'sales.pipeline.show', 'sales.pipeline.create', 'projects.show', 'projects.index', 'sales.projects.show', 'pmo.implementations.index', 'head.projects.index']) || str_starts_with($currentRoute, 'sales.handover.'))) ||
                                 ($item['key'] === 'ms_projects' && in_array($currentRoute, ['ms.projects.index', 'ms.projects.show'])) ||
                                 ($item['key'] === 'ms_assets' && in_array($currentRoute, ['ms.assets.index', 'ms.assets.internal', 'ms.assets.external'])) ||
                                 ($item['key'] === 'ms_reporting' && in_array($currentRoute, ['ms.reporting.index', 'ms.reports.index'])) ||
                                 ($item['key'] === 'ms_activity_eos' && in_array($currentRoute, ['ms.activity_eos.index', 'engineer.activity_eos.index'])) ||
                                 ($item['key'] === 'ms_internal_letters' && str_starts_with($currentRoute, 'ms.internal_letters.')) ||
                                 ($item['key'] === 'ms_certificates' && str_starts_with($currentRoute, 'ms.certificates.')) ||
                                 ($item['key'] === 'pmo_reporting' && in_array($currentRoute, ['pmo.reporting.index'])) ||
                                 ($item['key'] === 'ms_monitoring' && (in_array($currentRoute, ['ms.monitoring.index', 'ms.monitoring.pm', 'ms.monitoring.cm']) || $childActive)) ||
                                 ($item['key'] === 'settings' && str_starts_with($currentRoute, 'settings.')) ||
                                 ($item['key'] === 'digital_signatures' && str_starts_with($currentRoute, 'digital_signatures.'))) && (!request()->has('status') || request('status') === '');
                }
            @endphp
            @if($hasChildren)
                <div x-data="{ openMenu: {{ ($isActive || $childActive) ? 'true' : 'false' }} }" style="width:100%;">
                    <button type="button"
                            @click="if (!isExpanded) { toggle(); } openMenu = !openMenu"
                            class="sidebar-nav-item{{ ($isActive || $childActive) ? ' sidebar-nav-item-active' : '' }}"
                            style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; border-radius:12px; font-size:13.5px; font-weight:{{ ($isActive || $childActive) ? '700' : '500' }}; {{ ($isActive || $childActive) ? 'background:white; color:#8F0A0D; box-shadow:0 6px 18px rgba(0,0,0,0.22);' : 'color:rgba(255,255,255,0.85);' }} transition:all 0.15s ease; border:none; background:{{ ($isActive || $childActive) ? 'white' : 'transparent' }}; cursor:pointer; width:100%; text-align:left;">
                        <div style="display:flex; align-items:center; gap:12px; min-width:0;">
                            @if($item['key'] === 'ms_monitoring')
                                <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                </svg>
                            @endif
                            <span x-show="isExpanded" x-cloak>{{ $item['label'] }}</span>
                        </div>
                        <svg x-show="isExpanded" x-cloak style="width:13px; height:13px; flex-shrink:0; transition:transform 0.2s;" :style="{ transform: openMenu ? 'rotate(180deg)' : 'none' }" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="openMenu && isExpanded" x-cloak style="padding-left: 14px; margin-top: 3px; display:flex; flex-direction:column; gap:2px;">
                        @foreach($item['children'] as $child)
                            @php
                                $isSubActive = ($currentRoute === $child['route']);
                            @endphp
                            <a href="{{ route($child['route']) }}"
                               class="sidebar-nav-item{{ $isSubActive ? ' sidebar-nav-item-active' : '' }}"
                               style="display:flex; align-items:center; gap:10px; padding:7.5px 12px; border-radius:10px; font-size:12.5px; font-weight:{{ $isSubActive ? '700' : '500' }}; {{ $isSubActive ? 'background:rgba(255,255,255,0.22); color:#FFFFFF; border-left:3px solid #FFFFFF;' : 'color:rgba(255,255,255,0.78);' }} text-decoration:none; transition:all 0.15s ease;">
                                <span style="width:6px; height:6px; border-radius:50%; background:{{ $isSubActive ? '#FFFFFF' : 'rgba(255,255,255,0.45)' }};"></span>
                                <span>{{ $child['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ $itemUrl }}"
                   class="sidebar-nav-item{{ $isActive ? ' sidebar-nav-item-active' : '' }}"
                   style="display:flex; align-items:center; gap:12px; padding:10px 14px; border-radius:12px; text-decoration:none; font-size:13.5px; font-weight:{{ $isActive ? '700' : '500' }}; {{ $isActive ? 'background:white; color:#8F0A0D; box-shadow:0 6px 18px rgba(0,0,0,0.22);' : 'color:rgba(255,255,255,0.85);' }} transition:all 0.15s ease;">
                    @switch($item['key'])
                    @case('opportunities')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    @break
                    @case('intelligence')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    @break
                    @case('pipeline')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    @break
                    @case('activities')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                    @break
                    @case('digital_signatures')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                    @break
                    @case('settings')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    @break
                    @case('handover')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    @break
                    @case('partnerships')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    @break
                    @case('acquire')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    @break
                    @case('managed_service')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    @break
                    @case('cro')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    @break
                    @case('cro_engagements')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    @break
                    @case('cro_satisfaction')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    @break
                    @case('cro_concerns')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    @break
                    @case('cro_retention')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    @break
                    @case('admin_documents')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    @break
                    @case('admin_checklists')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    @break
                    @case('admin_logistics')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h2m-8 0a2 2 0 100 4 2 2 0 000-4zm10 0a2 2 0 100 4 2 2 0 000-4z"/>
                    </svg>
                    @break
                    @case('admin_inventory')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    @break
                    @case('admin_assets')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    @break
                    @case('admin_handovers')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                    @break
                    @case('cro_opportunities')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                    @break
                    @case('ms_tickets')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                    </svg>
                    @break
                    @case('ms_activity_eos')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    @break
                    @case('internal_asset')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    @break
                    @case('external_asset')
                    @case('ms_assets')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
                    </svg>
                    @break
                    @case('ms_pm')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @break
                    @case('pmo_implementations')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    @break
                    @case('dashboard')
                    @case('pmo_dashboard')
                    @case('admin_dashboard')
                    @case('ms_dashboard')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    @break
                    @case('wh_dashboard')
                    {{-- 1. Dashboard: House Icon (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    @break
                    @case('wh_products')
                    @case('inventory')
                    @case('warehouse')
                    @case('wh_items')
                    {{-- 2. Produk: Isometric 3D Cube/Box (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    @break
                    @case('wh_categories')
                    {{-- 3. Kategori Produk: Price Tag Icon (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    @break
                    @case('wh_units')
                    {{-- 4. Satuan: Briefcase / Scale Unit Icon (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    @break
                    @case('wh_suppliers')
                    {{-- 5. Supplier: Delivery Truck Icon (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 17a2 2 0 100 4 2 2 0 000-4zm10 0a2 2 0 100 4 2 2 0 000-4zm-8-3h8m-8 0V6a1 1 0 00-1-1H3a1 1 0 00-1 1v8a1 1 0 001 1h1m7-1V8a1 1 0 011-1h3.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V14a1 1 0 01-1 1h-1"/>
                    </svg>
                    @break
                    @case('wh_warehouses')
                    {{-- 6. Warehouse: Warehouse Building with Roll-up Door (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-5 9 5v11a1 1 0 01-1 1H4a1 1 0 01-1-1V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 13h8m-8 3h8m-8 3h8M9 9h6"/>
                    </svg>
                    @break
                    @case('wh_po')
                    {{-- 7. Purchase Order: Bulleted Checklist (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16M8 6h.01M8 12h.01M8 18h.01"/>
                    </svg>
                    @break
                    @case('wh_stock_opname')
                    {{-- 8. Stock Opname: Square Checkbox with Tick (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        <rect x="3" y="3" width="18" height="18" rx="4" stroke-width="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12l3 3 5-5" stroke-width="2" />
                    </svg>
                    @break
                    @case('wh_denah')
                    {{-- 10. Denah Gudang: Floor Plan Blueprint & Layout Map --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    @break
                    @case('wh_do')
                    {{-- 9. Delivery Order: Paper Airplane / Send Icon (Sesuai Gambar Screenshot) --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    @break
                    @case('pmo_reporting')
                    @case('ms_reporting')
                    @case('wh_reports')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    @break
                    @case('wh_history')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @break
                    @case('vendors')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    @break
                    @case('clients')
                    {{-- Clients / Corporate Client Database Icon --}}
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    @break
                    @case('projects')
                    @case('ms_projects')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                    </svg>
                    @break
                    @case('ms_monitoring')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    @break
                    @case('ms_internal_letters')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    @break
                    @case('ms_certificates')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                    </svg>
                    @break
                    @case('tasks')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    @break
                    @case('schedules')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    @break
                    @case('timesheets')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @break
                    @case('attendance')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @break
                    @case('users')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    @break
                    @case('profile')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    @break
                    @case('draft_approvals')
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    @break
                    @default
                    <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                    @break
                @endswitch
                    <span x-show="isExpanded" x-cloak>{{ $item['label'] }}</span>
                    @if(isset($item['badge']) && $item['badge'] > 0)
                        <span x-show="isExpanded" x-cloak style="margin-left:auto; background:{{ $isActive ? '#8F0A0D' : '#ef4444' }}; color:white; font-size:10px; font-weight:800; padding:2px 7.5px; border-radius:9999px; line-height:1.2; box-shadow:0 1px 4px rgba(0,0,0,0.2);">
                            {{ $item['badge'] }}
                        </span>
                    @endif
                </a>
            @endif
        @endforeach
    </div>

    <!-- FOOTER -->
    <div style="position:relative; z-index:10; padding:12px; border-top:1px solid rgba(255,255,255,0.12); flex-shrink:0;">
        <form action="{{ route('logout') }}" method="POST" style="width:100%;">
            @csrf
            <button type="submit" class="sidebar-action" style="display:flex; align-items:center; gap:12px; padding:10px 12px; border-radius:8px; width:100%; background:transparent; border:none; cursor:pointer; color:rgba(255,255,255,0.72); font-size:13.5px; transition:all 0.15s ease;">
                <svg style="width:17px; height:17px; flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span x-show="isExpanded" x-cloak>Log Out</span>
            </button>
        </form>
        <button @click="toggle()" class="sidebar-action hidden lg:flex" style="align-items:center; gap:12px; padding:10px 12px; border-radius:8px; width:100%; background:transparent; border:none; cursor:pointer; color:rgba(255,255,255,0.42); font-size:12px; margin-top:2px; transition:all 0.15s ease;">
            <svg style="width:15px; height:15px; flex-shrink:0; transition:transform 0.2s;" :style="{ transform: collapsed ? 'rotate(180deg)' : 'none' }" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <span x-show="isExpanded" x-cloak x-text="collapsed ? 'Expand' : 'Collapse'">Collapse</span>
        </button>
    </div>
</aside>
</div>

<script>
    (function() {
        var isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        var sidebar = document.getElementById('app-sidebar');
        if (sidebar) {
            sidebar.classList.add(isCollapsed ? 'w-[76px]' : 'w-[246px]');
            requestAnimationFrame(function() {
                sidebar.classList.add('is-ready');
            });
        }
    })();
</script>
