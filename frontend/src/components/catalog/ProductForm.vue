<script setup lang="ts">
import { reactive } from 'vue'
import { RouterLink } from 'vue-router'
import type { Category, Product, ProductPayload } from '@/types/catalog'

const props = defineProps<{
  categories: Category[]
  initialProduct?: Product
  saving: boolean
  submitError: string | null
  fieldErrors: Record<string, string[]>
}>()

const emit = defineEmits<{ submit: [payload: ProductPayload] }>()

const form = reactive({
  category_id: props.initialProduct?.category_id ?? 0,
  sku: props.initialProduct?.sku ?? '',
  name: props.initialProduct?.name ?? '',
  generic_name: props.initialProduct?.generic_name ?? '',
  unit: props.initialProduct?.unit ?? 'tablet',
  selling_price: props.initialProduct?.selling_price ?? '',
  reorder_level: props.initialProduct?.reorder_level ?? 10,
  is_active: props.initialProduct?.is_active ?? true,
})

function submitForm(): void {
  emit('submit', {
    ...form,
    category_id: Number(form.category_id),
    selling_price: Number(form.selling_price),
    generic_name: form.generic_name.trim() || null,
  })
}

function fieldError(field: string): string | undefined {
  return props.fieldErrors[field]?.[0]
}
</script>

<template>
  <form class="product-form" @submit.prevent="submitForm">
    <div v-if="submitError" class="form-error" role="alert">{{ submitError }}</div>

    <section class="form-section">
      <div class="form-section-heading"><span>01</span><div><h3>Medicine details</h3><p>Identify this product in the pharmacy catalog.</p></div></div>
      <div class="form-grid">
        <label class="form-field form-field--full">
          <span>Product name <b>*</b></span>
          <input v-model.trim="form.name" type="text" maxlength="150" required placeholder="e.g. Amoxicillin 500mg" :aria-invalid="Boolean(fieldError('name'))" />
          <small v-if="fieldError('name')" class="field-error">{{ fieldError('name') }}</small>
        </label>
        <label class="form-field">
          <span>Generic name</span>
          <input v-model.trim="form.generic_name" type="text" maxlength="150" placeholder="e.g. Amoxicillin" :aria-invalid="Boolean(fieldError('generic_name'))" />
          <small v-if="fieldError('generic_name')" class="field-error">{{ fieldError('generic_name') }}</small>
        </label>
        <label class="form-field">
          <span>SKU <b>*</b></span>
          <input v-model.trim="form.sku" type="text" maxlength="50" required placeholder="e.g. AMOX-500" :aria-invalid="Boolean(fieldError('sku'))" />
          <small v-if="fieldError('sku')" class="field-error">{{ fieldError('sku') }}</small>
        </label>
        <label class="form-field">
          <span>Category <b>*</b></span>
          <select v-model.number="form.category_id" required :aria-invalid="Boolean(fieldError('category_id'))">
            <option :value="0" disabled>Select a category</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
          <small v-if="fieldError('category_id')" class="field-error">{{ fieldError('category_id') }}</small>
        </label>
        <label class="form-field">
          <span>Unit <b>*</b></span>
          <input v-model.trim="form.unit" type="text" maxlength="30" required placeholder="tablet, capsule, bottle" :aria-invalid="Boolean(fieldError('unit'))" />
          <small v-if="fieldError('unit')" class="field-error">{{ fieldError('unit') }}</small>
        </label>
      </div>
    </section>

    <section class="form-section">
      <div class="form-section-heading"><span>02</span><div><h3>Pricing & stock threshold</h3><p>Set the retail price and the level that triggers a low-stock alert.</p></div></div>
      <div class="form-grid form-grid--pricing">
        <label class="form-field">
          <span>Selling price (ETB) <b>*</b></span>
          <div class="input-prefix"><span>ETB</span><input v-model="form.selling_price" type="number" min="0.01" max="99999999.99" step="0.01" required placeholder="0.00" :aria-invalid="Boolean(fieldError('selling_price'))" /></div>
          <small v-if="fieldError('selling_price')" class="field-error">{{ fieldError('selling_price') }}</small>
        </label>
        <label class="form-field">
          <span>Reorder level <b>*</b></span>
          <input v-model.number="form.reorder_level" type="number" min="0" step="1" required :aria-invalid="Boolean(fieldError('reorder_level'))" />
          <small v-if="fieldError('reorder_level')" class="field-error">{{ fieldError('reorder_level') }}</small>
        </label>
        <label class="active-toggle">
          <input v-model="form.is_active" type="checkbox" />
          <span class="toggle-indicator"></span>
          <span><strong>Active product</strong><small>Available for pharmacy inventory operations</small></span>
        </label>
      </div>
    </section>

    <div class="form-actions">
      <RouterLink to="/products" class="cancel-button">Cancel</RouterLink>
      <button class="save-button" type="submit" :disabled="saving || categories.length === 0">
        <span v-if="saving" class="button-spinner"></span>
        {{ saving ? 'Saving…' : initialProduct ? 'Save changes' : 'Create product' }}
      </button>
    </div>
  </form>
