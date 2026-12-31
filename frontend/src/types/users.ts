export type ManageableUserRole = 'Pharmacist' | 'Storekeeper'
export type UserRole = ManageableUserRole | 'Administrator'

export interface ManagedUser {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: UserRole[]
  created_at: string | null
  updated_at: string | null
}

export interface UserPayload {
  name?: string
  email?: string
  password?: string
  password_confirmation?: string
  roles?: ManageableUserRole[]
  is_active?: boolean
}

export interface UserQuery {
  search: string
  role?: UserRole
  is_active?: boolean
  per_page: number
  page: number
}
