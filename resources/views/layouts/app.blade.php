<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/compact.css') }}">
</head>
<body>
    <div class="app-container">
        <div class="sidebar-overlay" id="sidebarOverlay"></div>
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-logo">
                <a href="{{ route(Auth::user()->role . '.dashboard') }}" class="sidebar-brand">
                    <div class="brand-title">BESTLINK</div>
                    <div class="brand-subtitle">COLLEGE OF THE PHILIPPINES</div>
                </a>
                <p class="sidebar-role">{{ strtoupper(Auth::user()->role) }}</p>
            </div>

            <nav class="sidebar-nav">
                @if(Auth::user()->role === 'accountant')
                    <a href="{{ route('accountant.dashboard') }}" class="{{ request()->routeIs('accountant.dashboard') ? 'active' : '' }}">
                        Dashboard
                    </a>
                    <div class="sidebar-section-label">Financial Management</div>
                    <a href="{{ route('accountant.budgets.overview') }}" class="{{ request()->routeIs('accountant.budgets.*') ? 'active' : '' }}">
                        Budget Planning and Allocation
                    </a>
                    <a href="{{ route('accountant.revenue.index') }}" class="{{ request()->routeIs('accountant.revenue.*') ? 'active' : '' }}">
                        Revenue Management
                    </a>
                    <a href="{{ route('accountant.expenses.index') }}" class="{{ request()->routeIs('accountant.expenses.*') ? 'active' : '' }}">
                        Expense and Disbursement Tracking
                    </a>
                    <a href="{{ route('accountant.payables.index') }}" class="{{ request()->routeIs('accountant.payables.*') ? 'active' : '' }}">
                        Accounts Payable Management
                    </a>
                    <a href="{{ route('accountant.accounts-receivable.index') }}" class="{{ request()->routeIs('accountant.accounts-receivable.*') ? 'active' : '' }}">
                        Accounts Receivable Management
                    </a>
                    <a href="{{ route('accountant.fund-allocations.index') }}" class="{{ request()->routeIs('accountant.fund-allocations.*') ? 'active' : '' }}">
                        Fund Management and Allocation
                    </a>
                    <a href="{{ route('accountant.financial-requests.index') }}" class="{{ request()->routeIs('accountant.financial-requests.*', 'accountant.procurement.*') ? 'active' : '' }}">
                        Procurement and Financial Requests
                    </a>
                    <a href="{{ route('accountant.assets.index') }}" class="{{ request()->routeIs('accountant.assets.*') ? 'active' : '' }}">
                        Asset and Depreciation Management
                    </a>
                    <div class="sidebar-section-label">Reporting</div>
                    <a href="{{ route('accountant.financial-reports.index') }}" class="{{ request()->routeIs('accountant.financial-reports.*', 'accountant.reconciliation.*', 'accountant.reconciliation-records.*') ? 'active' : '' }}">
                        Financial Reporting and Compliance
                    </a>
                    <div class="sidebar-section-label">Audit</div>
                    <a href="{{ route('accountant.audit.index') }}" class="{{ request()->routeIs('accountant.audit.*') ? 'active' : '' }}">
                        Security and Audit Trail
                    </a>
                    <a href="{{ route('accountant.settings.index') }}" class="{{ request()->routeIs('accountant.settings.*') ? 'active' : '' }}">
                        System Settings
                    </a>
                @elseif(Auth::user()->role === 'staff')
                    <a href="{{ route('staff.dashboard') }}" class="{{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('staff.budget-requests.create') }}" class="{{ request()->routeIs('staff.budget-requests.create') ? 'active' : '' }}">
                        Request Budget
                    </a>
                    <a href="{{ route('staff.budget-requests.index') }}" class="{{ request()->routeIs('staff.budget-requests.index', 'staff.budget-requests.show', 'staff.budget-requests.edit') ? 'active' : '' }}">
                        My Requests
                    </a>
                @elseif(Auth::user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('admin.procurementItems.index') }}" class="{{ request()->routeIs('admin.procurementItems.*') ? 'active' : '' }}">
                        Academic Items
                    </a>
                    <a href="{{ route('admin.feeAssessment.index') }}" class="{{ request()->routeIs('admin.feeAssessment.*', 'admin.assessmentRules.*') ? 'active' : '' }}">
                        Fee Assessment
                    </a>
                    <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
                        Payments
                    </a>
                    <a href="{{ route('admin.notifications.index') }}" class="{{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                        Notifications
                    </a>
                @endif
            </nav>

            <div class="sidebar-footer">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-logout">
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-bar admin-top-bar">
                <div class="top-bar-left">
                    <button type="button" id="headerCollapseBtn" class="header-collapse-btn" aria-label="Collapse sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
                    </button>
                    <button class="hamburger" id="sidebarToggle" aria-label="Toggle menu">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                    <div class="admin-title-block">
                        <h1 class="admin-title">@yield('title', 'Dashboard')</h1>
                        <p class="admin-breadcrumb"><a href="{{ route(Auth::user()->role . '.dashboard') }}">Dashboard</a><span class="crumb-sep">&gt;</span><span class="crumb-current">{{ $breadcrumb ?? ucfirst(Auth::user()->role ?? 'Dashboard') }}</span></p>
                    </div>
                </div>
                <div class="top-bar-right">
                    <div class="admin-datetime" aria-label="Current date and time">
                        <span class="datetime-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <span id="adminDate"></span>
                        </span>
                        <span class="datetime-sep" aria-hidden="true"></span>
                        <span class="datetime-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span id="adminTime"></span>
                        </span>
                    </div>
                    @include('layouts.partials.notification-bell')

                    <div class="user-menu">
                        <span class="avatar-circle">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="top-bar-user">
                            <span class="user-name">{{ Auth::user()->name }}</span>
                            <span class="user-role">{{ ucfirst(Auth::user()->role) }}</span>
                        </span>
                        <div class="user-dropdown">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            <div class="content-area">
                @yield('content')
            </div>

            <footer class="app-footer">
                <p>&copy; 2026 Bestlink College of the Philippines. All rights reserved.</p>
                <p class="footer-tagline">Together for a Brighter Tomorrow.</p>
            </footer>
        </main>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
    <script>
        // Session keep-alive: ping every 10 minutes while the tab is open
        // so long-open pages don't expire/logout on their own.
        (function () {
            setInterval(function () {
                fetch("{{ route('keep-alive') }}", { credentials: 'same-origin' }).catch(function () {});
            }, 10 * 60 * 1000);
        })();
    </script>
    <style>
        .sidebar-collapse-btn { width: 100%; display: flex; align-items: center; justify-content: center; gap: 6px; margin-bottom: 8px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; color: #0f2a5a; font-size: 0.8rem; font-weight: 600; cursor: pointer; font-family: inherit; transition: background-color .15s, color .15s; }
        .sidebar-collapse-btn:hover { background: #eff6ff; color: #2563eb; }
        .sidebar-collapse-btn .collapse-icon { font-size: 0.9rem; line-height: 1; }
        .header-collapse-btn { display: none; align-items: center; justify-content: center; width: 36px; height: 36px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; color: #0f2a5a; font-size: 1rem; font-weight: 700; cursor: pointer; font-family: inherit; transition: background-color .15s, color .15s; }
        .header-collapse-btn:hover { background: #eff6ff; color: #2563eb; }
        .header-collapse-btn .collapse-icon { font-size: 0.95rem; line-height: 1; }
        .header-collapse-btn svg { width: 18px; height: 18px; }
        @media (min-width: 993px) { .header-collapse-btn { display: inline-flex; } }
        .admin-top-bar { gap: 16px; }
        .admin-datetime { display: flex; align-items: center; gap: 12px; background: #EFF6FF; border: 1px solid #DBEAFE; border-radius: 10px; padding: 8px 16px; white-space: nowrap; }
        .admin-datetime .datetime-item { display: flex; align-items: center; gap: 8px; font-size: 0.83rem; color: #0f2a5a; font-weight: 500; }
        .admin-datetime .datetime-item svg { width: 15px; height: 15px; color: #2563EB; flex-shrink: 0; }
        .admin-datetime #adminTime { font-variant-numeric: tabular-nums; font-weight: 600; }
        .admin-datetime .datetime-sep { width: 1px; height: 18px; background: #BFDBFE; flex-shrink: 0; }
        .admin-title-block { display: flex; flex-direction: column; line-height: 1.25; min-width: 0; }
        .admin-title { margin: 0; font-size: 1.15rem; font-weight: 700; color: #0f2a5a; white-space: nowrap; }
        .admin-breadcrumb { margin: 2px 0 0; font-size: 0.78rem; color: #64748b; white-space: nowrap; }
        .admin-breadcrumb a { color: #64748b; text-decoration: none; }
        .admin-breadcrumb a:hover { color: #2563EB; text-decoration: underline; }
        .admin-breadcrumb .crumb-sep { margin: 0 6px; color: #94a3b8; }
        .admin-breadcrumb .crumb-current { color: #2563EB; font-weight: 500; }
        @media (min-width: 993px) {
            .app-container.sidebar-collapsed .sidebar { flex: 0 0 0; width: 0 !important; min-width: 0; padding: 0; border: none; overflow: hidden; }
            .app-container.sidebar-collapsed .main-content { margin-left: 0 !important; }
            .app-container.sidebar-collapsed .sidebar > * { opacity: 0; pointer-events: none; }
        }
    </style>
    <script>
        (function () {
            var container = document.querySelector('.app-container');
            var hamburger = document.getElementById('sidebarToggle');
            if (!container) return;

            function setCollapsed(state) {
                container.classList.toggle('sidebar-collapsed', state);
                try { localStorage.setItem('sidebarCollapsed', state ? '1' : '0'); } catch (e) {}
            }

            try {
                if (localStorage.getItem('sidebarCollapsed') === '1') setCollapsed(true);
            } catch (e) {}

            if (hamburger) {
                hamburger.addEventListener('click', function () {
                    if (window.innerWidth > 992) {
                        setCollapsed(!container.classList.contains('sidebar-collapsed'));
                    }
                });
            }

            var headerBtn = document.getElementById('headerCollapseBtn');
            if (headerBtn) {
                headerBtn.addEventListener('click', function () {
                    setCollapsed(!container.classList.contains('sidebar-collapsed'));
                });
            }
        })();
    </script>
    <script>
        (function () {
            var dateEl = document.getElementById('adminDate');
            var timeEl = document.getElementById('adminTime');
            if (!dateEl || !timeEl) return;
            const updateDateTime = () => {
                const now = new Date();
                dateEl.textContent = now.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
                timeEl.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            };
            updateDateTime();
            setInterval(updateDateTime, 1000);
        })();
    </script>
    @stack('scripts')
</body>
</html>
