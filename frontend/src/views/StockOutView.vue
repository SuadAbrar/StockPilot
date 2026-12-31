<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { pluralUnit } from '@/utils/formatters'
import { outReasonOptions } from '@/utils/movements'
import { useStockCatalog } from '@/composables/useStockCatalog'
import { getApiErrorDetails } from '@/services/apiClient'
import { stockService } from '@/services/stockService'
import { useAuthStore } from '@/stores/auth'
import type { OutReason } from '@/types/movements'
import type { StockMovementResult, StockOutPayload } from '@/types/stockOperations'

const route = useRoute()
const auth = useAuthStore()
const { products, loading: optionsLoading, error: optionsError, load: loadOptions } = useStockCatalog()
const canViewBatches = computed(() => auth.can('batches.view'))
const canCreateProducts = computed(() => auth.can('products.create'))
const canViewMovements = computed(() => auth.can('stock-movements.view'))
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const issuedMovements = ref<StockMovementResult[]>([])
const successMessage = ref<string | null>(null)

const initialProductId = Number(route.query.product_id)
const form = reactive({
  product_id: Number.isInteger(initialProductId) && initialProductId > 0 ? initialProductId : undefined,
  quantity: 1,
  reason: 'sale' as OutReason,
  reference: '',
  notes: '',
})

const selectedProduct = computed(
  () => products.value.find((product) => product.id === form.product_id) ?? null,
)
const issuedQuantity = computed(() =>
  issuedMovements.value.reduce((sum, movement) => sum + movement.quantity, 0),
)

onMounted(() => void loadOptions())

async function submit(): Promise<void> {
  saving.value = true
  submitError.value = null
  fieldErrors.value = {}
  successMessage.value = null
  issuedMovements.value = []

  const payload: StockOutPayload = {
    product_id: Number(form.product_id),
    quantity: Number(form.quantity),
    reason: form.reason,
    reference: form.reference.trim() || null,
    notes: form.notes.trim() || null,
  }

  try {
    issuedMovements.value = await stockService.stockOut(payload)
    const batchCount = issuedMovements.value.length
    successMessage.value = `Issued ${issuedQuantity.value.toLocaleString()} ${selectedProduct.value?.unit ?? 'units'} from ${batchCount} FEFO batch${batchCount === 1 ? '' : 'es'}.`
    form.quantity = 1
    form.reason = 'sale'
    form.reference = ''
    form.notes = ''
    void loadOptions()
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    submitError.value = details.message
    fieldErrors.value = details.fields
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="page-stack page-stack--form">
    <PageHeader
      kicker="STOCK OPERATIONS"
      title="Issue stock"
      subtitle="Record a dispense or issue. The backend selects eligible batches using FEFO."
    >
      <template #actions>
        <RouterLink v-if="canViewBatches" to="/batches" class="row-action">
          <span>View batches</span>
          <AppIcon name="arrow-right" :size="14" />
        </RouterLink>
      </template>
    </PageHeader>

    <StateBanner
      v-if="optionsError"
      tone="error"
      title="Product options could not be loaded"
      :message="optionsError"
      action-label="Try again"
      @action="loadOptions"
    />

    <div
      v-else-if="optionsLoading && products.length === 0"
      class="surface-card surface-card--padded form-loading"
      aria-label="Loading stock-out form"
    >
      <span v-for="item in 4" :key="item" class="skeleton-line" style="height: 36px"></span>
    </div>

    <StateBanner
      v-else-if="products.length === 0"
      tone="warning"
      title="No active products are available"
      message="Add or activate a product before issuing stock."
    >
      <template v-if="canCreateProducts" #action>
        <RouterLink to="/products/new" class="btn btn--primary btn--sm">Add product</RouterLink>
      </template>
    </StateBanner>

    <form v-else class="operation-form" @submit.prevent="submit">
      <StateBanner v-if="successMessage" tone="success" :message="successMessage">
        <template v-if="canViewMovements" #action>
          <RouterLink to="/movements" class="row-action">View movement history</RouterLink>
        </template>
      </StateBanner>

      <StateBanner
        v-if="submitError"
        tone="error"
        title="Stock could not be issued"
        :message="submitError"
      />

      <section class="surface-card">
        <div class="card-heading">
          <div>
            <h2>Issue details</h2>
            <p>Only available non-expired stock can be issued.</p>
          </div>
          <span class="table-tag">FEFO handled by API</span>
        </div>

        <div class="form-grid">
          <label class="form-field form-field--wide">
            <span>Product <b>*</b></span>
            <select
              v-model.number="form.product_id"
              class="ui-select"
              required
              :aria-invalid="Boolean(fieldErrors.product_id?.[0])"
            >
              <option :value="undefined" disabled>Select a medicine</option>
              <option v-for="product in products" :key="product.id" :value="product.id">
                {{ product.name }} · {{ product.sku }}
              </option>
            </select>
            <small v-if="fieldErrors.product_id?.[0]" class="field-error">
              {{ fieldErrors.product_id[0] }}
            </small>
          </label>

          <div
            v-if="selectedProduct"
            class="available-stock form-field--wide"
            :class="{ 'available-stock--empty': selectedProduct.available_stock === 0 }"
          >
            <span>Available stock</span>
            <strong class="tabular-nums">
              {{ selectedProduct.available_stock.toLocaleString() }}
              <small>{{ selectedProduct.available_stock === 1 ? selectedProduct.unit : pluralUnit(selectedProduct.unit) }}</small>
            </strong>
            <small>
              {{
                selectedProduct.available_stock > 0
                  ? 'Non-expired stock available for issuing'
                  : 'No non-expired stock is currently available'
              }}
            </small>
          </div>

          <label class="form-field">
            <span>Quantity to issue <b>*</b></span>
            <input
              v-model.number="form.quantity"
              class="ui-input tabular-nums"
              required
              type="number"
              min="1"
              step="1"
              :aria-invalid="Boolean(fieldErrors.quantity?.[0])"
            />
            <small v-if="fieldErrors.quantity?.[0]" class="field-error">
              {{ fieldErrors.quantity[0] }}
            </small>
          </label>

          <label class="form-field">
            <span>Issue reason <b>*</b></span>
            <select
              v-model="form.reason"
              class="ui-select"
              required
              :aria-invalid="Boolean(fieldErrors.reason?.[0])"
            >
              <option v-for="option in outReasonOptions" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>
            <small v-if="fieldErrors.reason?.[0]" class="field-error">
              {{ fieldErrors.reason[0] }}
            </small>
          </label>

          <label class="form-field form-field--wide">
            <span>Reference</span>
            <input
              v-model.trim="form.reference"
              class="ui-input"
              maxlength="100"
              placeholder="Sale, prescription or issue number"
              :aria-invalid="Boolean(fieldErrors.reference?.[0])"
            />
            <small v-if="fieldErrors.reference?.[0]" class="field-error">
              {{ fieldErrors.reference[0] }}
            </small>
          </label>

          <label class="form-field form-field--wide">
            <span>Notes</span>
            <textarea
              v-model.trim="form.notes"
              class="ui-textarea"
              maxlength="2000"
              rows="3"
              placeholder="Optional issue notes"
              :aria-invalid="Boolean(fieldErrors.notes?.[0])"
            ></textarea>
            <small v-if="fieldErrors.notes?.[0]" class="field-error">
              {{ fieldErrors.notes[0] }}
            </small>
          </label>
        </div>
      </section>

      <section v-if="issuedMovements.length > 0" class="surface-card">
        <div class="card-heading issued-heading">
          <div>
            <h2>FEFO allocation</h2>
            <p>The backend issued stock from these earliest-expiring batches.</p>
          </div>
          <span class="issued-total tabular-nums">{{ issuedQuantity.toLocaleString() }} units</span>
        </div>
        <div class="allocation-list">
          <article v-for="movement in issuedMovements" :key="movement.id">
            <div>
              <strong class="code-mono">
                {{ movement.batch?.batch_number ?? `Batch #${movement.batch_id}` }}
              </strong>
              <small>{{ movement.batch?.product?.name ?? selectedProduct?.name }}</small>
            </div>
            <span class="issued-delta tabular-nums">−{{ movement.quantity.toLocaleString() }}</span>
            <small class="tabular-nums">
              {{ movement.quantity_before.toLocaleString() }} →
              {{ movement.quantity_after.toLocaleString() }} remaining
            </small>
          </article>
        </div>
      </section>

      <div class="form-actions">
        <span>All eligible batches are checked before any stock is changed.</span>
        <button type="submit" class="btn btn--primary" :disabled="saving">
          {{ saving ? 'Issuing stock…' : 'Issue stock' }}
        </button>
      </div>
    </form>
  </section>
</template>

<style scoped>
.operation-form {
  display: grid;
  gap: 12px;
}

.card-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--color-line-subtle);
}

