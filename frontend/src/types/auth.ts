export interface AuthenticatedUser {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
  permissions: string[]
}

export interface LoginCredentials {
  email: string
  password: string
}
