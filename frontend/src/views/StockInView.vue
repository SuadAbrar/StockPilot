<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getApiErrorDetails } from '@/services/apiClient'
import { stockService } from '@/services/stockService'
import { useStockCatalog } from '@/composables/useStockCatalog'
import type { StockInPayload } from '@/types/stockOperations'

const { products, suppliers, loading: optionsLoading, error: optionsError, supplierError, load: loadOptions } = useStockCatalog(true)
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const successMessage = ref<string | null>(null)

function localToday(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

const today = localToday()
const form = reactive({
  product_id: undefined as number | undefined,
  supplier_id: 0,
  batch_number: '',
  expiry_date: '',
  quantity: 1,
  unit_cost: 0,
  received_at: today,
  reference: '',
  notes: '',
})

const selectedProduct = computed(() => products.value.find((product) => product.id === form.product_id) ?? null)

onMounted(() => void loadOptions())

async function submit(): Promise<void> {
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
  <section class="stock-operation-page">
    <div class="page-heading"><div><p class="page-kicker">STOCK OPERATIONS</p><h2>Receive stock</h2><p class="page-subtitle">Record a supplier delivery and add its quantity to a traceable batch.</p></div><RouterLink to="/batches" class="back-link">View batches →</RouterLink></div>
    <div v-if="optionsError" class="load-error" role="alert"><div><strong>Product options could not be loaded</strong><span>{{ optionsError }}</span></div><button type="button" @click="loadOptions">Try again</button></div>
    <div v-else-if="optionsLoading" class="form-loading" aria-label="Loading stock-in form"><span v-for="item in 7" :key="item"></span></div>
    <div v-else-if="products.length === 0" class="load-error" role="status"><div><strong>No active products are available</strong><span>Add or activate a product before recording stock.</span></div><RouterLink to="/products/new">Add product</RouterLink></div>
    <form v-else class="operation-form" @submit.prevent="submit">
      <div v-if="successMessage" class="success-banner" role="status"><span>✓</span>{{ successMessage }} <RouterLink to="/batches">Review batches</RouterLink></div>
      <div v-if="submitError" class="submit-error" role="alert"><strong>Stock could not be received</strong><span>{{ submitError }}</span></div>
      <section class="form-card"><div class="card-heading"><div><h3>Medicine and batch</h3><p>Every receipt is recorded against a product and batch number.</p></div><span class="required-note">* Required</span></div>
        <div class="form-grid">
          <label class="form-field"><span>Product <b>*</b></span><select v-model.number="form.product_id" required><option :value="undefined" disabled>Select a medicine</option><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select><small v-if="fieldErrors.product_id?.[0]" class="field-error">{{ fieldErrors.product_id[0] }}</small></label>
          <label class="form-field"><span>Supplier</span><select v-model.number="form.supplier_id"><option :value="0">No supplier recorded</option><option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">{{ supplier.name }}</option></select><small v-if="fieldErrors.supplier_id?.[0]" class="field-error">{{ fieldErrors.supplier_id[0] }}</small></label>
          <label class="form-field"><span>Batch number <b>*</b></span><input v-model.trim="form.batch_number" required maxlength="60" placeholder="e.g. GC-AMOX-2701-01" /><small v-if="fieldErrors.batch_number?.[0]" class="field-error">{{ fieldErrors.batch_number[0] }}</small></label>
          <label class="form-field"><span>Expiry date <b>*</b></span><input v-model="form.expiry_date" required type="date" :min="today" /><small v-if="fieldErrors.expiry_date?.[0]" class="field-error">{{ fieldErrors.expiry_date[0] }}</small></label>
        </div>
      </section>
      <p v-if="supplierError" class="supplier-note" role="status">Supplier options could not be loaded. You can still record this receipt without a supplier. <button type="button" @click="loadOptions">Reload options</button></p>
      <section class="form-card"><div class="card-heading"><div><h3>Receipt details</h3><p>Quantities and unit costs are stored in ETB for this receipt.</p></div><span class="currency-tag">ETB</span></div>
        <div class="form-grid form-grid--three">
          <label class="form-field"><span>Quantity <b>*</b></span><input v-model.number="form.quantity" required type="number" min="1" step="1" /><small v-if="fieldErrors.quantity?.[0]" class="field-error">{{ fieldErrors.quantity[0] }}</small></label>
          <label class="form-field"><span>Unit acquisition cost <b>*</b></span><input v-model.number="form.unit_cost" required type="number" min="0" max="99999999.99" step="0.01" /><small v-if="fieldErrors.unit_cost?.[0]" class="field-error">{{ fieldErrors.unit_cost[0] }}</small></label>
          <label class="form-field"><span>Received date</span><input v-model="form.received_at" type="date" /><small v-if="fieldErrors.received_at?.[0]" class="field-error">{{ fieldErrors.received_at[0] }}</small></label>
          <label class="form-field"><span>Reference</span><input v-model.trim="form.reference" maxlength="100" placeholder="Purchase order or delivery note" /><small v-if="fieldErrors.reference?.[0]" class="field-error">{{ fieldErrors.reference[0] }}</small></label>
          <label class="form-field form-field--wide"><span>Notes</span><textarea v-model.trim="form.notes" maxlength="2000" rows="3" placeholder="Optional receipt notes"></textarea><small v-if="fieldErrors.notes?.[0]" class="field-error">{{ fieldErrors.notes[0] }}</small></label>
        </div>
      </section>
      <div class="form-actions"><span>Stock and its immutable “in” movement are saved together.</span><button type="submit" :disabled="saving">{{ saving ? 'Recording receipt…' : 'Record stock in' }}</button></div>
    </form>
  </section>
</template>

<style scoped>
.stock-operation-page { display: grid; max-width: 980px; gap: 15px; margin: 0 auto; }
.page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.back-link { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.operation-form { display: grid; gap: 12px; }
.form-card { padding: 17px; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.card-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding-bottom: 13px; border-bottom: 1px solid #edf1ee; }
.card-heading h3 { margin: 0; color: #293f34; font-size: 12px; }
.card-heading p { margin: 5px 0 0; color: #88958d; font-size: 9px; }
.required-note { color: #9aa59f; font-size: 8px; white-space: nowrap; }
.currency-tag { padding: 5px 7px; border-radius: 6px; color: #437c59; background: #eff8f1; font-size: 8px; font-weight: 700; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding-top: 14px; }
.form-grid--three { grid-template-columns: repeat(3, 1fr); }
.form-field { display: grid; align-content: start; gap: 6px; color: #576a5f; font-size: 9px; }
.form-field--wide { grid-column: 1 / -1; }
.form-field > span b { color: #dc2626; }
.form-field input, .form-field select, .form-field textarea { width: 100%; min-height: 37px; padding: 9px 10px; border: 1px solid #dfe8e2; border-radius: 7px; outline: none; color: #30463a; background: white; font: inherit; font-size: 10px; }
.form-field textarea { resize: vertical; }
.form-field input:focus, .form-field select:focus, .form-field textarea:focus { border-color: #55a67f; box-shadow: 0 0 0 3px #16865b16; }
.field-error { color: #bd3934; font-size: 8px; }
.supplier-note { margin: 0; color: #8a701f; font-size: 8px; }
.supplier-note button { padding: 0 2px; border: 0; color: #796017; background: transparent; font-size: inherit; font-weight: 650; }
.form-actions { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.form-actions > span { color: #849189; font-size: 8px; }
.form-actions button, .load-error > a { display: inline-flex; min-height: 36px; align-items: center; justify-content: center; padding: 0 13px; border: 1px solid #16865b; border-radius: 7px; color: white; background: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.form-actions button:disabled { cursor: wait; opacity: .6; }
.success-banner { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border: 1px solid #d6ebdd; border-radius: 8px; color: #2a704b; background: #f1faf4; font-size: 9px; }
.success-banner > span { display: grid; width: 17px; height: 17px; flex: 0 0 17px; place-items: center; border-radius: 50%; color: white; background: #16865b; font-size: 10px; }
.success-banner a { margin-left: auto; color: #16865b; font-weight: 650; text-decoration: none; white-space: nowrap; }
.submit-error, .load-error { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 13px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; font-size: 9px; }
.submit-error { display: grid; justify-content: stretch; }
.load-error div { display: grid; gap: 4px; }
.load-error strong, .submit-error strong { font-size: 10px; }
.load-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 8px; }
.form-loading { display: grid; gap: 9px; padding: 17px; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.form-loading span { height: 30px; border-radius: 7px; background: #f0f4f1; }
@media (max-width: 700px) { .form-grid--three { grid-template-columns: 1fr 1fr; } }
@media (max-width: 560px) { .page-heading { align-items: flex-start; flex-direction: column; } .form-grid, .form-grid--three { grid-template-columns: 1fr; } .form-field--wide { grid-column: auto; } .form-actions { align-items: flex-end; flex-direction: column; } }
</style>
