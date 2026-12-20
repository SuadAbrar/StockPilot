<script setup lang="ts">
import { reactive, watch } from 'vue'
import { RouterLink } from 'vue-router'
import type { Supplier, SupplierPayload } from '@/types/suppliers'

const props = defineProps<{
  initialSupplier?: Supplier
  saving: boolean
  submitError: string | null
  fieldErrors: Record<string, string[]>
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
  emit('submit', {
    name: form.name.trim(),
    contact_person: form.contact_person.trim() || null,
    phone: form.phone.trim() || null,
    email: form.email.trim() || null,
    address: form.address.trim() || null,
    is_active: form.is_active,
  })
}
</script>

<template>
  <form class="supplier-form" @submit.prevent="submit">
    <section class="form-card">
      <div class="form-card-heading"><div><h3>Supplier information</h3><p>Keep supplier contact details available when receiving stock.</p></div><span class="required-note">* Required</span></div>
      <div v-if="submitError" class="submit-error" role="alert">{{ submitError }}</div>
      <div class="form-grid">
        <label class="form-field form-field--wide"><span>Supplier name <b>*</b></span><input v-model="form.name" required maxlength="150" autocomplete="organization" placeholder="e.g. GreenCross Medical Distributors" /><small v-if="fieldErrors.name?.[0]" class="field-error">{{ fieldErrors.name[0] }}</small></label>
        <label class="form-field"><span>Contact person</span><input v-model="form.contact_person" maxlength="100" autocomplete="name" placeholder="Full name" /><small v-if="fieldErrors.contact_person?.[0]" class="field-error">{{ fieldErrors.contact_person[0] }}</small></label>
        <label class="form-field"><span>Phone</span><input v-model="form.phone" maxlength="30" type="tel" autocomplete="tel" placeholder="+251 …" /><small v-if="fieldErrors.phone?.[0]" class="field-error">{{ fieldErrors.phone[0] }}</small></label>
        <label class="form-field"><span>Email</span><input v-model="form.email" maxlength="150" type="email" autocomplete="email" placeholder="contact@example.com" /><small v-if="fieldErrors.email?.[0]" class="field-error">{{ fieldErrors.email[0] }}</small></label>
        <label class="form-field"><span>Directory status</span><select v-model="form.is_active"><option :value="true">Active</option><option :value="false">Inactive</option></select><small v-if="fieldErrors.is_active?.[0]" class="field-error">{{ fieldErrors.is_active[0] }}</small></label>
        <label class="form-field form-field--wide"><span>Address</span><textarea v-model="form.address" maxlength="2000" rows="3" autocomplete="street-address" placeholder="Street, city, or other delivery details"></textarea><small v-if="fieldErrors.address?.[0]" class="field-error">{{ fieldErrors.address[0] }}</small></label>
      </div>
    </section>
    <div class="form-actions"><RouterLink to="/suppliers" class="cancel-action">Cancel</RouterLink><button type="submit" class="save-action" :disabled="saving">{{ saving ? 'Saving…' : initialSupplier ? 'Save changes' : 'Create supplier' }}</button></div>
  </form>
</template>

<style scoped>
.supplier-form { display: grid; gap: 13px; }
.form-card { padding: 18px; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.form-card-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding-bottom: 14px; border-bottom: 1px solid #edf1ee; }
.form-card-heading h3 { margin: 0; color: #293f34; font-size: 12px; }
.form-card-heading p { margin: 5px 0 0; color: #88958d; font-size: 9px; }
.required-note { color: #9aa59f; font-size: 8px; white-space: nowrap; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 13px; padding-top: 15px; }
.form-field { display: grid; align-content: start; gap: 6px; color: #576a5f; font-size: 9px; }
.form-field--wide { grid-column: 1 / -1; }
.form-field > span b { color: #dc2626; }
.form-field input, .form-field select, .form-field textarea { width: 100%; min-height: 37px; padding: 9px 10px; border: 1px solid #dfe8e2; border-radius: 7px; outline: none; color: #30463a; background: white; font: inherit; font-size: 10px; }
.form-field textarea { resize: vertical; }
.form-field input:focus, .form-field select:focus, .form-field textarea:focus { border-color: #55a67f; box-shadow: 0 0 0 3px #16865b16; }
.field-error { color: #bd3934; font-size: 8px; }
.submit-error { margin-top: 12px; padding: 10px 11px; border: 1px solid #f0d5d2; border-radius: 7px; color: #a4413a; background: #fff8f7; font-size: 9px; }
.form-actions { display: flex; justify-content: flex-end; gap: 8px; }
.cancel-action, .save-action { display: inline-flex; min-height: 35px; align-items: center; justify-content: center; padding: 0 12px; border-radius: 7px; font-size: 9px; font-weight: 650; text-decoration: none; }
.cancel-action { border: 1px solid #e1e8e3; color: #66766c; background: white; }
.save-action { border: 1px solid #16865b; color: white; background: #16865b; }
.save-action:hover { background: #126d49; }
.save-action:disabled { cursor: wait; opacity: .6; }
@media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } .form-field--wide { grid-column: auto; } }
</style>
