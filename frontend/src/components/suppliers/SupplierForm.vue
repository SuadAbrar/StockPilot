<script setup lang="ts">
import { reactive, watch } from 'vue'
import { RouterLink } from 'vue-router'
import StateBanner from '@/components/ui/StateBanner.vue'
import type { Supplier, SupplierPayload } from '@/types/suppliers'

const props = defineProps<{
  initialSupplier?: Supplier
  saving: boolean
  submitError: string | null
  fieldErrors: Record<string, string[]>
  canManageStatus: boolean
}>()

const emit = defineEmits<{ submit: [payload: SupplierPayload] }>()

const form = reactive({
  name: '',
  contact_person: '',
  phone: '',
  email: '',
  address: '',
  is_active: true,
})

watch(
  () => props.initialSupplier,
  (supplier) => {
    form.name = supplier?.name ?? ''
    form.contact_person = supplier?.contact_person ?? ''
    form.phone = supplier?.phone ?? ''
    form.email = supplier?.email ?? ''
    form.address = supplier?.address ?? ''
    form.is_active = supplier?.is_active ?? true
  },
  { immediate: true },
)

function submit(): void {
  const payload: SupplierPayload = {
    name: form.name.trim(),
    contact_person: form.contact_person.trim() || null,
    phone: form.phone.trim() || null,
    email: form.email.trim() || null,
    address: form.address.trim() || null,
  }

  if (props.canManageStatus) {
    payload.is_active = form.is_active
  }

  emit('submit', payload)
}
</script>

<template>
  <form class="supplier-form" @submit.prevent="submit">
    <StateBanner v-if="submitError" tone="error" :message="submitError" />

    <section class="surface-card">
      <div class="form-section-heading">
        <span class="step-badge">01</span>
        <div>
          <h2>Supplier information</h2>
          <p>Keep supplier contact details available when receiving stock.</p>
        </div>
        <span class="required-note">* Required</span>
      </div>

      <div class="form-grid">
        <label class="form-field form-field--wide">
          <span>Supplier name <b>*</b></span>
          <input
            v-model="form.name"
            class="ui-input"
            required
            maxlength="150"
            autocomplete="organization"
            placeholder="e.g. GreenCross Medical Distributors"
            :aria-invalid="Boolean(fieldErrors.name?.[0])"
          />
          <small v-if="fieldErrors.name?.[0]" class="field-error">{{ fieldErrors.name[0] }}</small>
        </label>

        <label class="form-field">
          <span>Contact person</span>
          <input
            v-model="form.contact_person"
            class="ui-input"
            maxlength="100"
            autocomplete="name"
            placeholder="Full name"
            :aria-invalid="Boolean(fieldErrors.contact_person?.[0])"
          />
          <small v-if="fieldErrors.contact_person?.[0]" class="field-error">
            {{ fieldErrors.contact_person[0] }}
          </small>
        </label>

        <label class="form-field">
          <span>Phone</span>
          <input
            v-model="form.phone"
            class="ui-input tabular-nums"
            maxlength="30"
            type="tel"
            autocomplete="tel"
            placeholder="+251 …"
            :aria-invalid="Boolean(fieldErrors.phone?.[0])"
          />
          <small v-if="fieldErrors.phone?.[0]" class="field-error">{{ fieldErrors.phone[0] }}</small>
        </label>

        <label class="form-field form-field--wide">
          <span>Email</span>
          <input
            v-model="form.email"
            class="ui-input"
            maxlength="150"
            type="email"
            autocomplete="email"
            placeholder="contact@example.com"
            :aria-invalid="Boolean(fieldErrors.email?.[0])"
          />
          <small v-if="fieldErrors.email?.[0]" class="field-error">{{ fieldErrors.email[0] }}</small>
        </label>

        <label class="form-field form-field--wide">
          <span>Address</span>
          <textarea
            v-model="form.address"
            class="ui-textarea"
            maxlength="2000"
            rows="3"
            autocomplete="street-address"
            placeholder="Street, city, or other delivery details"
            :aria-invalid="Boolean(fieldErrors.address?.[0])"
          ></textarea>
          <small v-if="fieldErrors.address?.[0]" class="field-error">
            {{ fieldErrors.address[0] }}
          </small>
        </label>

        <label v-if="canManageStatus" class="active-toggle">
          <input v-model="form.is_active" type="checkbox" />
          <span class="toggle-indicator" aria-hidden="true"></span>
          <span>
            <strong>Active supplier</strong>
            <small>Available for selection when receiving stock deliveries</small>
          </span>
        </label>
      </div>
    </section>

    <div class="form-actions">
      <RouterLink to="/suppliers" class="btn btn--secondary">Cancel</RouterLink>
      <button type="submit" class="btn btn--primary" :disabled="saving">
        <span v-if="saving" class="button-spinner" aria-hidden="true"></span>
        <span>{{ saving ? 'Saving…' : initialSupplier ? 'Save changes' : 'Create supplier' }}</span>
      </button>
    </div>
  </form>
</template>

<style scoped>
.supplier-form {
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

.required-note {
  margin-left: auto;
  color: var(--color-muted);
  font-size: var(--text-caption);
  white-space: nowrap;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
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

  .form-field--wide,
  .active-toggle {
    grid-column: auto;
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
