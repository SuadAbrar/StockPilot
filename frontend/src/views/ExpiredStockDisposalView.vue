<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import SearchSelect from '@/components/ui/SearchSelect.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import WorkspaceDialog from '@/components/ui/WorkspaceDialog.vue'
import { loadProductFilterOptions, resolveProductOption } from '@/composables/useInventoryOptions'
import { alertService } from '@/services/alertService'
import { getApiErrorDetails } from '@/services/apiClient'
import { batchService } from '@/services/batchService'
import { stockService } from '@/services/stockService'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'
import type { PaginationMeta } from '@/types/api'
import type { InventoryBatch } from '@/types/batches'
import { formatDate, formatExpiryCountdown, pluralUnit } from '@/utils/formatters'

const route = useRoute()
const auth = useAuthStore()
const dashboard = useDashboardStore()

const canViewProducts = computed(() => auth.can('products.view'))
const canViewMovements = computed(() => auth.can('stock-movements.view'))

const items = ref<InventoryBatch[]>([])
const pagination = ref<PaginationMeta | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const successMessage = ref<string | null>(null)
const query = reactive({
  product_id: undefined as number | undefined,
  page: 1,
  per_page: 15,
})
let listRequest = 0

const selectedBatch = ref<InventoryBatch | null>(null)
const dialogOpen = ref(false)
const disposing = ref(false)
const dialogError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const form = reactive({
  quantity: 1,
  reference: '',
  notes: '',
})

const selectedUnitLabel = computed(() =>
  selectedBatch.value?.product?.unit ? pluralUnit(selectedBatch.value.product.unit) : 'units',
)

async function loadExpired(): Promise<void> {
  const current = ++listRequest
  loading.value = true
  error.value = null

  try {
    const result = await alertService.getExpired({
      product_id: query.product_id,
      page: query.page,
      per_page: query.per_page,
    })

    if (current !== listRequest) return

    items.value = result.data
    pagination.value = result.meta
  } catch (requestError: unknown) {
    if (current === listRequest) error.value = getApiErrorDetails(requestError).message
  } finally {
    if (current === listRequest) loading.value = false
  }
}

function changePage(page: number): void {
  query.page = page
  void loadExpired()
}

function changePageSize(size: number): void {
  query.per_page = size
  query.page = 1
  void loadExpired()
}

function clearFilters(): void {
  query.product_id = undefined
  query.page = 1
}

function applyFilters(): void {
  query.page = 1
  void loadExpired()
}

function openDispose(batch: InventoryBatch): void {
  selectedBatch.value = batch
  form.quantity = batch.quantity_on_hand
  form.reference = ''
  form.notes = ''
  fieldErrors.value = {}
  dialogError.value = null
  dialogOpen.value = true
}

function closeDialog(): void {
  if (disposing.value) return
  dialogOpen.value = false
}

async function submitDispose(): Promise<void> {
  const batch = selectedBatch.value
  if (!batch || disposing.value) return

  dialogError.value = null
  fieldErrors.value = {}

  const quantity = Number(form.quantity)
  const errors: Record<string, string[]> = {}

  if (!Number.isInteger(quantity) || quantity < 1) {
    errors.quantity = ['Enter a whole number of at least 1.']
  } else if (quantity > batch.quantity_on_hand) {
    errors.quantity = [`Only ${batch.quantity_on_hand.toLocaleString()} ${selectedUnitLabel.value} remain in this batch.`]
  }

  if (Object.keys(errors).length > 0) {
    fieldErrors.value = errors
    return
  }

  disposing.value = true

  try {
    const result = await stockService.disposeExpired({
      batch_id: batch.id,
      quantity,
      reference: form.reference.trim() || null,
      notes: form.notes.trim() || null,
    })

    dialogOpen.value = false
    const productName = batch.product?.name ?? `Batch #${batch.batch_number}`
    successMessage.value = `Disposed of ${result.movement.quantity.toLocaleString()} ${selectedUnitLabel.value} from ${productName} (batch ${batch.batch_number}).`
    void loadExpired()
    void refreshDashboard()
  } catch (requestError: unknown) {
    const details = getApiErrorDetails(requestError)
    fieldErrors.value = details.fields
    if (Object.keys(details.fields).length === 0) dialogError.value = details.message
  } finally {
    disposing.value = false
  }
}

