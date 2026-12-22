const currencyFormatter = new Intl.NumberFormat('en-ET', {
  style: 'currency',
  currency: 'ETB',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

const dateFormatter = new Intl.DateTimeFormat('en', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
})

const shortDateFormatter = new Intl.DateTimeFormat('en', {
  day: '2-digit',
  month: 'short',
})

const dateTimeFormatter = new Intl.DateTimeFormat('en', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

/**
 * Format a numeric or string monetary value in Ethiopian Birr (ETB).
 */
export function formatCurrency(value: number | string | null | undefined): string {
  if (value === null || value === undefined || value === '') return '—'
  const numeric = Number(value)
  if (Number.isNaN(numeric)) return String(value)
  return currencyFormatter.format(numeric)
}

/**
 * Format an ISO date string (YYYY-MM-DD) as a readable short date.
 */
export function formatDate(value: string | null | undefined): string {
  if (!value) return '—'
  const date = new Date(`${value}T00:00:00`)
  return Number.isNaN(date.getTime()) ? value : dateFormatter.format(date)
}

/**
 * Format an ISO timestamp as a short day/month label for compact dashboard rows.
 */
export function formatShortDate(value: string | null | undefined): string {
  if (!value) return '—'
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : shortDateFormatter.format(date)
}

/**
 * Format an ISO datetime string with date and 24h/locale time.
 */
export function formatDateTime(value: string | null | undefined): string {
  if (!value) return '—'
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? value : dateTimeFormatter.format(date)
}

/**
 * Format a batch's days until expiry into a consistent pharmacy label.
 */
export function formatExpiryCountdown(
  daysUntilExpiry: number,
  isExpired: boolean,
  mode: 'short' | 'full' = 'full',
): string {
  if (isExpired || daysUntilExpiry < 0) {
    const days = Math.abs(daysUntilExpiry)
    return mode === 'short'
      ? `${days}d overdue`
      : `${days} day${days === 1 ? '' : 's'} expired`
  }

  if (daysUntilExpiry === 0) {
    return 'Expires today'
  }

  if (mode === 'short') {
    return `In ${daysUntilExpiry}d`
  }

  return daysUntilExpiry <= 30
    ? `Expiring in ${daysUntilExpiry} day${daysUntilExpiry === 1 ? '' : 's'}`
    : `${daysUntilExpiry} day${daysUntilExpiry === 1 ? '' : 's'} remaining`
}

export function pluralUnit(unit: string): string {
  const irregular: Record<string, string> = { box: 'boxes', strip: 'strips', bottle: 'bottles', unit: 'units', tablet: 'tablets', capsule: 'capsules' }
  const lower = unit.toLowerCase()
  const plural = irregular[lower] ?? (/[^aeiou]y$/i.test(unit) ? unit.slice(0, -1) + 'ies' : /(?:s|x|ch|sh)$/i.test(unit) ? unit + 'es' : unit + 's')
  return unit[0] === unit[0]?.toUpperCase() ? plural.charAt(0).toUpperCase() + plural.slice(1) : plural
}
