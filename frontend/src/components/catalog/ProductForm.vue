<script setup lang="ts">
import { reactive } from 'vue'
import { RouterLink } from 'vue-router'
import StateBanner from '@/components/ui/StateBanner.vue'
import type { Category, Product, ProductPayload } from '@/types/catalog'

const props = defineProps<{
  categories: Category[]
  initialProduct?: Product
  saving: boolean
  submitError: string | null
  fieldErrors: Record<string, string[]>
  canManageStatus: boolean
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
  const payload: ProductPayload = {
    category_id: Number(form.category_id),
    sku: form.sku,
    name: form.name,
    generic_name: form.generic_name.trim() || null,
    unit: form.unit,
    selling_price: Number(form.selling_price),
    reorder_level: form.reorder_level,
  }

  if (props.canManageStatus) {
    payload.is_active = form.is_active
  }

  emit('submit', payload)
}

function fieldError(field: string): string | undefined {
  return props.fieldErrors[field]?.[0]
}
</script>

<template>
  <form class="product-form" @submit.prevent="submitForm">
    <StateBanner v-if="submitError" tone="error" :message="submitError" />

    <section class="surface-card">
      <div class="form-section-heading">
        <span class="step-badge">01</span>
        <div>
          <h2>Medicine details</h2>
          <p>Identify this product in the pharmacy catalog.</p>
        </div>
      </div>

      <div class="form-grid">
        <label class="form-field form-field--full">
          <span>Product name <b>*</b></span>
          <input
            v-model.trim="form.name"
            type="text"
            class="ui-input"
            maxlength="150"
            required
            placeholder="e.g. Amoxicillin 500mg"
            :aria-invalid="Boolean(fieldError('name'))"
          />
          <small v-if="fieldError('name')" class="field-error">{{ fieldError('name') }}</small>
        </label>

        <label class="form-field">
          <span>Generic name</span>
          <input
            v-model.trim="form.generic_name"
            type="text"
            class="ui-input"
            maxlength="150"
            placeholder="e.g. Amoxicillin"
            :aria-invalid="Boolean(fieldError('generic_name'))"
          />
          <small v-if="fieldError('generic_name')" class="field-error">
            {{ fieldError('generic_name') }}
          </small>
        </label>

        <label class="form-field">
          <span>SKU <b>*</b></span>
          <input
            v-model.trim="form.sku"
            type="text"
            class="ui-input code-mono"
            maxlength="50"
            required
            placeholder="e.g. AMOX-500"
            :aria-invalid="Boolean(fieldError('sku'))"
          />
          <small v-if="fieldError('sku')" class="field-error">{{ fieldError('sku') }}</small>
        </label>

        <label class="form-field">
          <span>Category <b>*</b></span>
          <select
            v-model.number="form.category_id"
            class="ui-select"
            required
            :aria-invalid="Boolean(fieldError('category_id'))"
          >
            <option :value="0" disabled>Select a category</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
          <small v-if="fieldError('category_id')" class="field-error">
            {{ fieldError('category_id') }}
          </small>
        </label>

        <label class="form-field">
          <span>Unit <b>*</b></span>
          <input
            v-model.trim="form.unit"
            type="text"
            class="ui-input"
            maxlength="30"
            required
            placeholder="tablet, capsule, bottle"
            :aria-invalid="Boolean(fieldError('unit'))"
          />
          <small v-if="fieldError('unit')" class="field-error">{{ fieldError('unit') }}</small>
        </label>
      </div>
    </section>

    <section class="surface-card">
      <div class="form-section-heading">
        <span class="step-badge">02</span>
        <div>
          <h2>Pricing &amp; stock threshold</h2>
          <p>Set the retail price and the level that triggers a low-stock alert.</p>
        </div>
      </div>

      <div class="form-grid">
        <label class="form-field">
          <span>Selling price (ETB) <b>*</b></span>
          <div class="input-prefix" :class="{ 'input-prefix--invalid': Boolean(fieldError('selling_price')) }">
            <span>ETB</span>
            <input
              v-model="form.selling_price"
              type="number"
              class="tabular-nums"
              min="0.01"
              max="99999999.99"
              step="0.01"
              required
              placeholder="0.00"
              :aria-invalid="Boolean(fieldError('selling_price'))"
            />
          </div>
          <small v-if="fieldError('selling_price')" class="field-error">
            {{ fieldError('selling_price') }}
          </small>
        </label>

        <label class="form-field">
          <span>Reorder level <b>*</b></span>
          <input
            v-model.number="form.reorder_level"
            type="number"
            class="ui-input tabular-nums"
            min="0"
            step="1"
            required
            :aria-invalid="Boolean(fieldError('reorder_level'))"
          />
          <small v-if="fieldError('reorder_level')" class="field-error">
            {{ fieldError('reorder_level') }}
          </small>
        </label>

        <label v-if="canManageStatus" class="active-toggle">
          <input v-model="form.is_active" type="checkbox" />
          <span class="toggle-indicator" aria-hidden="true"></span>
          <span>
            <strong>Active product</strong>
            <small>Available for pharmacy inventory operations</small>
          </span>
        </label>
      </div>
    </section>

    <div class="form-actions">
      <RouterLink to="/products" class="btn btn--secondary">Cancel</RouterLink>
      <button class="btn btn--primary" type="submit" :disabled="saving || categories.length === 0">
        <span v-if="saving" class="button-spinner" aria-hidden="true"></span>
        <span>{{ saving ? 'Saving…' : initialProduct ? 'Save changes' : 'Create product' }}</span>
      </button>
    </div>
  </form>
