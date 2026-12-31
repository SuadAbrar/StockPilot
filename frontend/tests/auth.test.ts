import assert from 'node:assert/strict'
import test from 'node:test'
import {
  getAllowedAlertTabs,
  hasAllPermissions,
  hasAnyPermission,
  hasPermission,
  satisfiesPermissions,
} from '../src/utils/permissions.ts'
import { resolveSafeRedirect } from '../src/utils/redirect.ts'

test('permission checks use the real granted permission identifiers', () => {
  const permissions = new Set(['dashboard.view', 'reports.movements.view'])

  assert.equal(hasPermission(permissions, 'dashboard.view'), true)
  assert.equal(hasPermission(permissions, 'reports.movements.view'), true)
  assert.equal(hasPermission(permissions, 'reports.movements.export'), false)
  assert.equal(hasPermission([], 'dashboard.view'), false)
})

test('all-permission checks require every permission', () => {
  const permissions = ['products.update', 'products.update-status']

  assert.equal(hasAllPermissions(permissions, ['products.update']), true)
  assert.equal(hasAllPermissions(permissions, ['products.update', 'products.update-status']), true)
  assert.equal(hasAllPermissions(permissions, ['products.update', 'products.delete']), false)
  assert.equal(hasAllPermissions(permissions, []), true)
})

test('any-permission checks allow a single matching permission', () => {
  const permissions = ['categories.update']

  assert.equal(hasAnyPermission(permissions, ['categories.update', 'categories.delete']), true)
  assert.equal(hasAnyPermission(permissions, ['products.update', 'categories.delete']), false)
  assert.equal(hasAnyPermission(permissions, []), false)
})

test('generic permission requirements support single, all, and any modes', () => {
  const permissions = ['dashboard.view', 'alerts.low-stock.view']

  assert.equal(satisfiesPermissions(permissions, 'dashboard.view'), true)
  assert.equal(satisfiesPermissions(permissions, ['dashboard.view', 'alerts.low-stock.view'], 'all'), true)
  assert.equal(satisfiesPermissions(permissions, ['dashboard.view', 'users.view'], 'all'), false)
  assert.equal(satisfiesPermissions(permissions, ['users.view', 'alerts.low-stock.view'], 'any'), true)
  assert.equal(satisfiesPermissions(permissions, []), true)
})

test('alert tabs are limited to the matching granted permissions', () => {
  assert.deepEqual(
    getAllowedAlertTabs(new Set(['alerts.low-stock.view', 'expired-stock.view'])),
    ['low-stock', 'expired'],
  )
  assert.deepEqual(getAllowedAlertTabs(['alerts.expiry.view']), ['expiring'])
  assert.deepEqual(getAllowedAlertTabs([]), [])
})

test('login redirects only allow internal application paths', () => {
  assert.equal(resolveSafeRedirect('/products?view=active'), '/products?view=active')
  assert.equal(resolveSafeRedirect('/reports/stock-levels'), '/reports/stock-levels')
  assert.equal(resolveSafeRedirect('https://example.com'), '/')
  assert.equal(resolveSafeRedirect('//example.com'), '/')
  assert.equal(resolveSafeRedirect('/\\example.com'), '/')
  assert.equal(resolveSafeRedirect('/login'), '/')
  assert.equal(resolveSafeRedirect('/login?redirect=%2Fproducts'), '/')
  assert.equal(resolveSafeRedirect(['/alerts']), '/alerts')
  assert.equal(resolveSafeRedirect(undefined, '/dashboard'), '/dashboard')
})
