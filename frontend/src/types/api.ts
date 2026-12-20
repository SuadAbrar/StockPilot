export interface ApiResource<T> {
  data: T
}

export interface PaginationMeta {
  current_page: number
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
}

export interface PaginationLink {
  url: string | null
  label: string
  active: boolean
}

export interface PaginatedResourceCollection<T> {
  data: T[]
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
  meta: PaginationMeta & {
    links?: PaginationLink[]
    path?: string
  }
}

export interface LaravelValidationError {
  message: string
  errors?: Record<string, string[]>
}

export interface ApiErrorDetails {
  message: string
  status?: number
  fields: Record<string, string[]>
}
