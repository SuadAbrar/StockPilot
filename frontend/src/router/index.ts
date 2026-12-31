import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { satisfiesPermissions } from '@/utils/permissions'
import { resolveSafeRedirect } from '@/utils/redirect'

const moduleView = () => import('@/views/ModulePlaceholderView.vue')

const moduleRoute = (
  path: string,
  name: string,
  title: string,
  section: string,
  description: string,
  stage: string,
  permissions?: string[],
  planned = false,
  permissionMode: 'all' | 'any' = 'all',
): RouteRecordRaw => ({
  path,
  name,
  component: moduleView,
  meta: { title, section, description, stage, permissions, planned, permissionMode },
})

const routes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/LoginView.vue'),
    meta: {
      title: 'Sign in',
      section: 'AUTHENTICATION',
      description: 'Sign in to the GreenCross Pharmacy inventory workspace.',
      stage: 'STAGE 6',
      layout: 'blank',
      public: true,
    },
  },
  {
    path: '/unauthorized',
    name: 'unauthorized',
    component: () => import('@/views/UnauthorizedView.vue'),
    meta: {
      title: 'Access denied',
      section: 'ACCESS',
      description: 'Your account does not have permission to open this workspace page.',
      stage: 'STAGE 6',
    },
  },
  {
    path: '/',
    name: 'dashboard',
    component: () => import('@/views/DashboardView.vue'),
    meta: {
      title: 'Dashboard',
      section: 'OVERVIEW',
      description: 'A clear view of pharmacy inventory, stock health, and recent activity.',
      stage: 'STAGE 3',
      permissions: ['dashboard.view'],
    },
  },
  {
    path: '/products',
    name: 'products',
    component: () => import('@/views/ProductListView.vue'),
    meta: {
      title: 'Products',
      section: 'CATALOG',
      description: 'Browse medicines, monitor stock levels, and manage product details.',
      stage: 'STAGE 4',
      permissions: ['products.view'],
    },
  },
  {
    path: '/products/new',
    name: 'product-create',
    component: () => import('@/views/ProductFormView.vue'),
    meta: {
      title: 'Add product',
      section: 'CATALOG · PRODUCTS',
      description: 'Add a medicine to the GreenCross Pharmacy catalog.',
      stage: 'STAGE 4',
      permissions: ['products.create'],
    },
  },
  {
    path: '/products/:id/edit',
    name: 'product-edit',
    component: () => import('@/views/ProductFormView.vue'),
    meta: {
      title: 'Edit product',
      section: 'CATALOG · PRODUCTS',
      description: 'Update the medicine details used across the inventory.',
      stage: 'STAGE 4',
      permissions: ['products.update'],
    },
  },
  {
    path: '/products/:id',
    name: 'product-detail',
    component: () => import('@/views/ProductDetailView.vue'),
    meta: {
      title: 'Product details',
      section: 'CATALOG · PRODUCTS',
      description: 'Review medicine details and its associated inventory batches.',
      stage: 'STAGE 4',
      permissions: ['products.view'],
    },
  },
  {
    path: '/categories',
    name: 'categories',
    component: () => import('@/views/CategoryListView.vue'),
    meta: {
      title: 'Categories',
      section: 'CATALOG',
      description: 'Browse the medicine groups used to organize the product catalog.',
      stage: 'STAGE 4',
      permissions: ['categories.view'],
    },
  },
  {
    path: '/suppliers',
    name: 'suppliers',
    component: () => import('@/views/SupplierListView.vue'),
    meta: {
      title: 'Suppliers',
      section: 'DIRECTORY',
      description: 'Manage supplier contacts and review their delivered batches.',
      stage: 'STAGE 5',
      permissions: ['suppliers.view'],
    },
  },
  {
    path: '/suppliers/new',
    name: 'supplier-create',
    component: () => import('@/views/SupplierFormView.vue'),
    meta: {
      title: 'Add supplier',
      section: 'DIRECTORY · SUPPLIERS',
      description: 'Add a supplier to the pharmacy directory.',
      stage: 'STAGE 5',
      permissions: ['suppliers.create'],
    },
  },
  {
    path: '/suppliers/:id/edit',
    name: 'supplier-edit',
    component: () => import('@/views/SupplierFormView.vue'),
    meta: {
      title: 'Edit supplier',
      section: 'DIRECTORY · SUPPLIERS',
      description: 'Update supplier contact and directory details.',
      stage: 'STAGE 5',
      permissions: ['suppliers.update'],
    },
  },
  {
    path: '/suppliers/:id',
    name: 'supplier-detail',
    component: () => import('@/views/SupplierDetailView.vue'),
    meta: {
      title: 'Supplier details',
      section: 'DIRECTORY · SUPPLIERS',
      description: 'Review supplier information and associated inventory batches.',
      stage: 'STAGE 5',
      permissions: ['suppliers.view'],
    },
  },
  {
    path: '/batches',
    name: 'batches',
    component: () => import('@/views/BatchListView.vue'),
    meta: {
      title: 'Batches & expiry',
      section: 'INVENTORY',
      description: 'Track batch quantities, suppliers, and expiry dates.',
      stage: 'STAGE 6',
      permissions: ['batches.view'],
    },
  },
  {
    path: '/stock/in',
    name: 'stock-in',
    component: () => import('@/views/StockInView.vue'),
    meta: {
      title: 'Receive stock',
      section: 'STOCK OPERATIONS',
      description: 'Record a delivery and add inventory to a medicine batch.',
      stage: 'STAGE 7',
      permissions: ['stock.receive'],
    },
  },
  {
    path: '/stock/receive-review',
    name: 'stock-receive-review',
    component: moduleView,
    meta: {
      title: 'Receive review',
      section: 'STOCK OPERATIONS',
      description: 'Review and reconcile incoming stock deliveries before they are posted.',
      stage: 'PLANNED',
      permissions: ['stock.receive-review'],
      planned: true,
    },
  },
  {
    path: '/stock/out',
    name: 'stock-out',
    component: () => import('@/views/StockOutView.vue'),
    meta: {
      title: 'Issue stock',
      section: 'STOCK OPERATIONS',
      description: 'Issue available stock while the backend applies FEFO selection.',
      stage: 'STAGE 7',
      permissions: ['stock.issue'],
    },
  },
  {
    path: '/stock/issue-exception',
    name: 'stock-issue-exception',
    component: moduleView,
    meta: {
      title: 'Issue exceptions',
      section: 'STOCK OPERATIONS',
      description: 'Handle exceptional stock issue cases that require review.',
      stage: 'PLANNED',
      permissions: ['stock.issue-exception'],
      planned: true,
    },
  },
  {
    path: '/stock-adjustments',
    name: 'stock-adjustments',
    component: moduleView,
    meta: {
      title: 'Stock adjustments',
      section: 'STOCK OPERATIONS',
      description: 'Review stock adjustment records and inventory corrections.',
      stage: 'PLANNED',
      permissions: ['stock-adjustments.view'],
      planned: true,
    },
  },
  {
    path: '/expired-stock/dispose',
    name: 'expired-stock-dispose',
    component: () => import('@/views/ExpiredStockDisposalView.vue'),
    meta: {
      title: 'Expired stock disposal',
      section: 'INVENTORY HEALTH',
      description: 'Dispose of expired batches with a traceable expiry stock movement.',
      stage: 'STAGE 8',
      permissions: ['expired-stock.dispose'],
    },
  },
  {
    path: '/movements',
    name: 'movements',
    component: () => import('@/views/MovementHistoryView.vue'),
    meta: {
      title: 'Movement history',
      section: 'STOCK OPERATIONS',
      description: 'Review the immutable history of inventory movements.',
      stage: 'STAGE 8',
      permissions: ['stock-movements.view'],
    },
  },
  {
    path: '/alerts',
    name: 'alerts',
    component: () => import('@/views/AlertsView.vue'),
    meta: {
      title: 'Alerts',
      section: 'INVENTORY HEALTH',
      description: 'Review low-stock, expiring, and expired inventory alerts.',
      stage: 'STAGE 8',
      permissions: ['alerts.low-stock.view', 'alerts.expiry.view', 'expired-stock.view'],
      permissionMode: 'any',
    },
  },
  { path: '/reports', redirect: '/reports/stock-levels' },
  {
    path: '/reports/stock-levels',
    name: 'report-stock-levels',
    component: () => import('@/views/StockLevelsReportView.vue'),
    meta: {
      title: 'Stock levels',
      section: 'REPORTS',
      description: 'Compare physical, available, and expired quantities by product.',
      stage: 'STAGE 9',
      permissions: ['reports.stock-levels.view'],
    },
  },
  {
    path: '/reports/inventory-valuation',
    name: 'report-valuation',
    component: () => import('@/views/InventoryValuationReportView.vue'),
    meta: {
      title: 'Inventory valuation',
      section: 'REPORTS',
      description: 'Review acquisition-cost valuation across physical, available, and expired stock.',
      stage: 'STAGE 9',
      permissions: ['reports.valuation.view'],
    },
  },
  {
    path: '/reports/stock-movements',
    name: 'report-movements',
    component: () => import('@/views/StockMovementsReportView.vue'),
    meta: {
      title: 'Movement report',
      section: 'REPORTS',
      description: 'Summarize stock movement quantities across a selected date range.',
      stage: 'STAGE 9',
      permissions: ['reports.movements.view'],
    },
  },
  {
    path: '/reports/expiry',
    name: 'report-expiry',
    component: () => import('@/views/ExpiryReportView.vue'),
    meta: {
      title: 'Expiry report',
      section: 'REPORTS',
      description: 'Review remaining quantities grouped by expiry status.',
      stage: 'STAGE 9',
      permissions: ['reports.expiry.view'],
    },
  },
  {
    path: '/users',
    name: 'users',
    component: () => import('@/views/UserListView.vue'),
    meta: {
      title: 'Staff accounts',
      section: 'ADMINISTRATION',
      description: 'Create and manage Pharmacist and Storekeeper accounts.',
      stage: 'PHASE 2',
      permissions: ['users.view'],
    },
  },
  {
    path: '/profile',
    name: 'profile',
    component: () => import('@/views/ProfileView.vue'),
    meta: {
      title: 'My profile',
      section: 'ACCOUNT',
      description: 'Review your account access, update your details, and change your password.',
      stage: 'PHASE 2',
      permissions: ['profile.view'],
    },
  },
  moduleRoute(
    '/audit-logs',
    'audit-logs',
    'Audit logs',
    'ADMINISTRATION',
    'Review a traceable record of security and inventory changes.',
    'PLANNED',
    ['audit-logs.view'],
    true,
  ),
  moduleRoute(
    '/settings',
    'settings',
    'Settings',
    'ADMINISTRATION',
    'Configure workspace preferences and operational defaults.',
    'PLANNED',
    ['settings.view'],
    true,
  ),
  moduleRoute('/:pathMatch(.*)*', 'not-found', 'Page not found', 'STOCKPILOT', 'The requested workspace page could not be found.', 'PHASE 5'),
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchUser()
  }

  if (to.meta.public) {
    if (to.name === 'login' && auth.isAuthenticated) {
      return resolveSafeRedirect(to.query.redirect)
    }

    return true
  }

  if (!auth.isAuthenticated) {
    return {
      name: 'login',
      query: to.fullPath && to.fullPath !== '/' ? { redirect: to.fullPath } : {},
    }
  }

  const requiredPermissions = to.meta.permissions ?? []

  if (
    requiredPermissions.length > 0 &&
    !satisfiesPermissions(auth.permissions, requiredPermissions, to.meta.permissionMode ?? 'all')
  ) {
    return { name: 'unauthorized', query: { from: to.fullPath } }
  }

  return true
})

export default router
