
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-300 lg:translate-x-0"
>
    {{-- Brand --}}
        <div class="flex h-[72px] shrink-0 items-center gap-3 border-b border-slate-100 px-5">

            {{-- Logo --}}
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                <i class="fas fa-utensils text-lg"></i>
            </div>

            {{-- Brand Name --}}
            <div class="min-w-0">
                <h1 class="text-base font-bold tracking-tight text-slate-900">
                    Restaurant
                </h1>

                <p class="text-[10px] font-semibold uppercase tracking-[2px] text-slate-400">
                    Management System
                </p>
            </div>

            {{-- Mobile Close Button --}}
            <button
                type="button"
                @click="sidebarOpen = false"
                class="ml-auto rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 lg:hidden"
                aria-label="Close sidebar"
            >
                <i class="fas fa-times text-lg"></i>
            </button>

        </div>

    {{-- Navigation --}}
    <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6">

        {{-- Shared navigation styles:
             Active: emerald background
             Inactive: slate text with hover
        --}}

        {{-- WORKSPACE --}}
        <div>
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[1.5px] text-slate-400">
                Workspace
            </p>

            {{-- Dashboard --}}
            <a href="{{ route('admin.dashboard') }}"
               class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
               {{ request()->routeIs('admin.dashboard')
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                <i class="fas fa-chart-pie w-5 text-center"></i>
                <span>Dashboard</span>
            </a>

            {{-- Branches --}}
            @can('branches.view')
                <a href="{{ route('admin.branches.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.branches.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-store w-5 text-center"></i>
                    <span>Branches</span>
                </a>
            @endcan

            {{-- Restaurant Tables --}}
            @can('restaurant-tables.view')
                <a href="{{ route('admin.restaurant-tables.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.restaurant-tables.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-chair w-5 text-center"></i>
                    <span>Restaurant Tables</span>
                </a>
            @endcan
        </div>

        {{-- SALES & OPERATIONS --}}
        <div>
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[1.5px] text-slate-400">
                Sales & Operations
            </p>

            {{-- Orders / POS --}}
            @can('orders.view')
                <a href="{{ route('admin.orders.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.orders.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-cash-register w-5 text-center"></i>
                    <span>Orders / POS</span>
                </a>
            @endcan

            {{-- Kitchen --}}
            @can('kitchen.view')
                <a href="{{ route('admin.kitchen.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.kitchen.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-fire-burner w-5 text-center"></i>
                    <span>Kitchen</span>
                </a>
            @endcan

            {{-- Categories --}}
            @can('categories.view')
                <a href="{{ route('admin.categories.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.categories.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-tags w-5 text-center"></i>
                    <span>Categories</span>
                </a>
            @endcan

            {{-- Products --}}
            @can('products.view')
                <a href="{{ route('admin.products.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.products.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-box-open w-5 text-center"></i>
                    <span>Products</span>
                </a>
            @endcan

            {{-- Ingredients --}}
            @can('ingredients.view')
                <a href="{{ route('admin.ingredients.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.ingredients.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-leaf w-5 text-center"></i>
                    <span>Ingredients</span>
                </a>
            @endcan

            {{-- Recipes --}}
            @can('recipes.view')
                <a href="{{ route('admin.recipes.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.recipes.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-book-open w-5 text-center"></i>
                    <span>Recipes</span>
                </a>
            @endcan
        </div>

        {{-- INVENTORY --}}
        <div>
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[1.5px] text-slate-400">
                Inventory
            </p>

            {{-- Inventory Items --}}
            @can('inventory_items.view')
                <a href="{{ route('admin.inventory-items.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.inventory-items.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-cubes w-5 text-center"></i>
                    <span>Inventory Items</span>
                </a>
            @endcan

            {{-- Inventory Stocks --}}
            @can('inventory_stocks.view')
                <a href="{{ route('admin.inventory-stocks.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.inventory-stocks.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-boxes-stacked w-5 text-center"></i>
                    <span>Inventory Stocks</span>
                </a>
            @endcan

            {{-- Inventory Transactions --}}
            @can('inventory_transactions.view')
                <a href="{{ route('admin.inventory-transactions.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.inventory-transactions.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-list-alt w-5 text-center"></i>
                    <span>Inventory Transactions</span>
                </a>
            @endcan

            {{-- Warehouses --}}
            @can('warehouses.view')
                <a href="{{ route('admin.warehouses.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.warehouses.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-warehouse w-5 text-center"></i>
                    <span>Warehouses</span>
                </a>
            @endcan

            {{-- Units --}}
            @can('units.view')
                <a href="{{ route('admin.units.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.units.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-weight-hanging w-5 text-center"></i>
                    <span>Units</span>
                </a>
            @endcan

            {{-- Unit Conversions --}}
            @can('unit_conversions.view')
                <a href="{{ route('admin.unit-conversions.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.unit-conversions.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-exchange-alt w-5 text-center"></i>
                    <span>Unit Conversions</span>
                </a>
            @endcan

            {{-- Stock Adjustments --}}
            @can('stock_adjustments.view')
                <a href="{{ route('admin.stock-adjustments.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.stock-adjustments.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-sliders-h w-5 text-center"></i>
                    <span>Stock Adjustments</span>
                </a>
            @endcan

            {{-- Stock Transfers --}}
            @can('viewAny', App\Models\StockTransfer::class)
                <a href="{{ route('admin.stock-transfers.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.stock-transfers.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-truck-moving w-5 text-center"></i>
                    <span>Stock Transfers</span>
                </a>
            @endcan

            {{-- Low Stock Alerts --}}
            @can('view-low-stock-alerts')
                <a href="{{ route('admin.low-stock-alerts.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.low-stock-alerts.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-exclamation-triangle w-5 text-center"></i>
                    <span>Low Stock Alerts</span>
                </a>
            @endcan
        </div>

        {{-- PROCUREMENT --}}
        <div>
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[1.5px] text-slate-400">
                Procurement
            </p>

            {{-- Suppliers --}}
            @can('suppliers.view')
                <a href="{{ route('admin.suppliers.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.suppliers.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-truck w-5 text-center"></i>
                    <span>Suppliers</span>
                </a>
            @endcan

            {{-- Purchases --}}
            @can('purchases.view')
                <a href="{{ route('admin.purchases.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.purchases.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-shopping-cart w-5 text-center"></i>
                    <span>Purchases</span>
                </a>
            @endcan

            {{-- Purchase Receipts --}}
            @can('purchase_receipts.view')
                <a href="{{ route('admin.purchase-receipts.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.purchase-receipts.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-file-import w-5 text-center"></i>
                    <span>Purchase Receipts</span>
                </a>
            @endcan
        </div>

        {{-- FINANCE --}}
        <div>
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[1.5px] text-slate-400">
                Finance
            </p>

            {{-- Payments --}}
            @can('payments.view')
                <a href="{{ route('admin.payments.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.payments.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-credit-card w-5 text-center"></i>
                    <span>Payments</span>
                </a>
            @endcan

            {{-- Refund Management --}}
            @can('payments.refund')
                <a href="{{ route('admin.refunds.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.refunds.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-undo-alt w-5 text-center"></i>
                    <span>Refund Management</span>
                </a>
            @endcan

            @can('restaurant-tables.view')
                <a href="{{ route('admin.table-sessions.index') }}"
                class="flex items-center gap-3 px-4 py-2 rounded-lg
                {{ request()->routeIs('admin.table-sessions.*')
                        ? 'bg-indigo-600 text-white'
                        : 'text-gray-600 hover:bg-gray-100' }}">
                    <i class="fas fa-clock w-5"></i>
                    <span>Table Sessions</span>
                </a>
            @endcan
        </div>

        {{-- ADMINISTRATION --}}
        <div>
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[1.5px] text-slate-400">
                Administration
            </p>

            {{-- Staff --}}
            @can('users.view')
                <a href="{{ route('admin.staff.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.staff.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-users w-5 text-center"></i>
                    <span>Staff Management</span>
                </a>
            @endcan

            {{-- Reports --}}
            @can('reports.view')
                <a href="{{ route('admin.reports.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.reports.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-chart-line w-5 text-center"></i>
                    <span>Reports & Analytics</span>
                </a>
            @endcan

            {{-- Restaurant Settings --}}
            {{-- @can('settings.view')
                <a href="{{ route('admin.settings.restaurant.index') }}"
                   class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition
                   {{ request()->routeIs('admin.settings.*')
                        ? 'bg-emerald-50 text-emerald-700'
                        : 'text-slate-600 hover:bg-slate-50 hover:text-emerald-700' }}">
                    <i class="fas fa-cog w-5 text-center"></i>
                    <span>Restaurant Settings</span>
                </a>
            @endcan --}}

            @canany(['settings.view', 'branches.view', 'tax_rates.view'])
                <div
                    x-data="{
                        settingsOpen: {{ request()->routeIs('admin.settings.*') || request()->routeIs('admin.branch-settings.*') ? 'true' : 'false' }}
                    }"
                    class="space-y-1"
                >
                    {{-- Settings Dropdown --}}
                    <button
                        type="button"
                        @click="settingsOpen = !settingsOpen"
                        :aria-expanded="settingsOpen.toString()"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium transition
                            {{ request()->routeIs('admin.settings.*') || request()->routeIs('admin.branch-settings.*')
                                ? 'bg-indigo-50 text-indigo-700'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        <span class="flex items-center gap-3">
                            <i class="fas fa-cog w-5 text-center"></i>
                            <span>Settings</span>
                        </span>

                        <i
                            class="fas fa-chevron-down text-xs transition-transform duration-200"
                            :class="settingsOpen ? 'rotate-180' : ''"
                        ></i>
                    </button>

                    {{-- Dropdown Items --}}
                    <div
                        x-cloak
                        x-show="settingsOpen"
                        x-transition
                        class="ml-4 space-y-1 border-l border-slate-200 pl-3"
                    >
                        @can('settings.view')
                            <a
                                href="{{ route('admin.settings.restaurant.index') }}"
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition
                                    {{ request()->routeIs('admin.settings.*')
                                        ? 'bg-indigo-50 font-medium text-indigo-700'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <i class="fas fa-store w-5 text-center"></i>
                                <span>Restaurant Settings</span>
                            </a>
                        @endcan

                        @can('branches.view')
                            <a
                                href="{{ route('admin.branch-settings.index') }}"
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition
                                    {{ request()->routeIs('admin.branch-settings.*')
                                        ? 'bg-indigo-50 font-medium text-indigo-700'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <i class="fas fa-code-branch w-5 text-center"></i>
                                <span>Branch Settings</span>
                            </a>
                        @endcan

                        @can('tax_rates.view')
                            <a href="{{ route('admin.tax-rates.index') }}"
                            class="flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm transition
                            {{ request()->routeIs('admin.tax-rates.*')
                                    ? 'bg-indigo-50 font-semibold text-indigo-700'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">

                                <i class="fas fa-percent w-5 text-center"></i>

                                <span>Tax Settings</span>
                            </a>
                        @endcan
                    </div>
                </div>
            @endcanany

        </div>

    </nav>

    {{-- Footer --}}
    <div class="shrink-0 border-t border-slate-100 p-4">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                <i class="fas fa-utensils"></i>
            </div>
            <div>
                <p class="text-xs font-semibold text-slate-700">
                    Restaurant Management
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    Administration Portal
                </p>
            </div>
        </div>
    </div>
</aside>
