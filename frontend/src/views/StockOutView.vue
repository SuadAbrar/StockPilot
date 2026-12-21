<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getApiErrorDetails } from '@/services/apiClient'
import { stockService } from '@/services/stockService'
import { useStockCatalog } from '@/composables/useStockCatalog'
import type { StockMovementResult, StockOutPayload } from '@/types/stockOperations'

const { products, loading: optionsLoading, error: optionsError, load: loadOptions } = useStockCatalog()
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const issuedMovements = ref<StockMovementResult[]>([])
const successMessage = ref<string | null>(null)
const form = reactive({ product_id: undefined as number | undefined, quantity: 1, reference: '', notes: '' })
const selectedProduct = computed(() => products.value.find((product) => product.id === form.product_id) ?? null)
const issuedQuantity = computed(() => issuedMovements.value.reduce((sum, movement) => sum + movement.quantity, 0))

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
    reference: form.reference.trim() || null,
    notes: form.notes.trim() || null,
  }

  try {
    issuedMovements.value = await stockService.stockOut(payload)
    const batchCount = issuedMovements.value.length
    successMessage.value = `Issued ${issuedQuantity.value.toLocaleString()} ${selectedProduct.value?.unit ?? 'units'} from ${batchCount} FEFO batch${batchCount === 1 ? '' : 'es'}.`
    form.quantity = 1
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
  <section class="stock-operation-page">
    <div class="page-heading"><div><p class="page-kicker">STOCK OPERATIONS</p><h2>Issue stock</h2><p class="page-subtitle">Record a dispense or issue. The backend selects eligible batches using FEFO.</p></div><RouterLink to="/batches" class="back-link">View batches →</RouterLink></div>
    <div v-if="optionsError" class="load-error" role="alert"><div><strong>Product options could not be loaded</strong><span>{{ optionsError }}</span></div><button type="button" @click="loadOptions">Try again</button></div>
    <div v-else-if="optionsLoading && products.length === 0" class="form-loading" aria-label="Loading stock-out form"><span v-for="item in 4" :key="item"></span></div>
    <div v-else-if="products.length === 0" class="load-error" role="status"><div><strong>No active products are available</strong><span>Add or activate a product before issuing stock.</span></div><RouterLink to="/products/new">Add product</RouterLink></div>
    <form v-else class="operation-form" @submit.prevent="submit">
      <div v-if="successMessage" class="success-banner" role="status"><span>✓</span>{{ successMessage }} <RouterLink to="/movements">View movement history</RouterLink></div>
      <div v-if="submitError" class="submit-error" role="alert"><strong>Stock could not be issued</strong><span>{{ submitError }}</span></div>
      <section class="form-card"><div class="card-heading"><div><h3>Issue details</h3><p>Only available non-expired stock can be issued.</p></div><span class="fefo-tag">FEFO handled by API</span></div>
        <div class="form-grid">
          <label class="form-field form-field--wide"><span>Product <b>*</b></span><select v-model.number="form.product_id" required><option :value="undefined" disabled>Select a medicine</option><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select><small v-if="fieldErrors.product_id?.[0]" class="field-error">{{ fieldErrors.product_id[0] }}</small></label>
          <div v-if="selectedProduct" class="available-stock" :class="{ 'available-stock--empty': selectedProduct.available_stock === 0 }"><span>Available stock</span><strong>{{ selectedProduct.available_stock.toLocaleString() }} <small>{{ selectedProduct.unit }}{{ selectedProduct.available_stock === 1 ? '' : 's' }}</small></strong><small>{{ selectedProduct.available_stock > 0 ? 'Non-expired stock available for issuing' : 'No non-expired stock is currently available' }}</small></div>
          <label class="form-field"><span>Quantity to issue <b>*</b></span><input v-model.number="form.quantity" required type="number" min="1" step="1" /><small v-if="fieldErrors.quantity?.[0]" class="field-error">{{ fieldErrors.quantity[0] }}</small></label>
          <label class="form-field"><span>Reference</span><input v-model.trim="form.reference" maxlength="100" placeholder="Sale, prescription or issue number" /><small v-if="fieldErrors.reference?.[0]" class="field-error">{{ fieldErrors.reference[0] }}</small></label>
          <label class="form-field form-field--wide"><span>Notes</span><textarea v-model.trim="form.notes" maxlength="2000" rows="3" placeholder="Optional reason or issue notes"></textarea><small v-if="fieldErrors.notes?.[0]" class="field-error">{{ fieldErrors.notes[0] }}</small></label>
        </div>
      </section>
      <section v-if="issuedMovements.length > 0" class="issued-card"><div class="issued-heading"><div><h3>FEFO allocation</h3><p>The backend issued stock from these earliest-expiring batches.</p></div><span>{{ issuedQuantity.toLocaleString() }} units</span></div><div class="allocation-list"><article v-for="movement in issuedMovements" :key="movement.id"><div><strong>{{ movement.batch?.batch_number ?? `Batch #${movement.batch_id}` }}</strong><small>{{ movement.batch?.product?.name ?? selectedProduct?.name }}</small></div><span>−{{ movement.quantity.toLocaleString() }}</span><small>{{ movement.quantity_before.toLocaleString() }} → {{ movement.quantity_after.toLocaleString() }} remaining</small></article></div></section>
      <div class="form-actions"><span>All eligible batches are checked before any stock is changed.</span><button type="submit" :disabled="saving">{{ saving ? 'Issuing stock…' : 'Issue stock' }}</button></div>
    </form>
  </section>
</template>

<style scoped>
.stock-operation-page { display: grid; max-width: 920px; gap: 15px; margin: 0 auto; }
.page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.back-link { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.operation-form { display: grid; gap: 12px; }
.form-card, .issued-card { padding: 17px; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.card-heading, .issued-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding-bottom: 13px; border-bottom: 1px solid #edf1ee; }
.card-heading h3, .issued-heading h3 { margin: 0; color: #293f34; font-size: 12px; }
.card-heading p, .issued-heading p { margin: 5px 0 0; color: #88958d; font-size: 9px; }
.fefo-tag { padding: 5px 7px; border-radius: 6px; color: #3c7552; background: #eff8f1; font-size: 8px; font-weight: 650; white-space: nowrap; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding-top: 14px; }
.form-field { display: grid; align-content: start; gap: 6px; color: #576a5f; font-size: 9px; }
.form-field--wide { grid-column: 1 / -1; }
.form-field > span b { color: #dc2626; }
.form-field input, .form-field select, .form-field textarea { width: 100%; min-height: 37px; padding: 9px 10px; border: 1px solid #dfe8e2; border-radius: 7px; outline: none; color: #30463a; background: white; font: inherit; font-size: 10px; }
.form-field textarea { resize: vertical; }
.form-field input:focus, .form-field select:focus, .form-field textarea:focus { border-color: #55a67f; box-shadow: 0 0 0 3px #16865b16; }
.field-error { color: #bd3934; font-size: 8px; }
.available-stock { display: grid; align-content: center; gap: 4px; padding: 10px 12px; border: 1px solid #dceee2; border-radius: 8px; color: #5f7668; background: #f4faf5; }
.available-stock > span { font-size: 8px; }
.available-stock > strong { color: #16865b; font-size: 17px; }
.available-stock > strong small { color: #6d8174; font-size: 9px; font-weight: 500; }
.available-stock > small { color: #89978e; font-size: 8px; }
.available-stock--empty { border-color: #eedbd8; background: #fff8f7; }
.available-stock--empty > strong { color: #b13d37; }
.issued-heading { align-items: center; }
.issued-heading > span { color: #16865b; font-size: 11px; font-weight: 700; white-space: nowrap; }
.allocation-list { display: grid; }
.allocation-list article { display: grid; grid-template-columns: 1fr auto; gap: 5px 10px; padding: 11px 1px; border-bottom: 1px solid #f0f3f1; }
.allocation-list article:last-child { border-bottom: 0; }
.allocation-list article > div { display: grid; gap: 4px; }
.allocation-list article strong { color: #364d40; font-size: 9px; }
.allocation-list article small { color: #8a9790; font-size: 8px; }
.allocation-list article > span { color: #a9443d; font-size: 10px; font-weight: 700; }
.allocation-list article > small { grid-column: 1 / -1; }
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
@media (max-width: 600px) { .page-heading { align-items: flex-start; flex-direction: column; } .form-grid { grid-template-columns: 1fr; } .form-field--wide { grid-column: auto; } .form-actions { align-items: flex-end; flex-direction: column; } }
</style>