.card-heading h2 {
  margin: 0;
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 600;
}

.card-heading p {
  margin: 3px 0 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  padding: 12px;
}

.form-field {
  display: grid;
  align-content: start;
  gap: 6px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.form-field--wide {
  grid-column: 1 / -1;
}

.form-field > span b {
  color: var(--status-danger-text);
}

.field-error {
  color: var(--status-danger-text);
  font-size: var(--text-caption);
  font-weight: 500;
}

.available-stock {
  display: grid;
  gap: 4px;
  padding: 14px 16px;
  border: 1px solid var(--status-success-border);
  border-radius: var(--radius-md);
  color: var(--color-ink-secondary);
  background: var(--status-success-bg);
}

.available-stock > span {
  font-size: var(--text-caption);
  font-weight: 600;
}

.available-stock > strong {
  color: var(--status-success-text);
  font-size: 20px;
  font-weight: 700;
}

.available-stock > strong small {
  color: var(--color-muted);
  font-size: var(--text-ui);
  font-weight: 500;
}

.available-stock > small {
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.available-stock--empty {
  border-color: var(--status-danger-border);
  background: var(--status-danger-bg);
}

.available-stock--empty > strong {
  color: var(--status-danger-text);
}

.issued-heading {
  align-items: center;
}

.issued-total {
  color: var(--status-success-text);
  font-size: var(--text-body);
  font-weight: 700;
  white-space: nowrap;
}

.allocation-list {
  display: grid;
  padding: 4px 16px;
}

.allocation-list article {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 4px 12px;
  padding: 14px 0;
  border-bottom: 1px solid var(--color-line-subtle);
}

.allocation-list article:last-child {
  border-bottom: 0;
}

.allocation-list article > div {
  display: grid;
  gap: 2px;
}

.allocation-list article strong {
  color: var(--color-ink);
  font-size: var(--text-body);
}

.allocation-list article small {
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.issued-delta {
  color: var(--status-danger-text);
  font-size: var(--text-body);
  font-weight: 700;
}

.allocation-list article > small {
  grid-column: 1 / -1;
}

.form-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.form-actions > span {
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.form-loading {
  display: grid;
  gap: 12px;
}

@media (max-width: 580px) {
  .form-grid {
    grid-template-columns: 1fr;
    padding: 12px;
  }

  .form-field--wide {
    grid-column: auto;
  }

  .form-actions {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