async function refreshDashboard(): Promise<void> {
  if (!dashboard.summary) return

  await dashboard.fetchDashboard({
    lowStock: auth.can('alerts.low-stock.view'),
    expiring: auth.can('alerts.expiry.view'),
    expired: auth.can('expired-stock.view'),
  })
}

async function openRequestedBatch(): Promise<void> {
  const batchId = Number(route.query.batch_id)
  if (!Number.isInteger(batchId) || batchId <= 0) return

  try {
    const batch = await batchService.getBatch(batchId)
    if (batch.is_expired && batch.quantity_on_hand > 0) openDispose(batch)
  } catch {
    // The list remains the primary entry point if the requested batch cannot be loaded.
  }
}

watch(
  () => query.product_id,
  () => {
    query.page = 1
    void loadExpired()
  },
)

onMounted(() => {
  void loadExpired()
  void openRequestedBatch()
})
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY HEALTH"
      title="Expired stock disposal"
      subtitle="Remove expired batches from on-hand stock with an attributed expiry movement and before-and-after balances."
    >
      <template #actions>
        <RouterLink v-if="canViewMovements" to="/movements" class="row-action">
          <span>Movement history</span>
          <AppIcon name="arrow-right" :size="14" />
        </RouterLink>
      </template>
    </PageHeader>

    <StateBanner v-if="successMessage" tone="success" :message="successMessage">
      <template v-if="canViewMovements" #action>
        <RouterLink to="/movements" class="row-action">View movement history</RouterLink>
      </template>
    </StateBanner>

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <div v-if="canViewProducts" class="filter-field filter-field--search">
          <span class="filter-field__label">Product</span>
          <SearchSelect
            v-model="query.product_id"
            :load="loadProductFilterOptions"
            :resolve="resolveProductOption"
            placeholder="All products"
            aria-label="Product"
          />
        </div>
        <div class="filter-actions">
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>
    </div>

    <StateBanner
      v-if="error"
      tone="error"
      title="Expired stock could not be loaded"
      :message="error"
      action-label="Try again"
      @action="loadExpired"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Expired batches with stock remaining</h2>
          <p class="table-header__meta tabular-nums">
            {{
              loading && !pagination
                ? 'Loading expired stock…'
                : pagination
                  ? `${pagination.total.toLocaleString()} expired batches`
                  : ''
            }}
          </p>
        </div>
        <StatusBadge label="Action required" tone="danger" />
      </div>

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Batch</th>
              <th>Supplier</th>
              <th>Expiry date</th>
              <th>Time remaining</th>
              <th class="num-col">Remaining</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody v-if="loading && items.length === 0">
            <tr v-for="row in 4" :key="row">
              <td v-for="column in 7" :key="column">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!error && items.length === 0">
            <tr>
              <td colspan="7">
                <EmptyState
                  icon="check"
                  title="No expired stock to dispose"
                  description="Expired batches with remaining stock will appear here for disposal."
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="batch in items" :key="batch.id">
              <td>
                <RouterLink
                  v-if="batch.product && canViewProducts"
                  :to="`/products/${batch.product.id}`"
                  class="cell-link product-cell"
                >
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ batch.product.sku }}</span>
                </RouterLink>
                <div v-else-if="batch.product" class="cell-stack product-cell">
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ batch.product.sku }}</span>
                </div>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">Product unavailable</strong>
                  <span class="cell-secondary">Product #{{ batch.product_id }}</span>
                </div>
              </td>
              <td>
                <strong class="code-mono batch-number">{{ batch.batch_number }}</strong>
              </td>
              <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
              <td class="tabular-nums">{{ formatDate(batch.expiry_date) }}</td>
              <td>
                <span class="days-label days-label--expired">
                  {{ formatExpiryCountdown(batch.days_until_expiry, batch.is_expired) }}
                </span>
              </td>
              <td class="num-col">
                <strong class="cell-primary">{{ batch.quantity_on_hand.toLocaleString() }}</strong>
                <span class="quantity-unit">{{ batch.product?.unit ?? 'units' }}</span>
              </td>
              <td>
                <button
                  type="button"
                  class="btn btn--danger btn--sm"
                  @click="openDispose(batch)"
                >
                  <AppIcon name="trash" :size="14" />
                  <span>Dispose</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="pagination"
        :loading="loading"
        item-label="expired batches"
        @page="changePage"
        @size="changePageSize"
      />
    </section>

    <WorkspaceDialog :open="dialogOpen" title="Dispose expired stock" @close="closeDialog">
      <form v-if="selectedBatch" class="disposal-form" novalidate @submit.prevent="submitDispose">
        <div class="disposal-summary">
          <strong>{{ selectedBatch.product?.name ?? `Batch #${selectedBatch.batch_number}` }}</strong>
          <span class="code-mono">{{ selectedBatch.batch_number }}</span>
          <small class="tabular-nums">
            Expired {{ formatDate(selectedBatch.expiry_date) }} ·
            {{ selectedBatch.quantity_on_hand.toLocaleString() }}
            {{ selectedBatch.product?.unit ? pluralUnit(selectedBatch.product.unit) : 'units' }} remaining
          </small>
        </div>

        <StateBanner v-if="dialogError" tone="error" :message="dialogError" />

        <label class="form-field">
          <span>Quantity to dispose <b aria-hidden="true">*</b></span>
          <input
            v-model.number="form.quantity"
            class="ui-input tabular-nums"
            type="number"
            min="1"
            :max="selectedBatch.quantity_on_hand"
            step="1"
            :disabled="disposing"
            :aria-invalid="Boolean(fieldErrors.quantity?.[0])"
          />
          <small v-if="fieldErrors.quantity?.[0]" class="field-error">
            {{ fieldErrors.quantity[0] }}
          </small>
          <small v-else class="field-hint">
            Maximum {{ selectedBatch.quantity_on_hand.toLocaleString() }} {{ selectedUnitLabel }}.
          </small>
        </label>

        <label class="form-field">
          <span>Reference</span>
          <input
            v-model.trim="form.reference"
            class="ui-input"
            maxlength="100"
            placeholder="Disposal record or reference number"
            :disabled="disposing"
            :aria-invalid="Boolean(fieldErrors.reference?.[0])"
          />
          <small v-if="fieldErrors.reference?.[0]" class="field-error">
            {{ fieldErrors.reference[0] }}
          </small>
        </label>

        <label class="form-field">
          <span>Notes</span>
          <textarea
            v-model.trim="form.notes"
            class="ui-textarea"
            maxlength="2000"
            rows="3"
            placeholder="Optional disposal method or witness notes"
            :disabled="disposing"
            :aria-invalid="Boolean(fieldErrors.notes?.[0])"
          ></textarea>
          <small v-if="fieldErrors.notes?.[0]" class="field-error">
            {{ fieldErrors.notes[0] }}
          </small>
        </label>

        <p class="disposal-warning">
          This permanently deducts the entered quantity from batch
          <strong>{{ selectedBatch.batch_number }}</strong> and records an expiry disposal movement.
          This action cannot be undone.
        </p>

        <div class="disposal-actions">
          <button type="button" class="btn btn--secondary" :disabled="disposing" @click="closeDialog">
            Cancel
          </button>
          <button type="submit" class="btn btn--danger" :disabled="disposing">
            {{ disposing ? 'Disposing…' : 'Dispose stock' }}
          </button>
        </div>
      </form>
    </WorkspaceDialog>
  </section>
