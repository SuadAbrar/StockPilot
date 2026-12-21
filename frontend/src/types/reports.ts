import type { PaginationMeta, PaginatedResourceCollection } from '@/types/api'

export interface ReportCategory {
  id: number
  name: string
}

export interface StockLevelReportRow {
  id: number
  name: string
  sku: string
  generic_name: string | null
  category: ReportCategory | null
  physical_stock: number
  available_stock: number
  expired_stock: number
  reorder_level: number
  stock_status: 'out_of_stock' | 'low_stock' | 'in_stock'
  is_active: boolean
}

export interface InventoryValuationReportRow {
  id: number
  name: string
  sku: string
  category: ReportCategory | null
  is_active: boolean
  physical_stock: number
  physical_unit_cost: string | null
  physical_valuation: string
  available_stock: number
  available_unit_cost: string | null
  available_valuation: string
  expired_stock: number
  expired_unit_cost: string | null
  expired_valuation: string
  currency: string
}

export interface StockMovementReportRow {
  product: {
    id: number
    name: string
    sku: string
    category: ReportCategory | null
  }
  type: 'in' | 'out' | 'adjustment'
  quantity_total: number
}

export interface StockMovementReportCollection extends PaginatedResourceCollection<StockMovementReportRow> {
  date_range: { from_date: string; to_date: string }
}

export interface ExpiryReportRow {
  id: number
  batch_number: string
  product: { id: number; name: string; sku: string; generic_name: string | null }
  supplier: { id: number; name: string } | null
  expiry_date: string
  remaining_quantity: number
  days_until_expiry: number
  expiry_status: 'expired' | 'expiring' | 'not_expired'
}

export interface ExpiryReportCollection extends PaginatedResourceCollection<ExpiryReportRow> {
  within_days: number
}

export interface StockReportQuery {
  search?: string
  category_id?: number
  status?: 'out_of_stock' | 'low_stock' | 'in_stock'
  active?: 'true' | 'false'
  per_page: number
  page: number
}

export interface MovementReportQuery {
  from_date?: string
  to_date?: string
  per_page: number
  page: number
}

export interface ExpiryReportQuery {
  status?: 'expired' | 'expiring' | 'not_expired'
  within_days: number
  product_id?: number
  per_page: number
  page: number
}

export type ReportPagination = PaginationMeta
