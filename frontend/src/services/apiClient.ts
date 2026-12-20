import axios, { type AxiosError } from 'axios'
import type { ApiErrorDetails, LaravelValidationError } from '@/types/api'

const configuredBaseUrl = import.meta.env.VITE_API_BASE_URL?.trim()

export const apiClient = axios.create({
  baseURL: configuredBaseUrl || '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 15_000,
})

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
