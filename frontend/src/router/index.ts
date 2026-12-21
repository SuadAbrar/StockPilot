import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'

const moduleView = () => import('@/views/ModulePlaceholderView.vue')
const moduleRoute = (path: string, name: string, title: string, section: string, description: string, stage: string): RouteRecordRaw => ({
  path,
  name,
  component: moduleView,
  meta: { title, section, description, stage },
})

const routes: RouteRecordRaw[] = [
  {
    path: '/',
    name: 'dashboard',
    component: () => import('@/views/DashboardView.vue'),
    meta: {
      title: 'Dashboard',
      section: 'OVERVIEW',
      description: 'A clear view of pharmacy inventory, stock health, and recent activity.',
      stage: 'STAGE 3',
    },
  },
  {
    path: '/products',
    name: 'products',
    component: () => import('@/views/ProductListView.vue'),
    meta: { title: 'Products', section: 'CATALOG', description: 'Browse medicines, monitor stock levels, and manage product details.', stage: 'STAGE 4' },
  },
  {
    path: '/products/new',
    name: 'product-create',
    component: () => import('@/views/ProductFormView.vue'),
    meta: { title: 'Add product', section: 'CATALOG · PRODUCTS', description: 'Add a medicine to the GreenCross Pharmacy catalog.', stage: 'STAGE 4' },
  },
  {
    path: '/products/:id/edit',
    name: 'product-edit',
    component: () => import('@/views/ProductFormView.vue'),
    meta: { title: 'Edit product', section: 'CATALOG · PRODUCTS', description: 'Update the medicine details used across the inventory.', stage: 'STAGE 4' },
  },
  {
    path: '/products/:id',
    name: 'product-detail',
    component: () => import('@/views/ProductDetailView.vue'),
    meta: { title: 'Product details', section: 'CATALOG · PRODUCTS', description: 'Review medicine details and its associated inventory batches.', stage: 'STAGE 4' },
  },
  {
    path: '/categories',
    name: 'categories',
    component: () => import('@/views/CategoryListView.vue'),
    meta: { title: 'Categories', section: 'CATALOG', description: 'Browse the medicine groups used to organize the product catalog.', stage: 'STAGE 4' },
  },
  {
    path: '/suppliers',
    name: 'suppliers',
    component: () => import('@/views/SupplierListView.vue'),
    meta: { title: 'Suppliers', section: 'DIRECTORY', description: 'Manage supplier contacts and review their delivered batches.', stage: 'STAGE 5' },
  },
  {
    path: '/suppliers/new',
    name: 'supplier-create',
    component: () => import('@/views/SupplierFormView.vue'),
    meta: { title: 'Add supplier', section: 'DIRECTORY · SUPPLIERS', description: 'Add a supplier to the pharmacy directory.', stage: 'STAGE 5' },
  },
  {
    path: '/suppliers/:id/edit',
    name: 'supplier-edit',
    component: () => import('@/views/SupplierFormView.vue'),
    meta: { title: 'Edit supplier', section: 'DIRECTORY · SUPPLIERS', description: 'Update supplier contact and directory details.', stage: 'STAGE 5' },
  },
  {
    path: '/suppliers/:id',
    name: 'supplier-detail',
    component: () => import('@/views/SupplierDetailView.vue'),
    meta: { title: 'Supplier details', section: 'DIRECTORY · SUPPLIERS', description: 'Review supplier information and associated inventory batches.', stage: 'STAGE 5' },
  },
  {
    path: '/batches',
    name: 'batches',
    component: () => import('@/views/BatchListView.vue'),
    meta: { title: 'Batches & expiry', section: 'INVENTORY', description: 'Track batch quantities, suppliers, and expiry dates.', stage: 'STAGE 6' },
  },
  {
    path: '/stock/in',
    name: 'stock-in',
    component: () => import('@/views/StockInView.vue'),
    meta: { title: 'Receive stock', section: 'STOCK OPERATIONS', description: 'Record a delivery and add inventory to a medicine batch.', stage: 'STAGE 7' },
  },
  {
    path: '/stock/out',
    name: 'stock-out',
    component: () => import('@/views/StockOutView.vue'),
    meta: { title: 'Issue stock', section: 'STOCK OPERATIONS', description: 'Issue available stock while the backend applies FEFO selection.', stage: 'STAGE 7' },
  },
  {
    path: '/movements',
    name: 'movements',
    component: () => import('@/views/MovementHistoryView.vue'),
    meta: { title: 'Movement history', section: 'STOCK OPERATIONS', description: 'Review the immutable history of inventory movements.', stage: 'STAGE 8' },
  },
  {
    path: '/alerts',
    name: 'alerts',
    component: () => import('@/views/AlertsView.vue'),
    meta: { title: 'Alerts', section: 'INVENTORY HEALTH', description: 'Review low-stock, expiring, and expired inventory alerts.', stage: 'STAGE 8' },
  },
  { path: '/reports', redirect: '/reports/stock-levels' },
  {
    path: '/reports/stock-levels',
    name: 'report-stock-levels',
    component: () => import('@/views/StockLevelsReportView.vue'),
    meta: { title: 'Stock levels', section: 'REPORTS', description: 'Compare physical, available, and expired quantities by product.', stage: 'STAGE 9' },
  },
  {
    path: '/reports/inventory-valuation',
    name: 'report-valuation',
    component: () => import('@/views/InventoryValuationReportView.vue'),
    meta: { title: 'Inventory valuation', section: 'REPORTS', description: 'Review acquisition-cost valuation across physical, available, and expired stock.', stage: 'STAGE 9' },
  },
  {
    path: '/reports/stock-movements',
    name: 'report-movements',
    component: () => import('@/views/StockMovementsReportView.vue'),
    meta: { title: 'Movement report', section: 'REPORTS', description: 'Summarize stock movement quantities across a selected date range.', stage: 'STAGE 9' },
  },
  {
    path: '/reports/expiry',
    name: 'report-expiry',
    component: () => import('@/views/ExpiryReportView.vue'),
    meta: { title: 'Expiry report', section: 'REPORTS', description: 'Review remaining quantities grouped by expiry status.', stage: 'STAGE 9' },
  },
  moduleRoute('/:pathMatch(.*)*', 'not-found', 'Page not found', 'STOCKPILOT', 'The requested workspace page could not be found.', 'PHASE 5'),
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

export default router
