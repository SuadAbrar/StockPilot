import 'vue-router'

export {}

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    section?: string
    description?: string
    stage?: string
    layout?: 'app' | 'blank'
    public?: boolean
    permissions?: string[]
    permissionMode?: 'all' | 'any'
    planned?: boolean
  }
}
