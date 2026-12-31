import axios, { type AxiosError } from 'axios'
import type { ApiErrorDetails, LaravelValidationError } from '@/types/api'

const configuredBaseUrl = import.meta.env.VITE_API_BASE_URL?.trim()

function resolveApiOrigin(): string {
  if (configuredBaseUrl) {
    return new URL(configuredBaseUrl, window.location.origin).origin
  }

  return window.location.origin
}

export const apiClient = axios.create({
  baseURL: configuredBaseUrl || '/api',
  withCredentials: true,
  withXSRFToken: true,
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  timeout: 15_000,
})

const csrfClient = axios.create({
  baseURL: resolveApiOrigin(),
  withCredentials: true,
  headers: {
    Accept: 'application/json',
  },
})

export interface ApiAuthHandlers {
  onUnauthorized?: () => void
  onForbidden?: (details: ApiErrorDetails) => void
}

let authHandlers: ApiAuthHandlers = {}

export function setApiAuthHandlers(handlers: ApiAuthHandlers): void {
  authHandlers = handlers
}

export async function ensureCsrfCookie(): Promise<void> {
  await csrfClient.get('/sanctum/csrf-cookie')
}

apiClient.interceptors.request.use(async (config) => {
  const method = config.method?.toLowerCase() ?? 'get'

  if (!['get', 'head', 'options'].includes(method)) {
    await ensureCsrfCookie()
  }

  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (axios.isAxiosError(error)) {
      const status = error.response?.status
      const requestUrl = error.config?.url ?? ''

      if (status === 401 && !requestUrl.endsWith('/login') && !requestUrl.endsWith('/logout')) {
        authHandlers.onUnauthorized?.()
      } else if (status === 403) {
        authHandlers.onForbidden?.(getApiErrorDetails(error))
      }
    }

    return Promise.reject(error)
  },
)

export function getApiErrorDetails(error: unknown): ApiErrorDetails {
  if (axios.isAxiosError<LaravelValidationError>(error)) {
    return normalizeAxiosError(error)
  }

  return {
    message: error instanceof Error ? error.message : 'An unexpected error occurred.',
    fields: {},
  }
}

function normalizeAxiosError(error: AxiosError<LaravelValidationError>): ApiErrorDetails {
  const response = error.response

  return {
    message:
      response?.data?.message ??
      (response
        ? `The request failed with status ${response.status}.`
        : 'Unable to reach the StockPilot API. Check your connection and try again.'),
    status: response?.status,
    fields: response?.data?.errors ?? {},
  }
}
