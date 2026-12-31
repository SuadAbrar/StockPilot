<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import SearchSelect from '@/components/ui/SearchSelect.vue'
import { loadProductOptions, loadSupplierOptions, resolveProductOption, resolveSupplierOption } from '@/composables/useInventoryOptions'
import { productService } from '@/services/productService'
import { batchService } from '@/services/batchService'
import { formatCurrency, formatDate, pluralUnit } from '@/utils/formatters'
import type { Product } from '@/types/catalog'
import { getApiErrorDetails } from '@/services/apiClient'
import { stockService } from '@/services/stockService'
import { useAuthStore } from '@/stores/auth'
import type { StockInPayload } from '@/types/stockOperations'

const route = useRoute()
const auth = useAuthStore()
const canViewBatches = computed(() => auth.can('batches.view'))
const canViewProducts = computed(() => auth.can('products.view'))
const canViewSuppliers = computed(() => auth.can('suppliers.view'))
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const successMessage = ref<string | null>(null)

function localToday(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

const today = localToday()
const initialProductId = Number(route.query.product_id)

const form = reactive({
  product_id: Number.isInteger(initialProductId) && initialProductId > 0 ? initialProductId : undefined,
  supplier_id: 0,
  batch_number: '',
  expiry_date: '',
  quantity: 1,
  unit_cost: 0,
  received_at: today,
  reference: '',
  notes: '',
})

const selectedProduct = ref<Product | null>(null)
const nextExpiry = ref<string | null>(null)
const contextError = ref(false)
const totalCost = computed(() => Number(form.quantity || 0) * Number(form.unit_cost || 0))
watch(() => form.product_id, async (id, _, onCleanup) => {
  let active = true
  onCleanup(() => { active = false })
  selectedProduct.value = null
  nextExpiry.value = null
  contextError.value = false
  if (!id) return
  try {
    const [product, batches] = await Promise.all([
      canViewProducts.value ? productService.getProduct(id) : Promise.resolve(null),
      canViewBatches.value
        ? batchService.getBatches({ search: '', product_id: id, status: 'available', per_page: 1, page: 1 })
        : Promise.resolve(null),
    ])
    if (active) {
      selectedProduct.value = product
      nextExpiry.value = batches?.data[0]?.expiry_date ?? null
    }
  } catch {
    if (active) contextError.value = true
  }
}, { immediate: true })

async function submit(): Promise<void> {
  if (!form.product_id) {
    fieldErrors.value = { product_id: ['Select a product from the search results.'] }
    return
  }
  saving.value = true
  submitError.value = null
  fieldErrors.value = {}
  successMessage.value = null

  const payload: StockInPayload = {
    product_id: Number(form.product_id),
    supplier_id: form.supplier_id || null,
    batch_number: form.batch_number.trim(),
    expiry_date: form.expiry_date,
    quantity: Number(form.quantity),
    unit_cost: Number(form.unit_cost),
    received_at: form.received_at || null,
    reference: form.reference.trim() || null,
    notes: form.notes.trim() || null,
  }

  try {
    const result = await stockService.stockIn(payload)
    successMessage.value = `Received ${result.movement.quantity.toLocaleString()} ${selectedProduct.value?.unit ?? 'units'} into batch ${result.batch.batch_number}.`
    form.batch_number = ''
    form.expiry_date = ''
    form.quantity = 1
    form.unit_cost = 0
    form.received_at = today
    form.reference = ''
    form.notes = ''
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
      title="Receive stock"
      subtitle="Record a supplier delivery and add its quantity to a traceable batch."
    >
      <template #actions>
        <RouterLink v-if="canViewBatches" to="/batches" class="row-action">
          <span>View batches</span>
          <AppIcon name="arrow-right" :size="14" />
        </RouterLink>
      </template>
    </PageHeader>

    <form class="operation-form" @submit.prevent="submit">
      <StateBanner v-if="successMessage" tone="success" :message="successMessage">
        <template v-if="canViewBatches" #action>
          <RouterLink to="/batches" class="row-action">Review batches</RouterLink>
        </template>
      </StateBanner>

      <StateBanner
        v-if="submitError"
        tone="error"
        title="Stock could not be received"
        :message="submitError"
      />

      <section class="surface-card">
        <div class="card-heading">
          <div>
            <h2>Medicine and batch</h2>
            <p>Every receipt is recorded against a product and batch number.</p>
          </div>
          <span class="required-note">* Required</span>
        </div>

        <div class="form-grid">
          <label class="form-field">
            <span>Product <b>*</b></span>
            <SearchSelect v-model="form.product_id" :load="loadProductOptions" :resolve="resolveProductOption"
              aria-label="Product" placeholder="Search medicines by name or SKU" required :allow-clear="false"
              :invalid="Boolean(fieldErrors.product_id?.[0])" />
            <small v-if="selectedProduct" class="product-context">
              {{ selectedProduct.available_stock.toLocaleString() }} {{ selectedProduct.available_stock === 1 ? selectedProduct.unit : pluralUnit(selectedProduct.unit) }} available
              · {{ nextExpiry ? 'Next expiry ' + formatDate(nextExpiry) : 'No available batches' }}
            </small>
            <small v-else-if="contextError" class="field-error">Stock details could not be loaded.</small>
            <small v-if="fieldErrors.product_id?.[0]" class="field-error">
              {{ fieldErrors.product_id[0] }}
            </small>
          </label>

          <label v-if="canViewSuppliers" class="form-field">
            <span>Supplier</span>
            <SearchSelect :model-value="form.supplier_id || undefined"
              @update:model-value="form.supplier_id = $event ?? 0"
              :load="loadSupplierOptions" :resolve="resolveSupplierOption"
              aria-label="Supplier" placeholder="Search suppliers or leave blank" :invalid="Boolean(fieldErrors.supplier_id?.[0])" />
            <small v-if="fieldErrors.supplier_id?.[0]" class="field-error">
              {{ fieldErrors.supplier_id[0] }}
            </small>
          </label>

          <label class="form-field">
            <span>Batch number <b>*</b></span>
            <input
              v-model.trim="form.batch_number"
              class="ui-input code-mono"
              required
              maxlength="60"
              placeholder="e.g. GC-AMOX-2701-01"
              :aria-invalid="Boolean(fieldErrors.batch_number?.[0])"
            />
            <small v-if="fieldErrors.batch_number?.[0]" class="field-error">
              {{ fieldErrors.batch_number[0] }}
            </small>
          </label>

          <label class="form-field">
            <span>Expiry date <b>*</b></span>
            <input
              v-model="form.expiry_date"
              class="ui-input tabular-nums"
              required
              type="date"
              :min="today"
              :aria-invalid="Boolean(fieldErrors.expiry_date?.[0])"
            />
            <small v-if="fieldErrors.expiry_date?.[0]" class="field-error">
              {{ fieldErrors.expiry_date[0] }}
            </small>
          </label>
        </div>
      </section>

      <section class="surface-card">
        <div class="card-heading">
          <div>
            <h2>Receipt details</h2>
            <p>Quantities and unit costs are stored in ETB for this receipt.</p>
          </div>
          <span class="table-tag">ETB</span>
        </div>

        <div class="form-grid form-grid--three">
          <label class="form-field">
            <span>Quantity <b>*</b></span>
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
            <span>Unit acquisition cost <b>*</b></span>
            <input
              v-model.number="form.unit_cost"
              class="ui-input tabular-nums"
              required
              type="number"
              min="0"
              max="99999999.99"
              step="0.01"
              :aria-invalid="Boolean(fieldErrors.unit_cost?.[0])"
            />
            <small v-if="fieldErrors.unit_cost?.[0]" class="field-error">
              {{ fieldErrors.unit_cost[0] }}
            </small>
          </label>

          <label class="form-field">
            <span>Received date</span>
            <input
              v-model="form.received_at"
              class="ui-input tabular-nums"
              type="date"
              :aria-invalid="Boolean(fieldErrors.received_at?.[0])"
            />
            <small v-if="fieldErrors.received_at?.[0]" class="field-error">
              {{ fieldErrors.received_at[0] }}
            </small>
          </label>

          <label class="form-field form-field--wide">
            <span>Reference</span>
            <input
              v-model.trim="form.reference"
              class="ui-input"
              maxlength="100"
              placeholder="Purchase order or delivery note"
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
              placeholder="Optional receipt notes"
              :aria-invalid="Boolean(fieldErrors.notes?.[0])"
            ></textarea>
            <small v-if="fieldErrors.notes?.[0]" class="field-error">
              {{ fieldErrors.notes[0] }}
            </small>
          </label>
        </div>
      </section>

      <div class="form-actions">
        <span aria-live="polite">Receipt total <strong>{{ formatCurrency(totalCost) }}</strong></span>
        <button type="submit" class="btn btn--primary" :disabled="saving">
          {{ saving ? 'Recording receipt…' : 'Record stock in' }}
        </button>
      </div>
    </form>
  </section>
</template>

<style scoped>
.operation-form .surface-card { overflow: visible; }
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

.required-note {
  color: var(--color-muted);
  font-size: var(--text-caption);
  white-space: nowrap;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  padding: 12px;
}

.form-grid--three {
  grid-template-columns: repeat(3, 1fr);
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

.product-context { color: var(--color-muted); font-weight: 400; }
.form-actions {
  position: sticky;
  bottom: 0;
  z-index: 5;
  padding: 12px 16px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-lg);
  background: var(--color-white);
  box-shadow: var(--shadow-elevated);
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

@media (max-width: 720px) {
  .form-grid--three {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 580px) {
  .form-grid,
  .form-grid--three {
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