</template>

<style scoped>
.product-form { display: grid; gap: 14px; max-width: 920px; }
.form-error { padding: 11px 13px; border: 1px solid #f0d4d1; border-radius: 9px; color: #a4413a; background: #fff7f6; font-size: 11px; }
.form-section { overflow: hidden; border: 1px solid #e6ece8; border-radius: 13px; background: white; }
.form-section-heading { display: flex; align-items: center; gap: 11px; padding: 16px 20px; border-bottom: 1px solid #edf1ee; }
.form-section-heading > span { display: grid; width: 28px; height: 28px; place-items: center; border-radius: 8px; color: #16865b; background: #e8f5ee; font-size: 9px; font-weight: 750; }
.form-section-heading h3 { margin: 0; color: #253c32; font-size: 12px; font-weight: 700; }
.form-section-heading p { margin: 4px 0 0; color: #8a9790; font-size: 9px; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 17px 16px; padding: 19px 20px 21px; }
.form-grid--pricing { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.form-field { display: grid; align-content: start; gap: 7px; color: #45574e; font-size: 10px; font-weight: 650; }
.form-field--full { grid-column: 1 / -1; }
.form-field b { color: #d24c46; font-size: 11px; }
.form-field input, .form-field select { width: 100%; height: 39px; padding: 0 11px; border: 1px solid #dfe7e2; border-radius: 8px; outline: none; color: #253a31; background: #fff; font-size: 11px; font-weight: 450; }
.form-field input::placeholder { color: #b2bcb6; }
.form-field input:focus, .form-field select:focus { border-color: #56a982; box-shadow: 0 0 0 3px #16865b16; }
.form-field [aria-invalid='true'] { border-color: #d7473d; }
.field-error { color: #bd3934; font-size: 9px; font-weight: 500; }
.input-prefix { display: flex; height: 39px; overflow: hidden; border: 1px solid #dfe7e2; border-radius: 8px; }
.input-prefix:focus-within { border-color: #56a982; box-shadow: 0 0 0 3px #16865b16; }
.input-prefix > span { display: grid; place-items: center; padding: 0 10px; border-right: 1px solid #e5ebe7; color: #7e8c84; background: #f8faf9; font-size: 9px; }
.input-prefix input { height: 100%; border: 0; border-radius: 0; box-shadow: none; }
.active-toggle { display: flex; grid-column: 1 / -1; align-items: center; gap: 10px; padding: 12px; border: 1px solid #e7ede9; border-radius: 9px; cursor: pointer; }
.active-toggle input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.toggle-indicator { position: relative; width: 32px; height: 18px; flex: 0 0 32px; border-radius: 12px; background: #cdd6d0; transition: background .15s ease; }
.toggle-indicator::after { position: absolute; top: 3px; left: 3px; width: 12px; height: 12px; border-radius: 50%; background: white; box-shadow: 0 1px 3px #0002; content: ''; transition: transform .15s ease; }
.active-toggle input:checked + .toggle-indicator { background: #16865b; }
.active-toggle input:checked + .toggle-indicator::after { transform: translateX(14px); }
.active-toggle input:focus-visible + .toggle-indicator { outline: 3px solid #16865b35; outline-offset: 2px; }
.active-toggle > span:last-child { display: grid; gap: 3px; }
.active-toggle strong { color: #45574e; font-size: 10px; font-weight: 650; }
.active-toggle small { color: #8b9790; font-size: 9px; }
.form-actions { display: flex; justify-content: flex-end; gap: 9px; padding: 3px 0 12px; }
.cancel-button, .save-button { display: inline-flex; min-height: 37px; align-items: center; justify-content: center; gap: 7px; padding: 0 15px; border-radius: 8px; font-size: 10px; font-weight: 650; text-decoration: none; }
.cancel-button { border: 1px solid #dfe7e2; color: #5e6d65; background: white; }
.save-button { border: 1px solid #16865b; color: white; background: #16865b; }
.save-button:hover:not(:disabled) { background: #126d49; }
.save-button:disabled { cursor: wait; opacity: .65; }
.button-spinner { width: 12px; height: 12px; border: 2px solid #ffffff66; border-top-color: white; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 600px) {
  .form-grid, .form-grid--pricing { grid-template-columns: 1fr; padding: 16px; }
  .form-field--full, .active-toggle { grid-column: auto; }
  .form-section-heading { padding: 14px 16px; }
}
@media (prefers-reduced-motion: reduce) { .toggle-indicator, .toggle-indicator::after, .button-spinner { transition: none; animation: none; } }
</style>