</template>

<style scoped>
.product-form {
  display: grid;
  gap: 12px;
}

.form-section-heading {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid var(--color-line-subtle);
}

.step-badge {
  display: grid;
  width: 32px;
  height: 32px;
  flex: 0 0 32px;
  place-items: center;
  border-radius: var(--radius-md);
  color: var(--status-success-text);
  background: var(--status-success-bg);
  font-size: var(--text-caption);
  font-weight: 700;
}

.form-section-heading h2 {
  margin: 0;
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 600;
}

.form-section-heading p {
  margin: 2px 0 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px 12px;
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

.form-field--full {
  grid-column: 1 / -1;
}

.form-field b {
  color: var(--status-danger-text);
}

.field-error {
  color: var(--status-danger-text);
  font-size: var(--text-caption);
  font-weight: 500;
}

.input-prefix {
  display: flex;
  min-height: 40px;
  overflow: hidden;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.input-prefix:focus-within {
  border-color: var(--color-emerald);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-brand) 18%, transparent);
}

.input-prefix--invalid {
  border-color: var(--status-danger-text);
}

.input-prefix > span {
  display: grid;
  place-items: center;
  padding: 0 12px;
  border-right: 1px solid var(--color-line);
  color: var(--color-muted);
  background: var(--color-surface-subtle);
  font-size: var(--text-caption);
  font-weight: 600;
}

.input-prefix input {
  width: 100%;
  padding: 0 12px;
  border: 0;
  outline: none;
  color: var(--color-ink);
  background: transparent;
  font-size: var(--text-body);
  font-weight: 400;
}

.active-toggle {
  position: relative;
  display: flex;
  grid-column: 1 / -1;
  align-items: center;
  gap: 12px;
  padding: 14px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  cursor: pointer;
}

.active-toggle input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
}

.toggle-indicator {
  position: relative;
  width: 38px;
  height: 22px;
  flex: 0 0 38px;
  border-radius: 999px;
  background: var(--color-switch-track);
  transition: background-color 0.15s ease;
}

.toggle-indicator::after {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: var(--color-switch-thumb);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
  content: '';
  transition: transform 0.15s ease;
}

.active-toggle input:checked + .toggle-indicator {
  background: var(--color-action);
}

.active-toggle input:checked + .toggle-indicator::after {
  transform: translateX(16px);
}

.active-toggle input:focus-visible + .toggle-indicator {
  outline: 2px solid var(--color-emerald);
  outline-offset: 2px;
}

.active-toggle > span:last-child {
  display: grid;
  gap: 2px;
}

.active-toggle strong {
  color: var(--color-ink);
  font-size: var(--text-ui);
  font-weight: 600;
}

.active-toggle small {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 400;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 4px 0 12px;
}

.button-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.45);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 640px) {
  .form-grid {
    grid-template-columns: 1fr;
    padding: 12px;
  }

  .form-field--full,
  .active-toggle {
    grid-column: auto;
  }

  .input-prefix input {
    font-size: 1rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .toggle-indicator,
  .toggle-indicator::after,
  .button-spinner {
    transition: none;
    animation: none;
  }
}
</style>
