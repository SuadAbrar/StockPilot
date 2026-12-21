import { apiClient } from '@/services/apiClient'
import type { PaginatedResourceCollection } from '@/types/api'
import type {
  ExpiryReportCollection,
  ExpiryReportQuery,
  InventoryValuationReportRow,
  MovementReportQuery,
  StockLevelReportRow,
  StockMovementReportCollection,
  StockReportQuery,
} from '@/types/reports'

export const reportService = {
  async getStockLevels(query: StockReportQuery): Promise<PaginatedResourceCollection<StockLevelReportRow>> {
    const response = await apiClient.get<PaginatedResourceCollection<StockLevelReportRow>>('/reports/stock-levels', { params: query })
    return response.data
  },

  async getInventoryValuation(query: StockReportQuery): Promise<PaginatedResourceCollection<InventoryValuationReportRow>> {
    const response = await apiClient.get<PaginatedResourceCollection<InventoryValuationReportRow>>('/reports/inventory-valuation', { params: query })
    return response.data
  },

  async getStockMovements(query: MovementReportQuery): Promise<StockMovementReportCollection> {
    const response = await apiClient.get<StockMovementReportCollection>('/reports/stock-movements', { params: query })
    return response.data
  },

  async getExpiry(query: ExpiryReportQuery): Promise<ExpiryReportCollection> {
    const response = await apiClient.get<ExpiryReportCollection>('/reports/expiry', { params: query })
    return response.data
  },
}
