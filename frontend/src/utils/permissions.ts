export type PermissionCollection = ReadonlySet<string> | readonly string[]
export type PermissionMode = 'all' | 'any'
export type AlertTab = 'low-stock' | 'expiring' | 'expired'

export const alertTabOrder: readonly AlertTab[] = ['low-stock', 'expiring', 'expired']

const alertTabPermissions: Record<AlertTab, string> = {
  'low-stock': 'alerts.low-stock.view',
  expiring: 'alerts.expiry.view',
  expired: 'expired-stock.view',
}

function toPermissionSet(permissions: PermissionCollection): ReadonlySet<string> {
  return permissions instanceof Set ? permissions : new Set(permissions)
}

export function hasPermission(permissions: PermissionCollection, permission: string): boolean {
  return toPermissionSet(permissions).has(permission)
}

export function hasAllPermissions(
  permissions: PermissionCollection,
  required: readonly string[],
): boolean {
  if (required.length === 0) return true

  const granted = toPermissionSet(permissions)

  return required.every((permission) => granted.has(permission))
}

export function hasAnyPermission(
  permissions: PermissionCollection,
  required: readonly string[],
): boolean {
  const granted = toPermissionSet(permissions)

  return required.some((permission) => granted.has(permission))
}

export function satisfiesPermissions(
  permissions: PermissionCollection,
  required: string | readonly string[],
  mode: PermissionMode = 'all',
): boolean {
  const requirements = typeof required === 'string' ? [required] : required

  if (requirements.length === 0) return true

  return mode === 'any'
    ? hasAnyPermission(permissions, requirements)
    : hasAllPermissions(permissions, requirements)
}

export function getAllowedAlertTabs(permissions: PermissionCollection): AlertTab[] {
  return alertTabOrder.filter((tab) => hasPermission(permissions, alertTabPermissions[tab]))
}