</template>

<style scoped>
.product-cell {
  max-width: 240px;
}

.product-cell .cell-primary,
.product-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.batch-number {
  color: var(--color-ink);
  font-weight: 600;
}

.days-label {
  font-size: var(--text-ui);
  font-weight: 600;
  white-space: nowrap;
}

.days-label--expired {
  color: var(--status-danger-text);
}

.quantity-unit {
  padding-left: 5px;
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.disposal-form {
  display: grid;
  gap: 12px;
}

.disposal-summary {
  display: grid;
  gap: 3px;
  padding: 10px 12px;
  border-radius: var(--radius-md);
  background: var(--color-surface-subtle);
}

.disposal-summary strong {
  color: var(--color-ink);
  font-size: var(--text-body);
}

.disposal-summary span {
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
}

.disposal-summary small {
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.form-field {
  display: grid;
  align-content: start;
  gap: 6px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.form-field > span b {
  color: var(--status-danger-text);
}

.field-error {
  color: var(--status-danger-text);
  font-size: var(--text-caption);
  font-weight: 500;
}

.field-hint {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 500;
}

.disposal-warning {
  margin: 0;
  padding: 10px 12px;
  border: 1px solid var(--status-danger-border);
  border-radius: var(--radius-md);
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
  font-size: var(--text-caption);
  line-height: 1.5;
}

.disposal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 2px;
}

@media (max-width: 560px) {
  .disposal-actions {
    flex-direction: column-reverse;
  }

  .disposal-actions .btn {
    width: 100%;
  }
}
</style>
