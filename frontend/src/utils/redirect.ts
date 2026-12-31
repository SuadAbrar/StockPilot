export function resolveSafeRedirect(value: unknown, fallback = '/'): string {
  const rawValue = Array.isArray(value) ? value[0] : value

  if (typeof rawValue !== 'string') return fallback

  const candidate = rawValue.trim()

  if (
    !candidate.startsWith('/') ||
    candidate.startsWith('//') ||
    candidate.includes('\\') ||
    candidate === '/login' ||
    candidate.startsWith('/login?')
  ) {
    return fallback
  }

  return candidate
}
