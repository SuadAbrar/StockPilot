import type { Category } from '@/types/catalog'

export type CategoryUsage = 'all' | 'with-products' | 'empty'
export type CategorySort = 'name-asc' | 'name-desc' | 'count-desc' | 'count-asc' | 'newest'

export function normalizeCategoryUsage(value: string): CategoryUsage {
  return value === 'with-products' || value === 'empty' ? value : 'all'
}

export function normalizeCategorySort(value: string): CategorySort {
  return value === 'name-desc' || value === 'count-desc' || value === 'count-asc' || value === 'newest'
    ? value
    : 'name-asc'
}

export function getCategorySummary(categories: Category[]) {
  return {
    total: categories.length,
    withProducts: categories.filter((category) => (category.products_count ?? 0) > 0).length,
    empty: categories.filter((category) => category.products_count === 0).length,
  }
}

export function getVisibleCategories(
  categories: Category[],
  filters: { search: string; usage: string; sort: string },
): Category[] {
  const search = filters.search.trim().toLocaleLowerCase()
  const usage = normalizeCategoryUsage(filters.usage)
  const sort = normalizeCategorySort(filters.sort)
  const matching = categories.filter((category) => {
    const matchesSearch = !search || [category.name, category.description ?? '']
      .some((value) => value.toLocaleLowerCase().includes(search))
    const matchesUsage = usage === 'all'
      || (usage === 'with-products' && (category.products_count ?? 0) > 0)
      || (usage === 'empty' && category.products_count === 0)
    return matchesSearch && matchesUsage
  })

  return matching.sort((a, b) => {
    const byName = a.name.localeCompare(b.name, undefined, { sensitivity: 'base', numeric: true })
    if (sort === 'name-desc') return -byName
    if (sort === 'count-desc' || sort === 'count-asc') {
      const countDifference = (a.products_count ?? 0) - (b.products_count ?? 0)
      return (sort === 'count-desc' ? -countDifference : countDifference) || byName
    }
    if (sort === 'newest') {
      return (Date.parse(b.created_at ?? '') || 0) - (Date.parse(a.created_at ?? '') || 0) || b.id - a.id
    }
    return byName
  })
}
