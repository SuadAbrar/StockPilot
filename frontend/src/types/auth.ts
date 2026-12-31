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

export interface ProfileUpdatePayload {
  name: string
  email: string
}

export interface ChangePasswordPayload {
  current_password: string
  password: string
  password_confirmation: string
}
