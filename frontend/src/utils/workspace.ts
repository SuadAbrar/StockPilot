export type WorkspacePersona = 'administrator' | 'pharmacist' | 'storekeeper' | 'staff'

/**
 * Resolve the primary workspace experience from the user's assigned roles.
 * Administrator takes precedence when a user holds more than one role.
 */
export function resolveWorkspacePersona(roles: readonly string[]): WorkspacePersona {
  if (roles.includes('Administrator')) return 'administrator'
  if (roles.includes('Pharmacist')) return 'pharmacist'
  if (roles.includes('Storekeeper')) return 'storekeeper'
  return 'staff'
}
