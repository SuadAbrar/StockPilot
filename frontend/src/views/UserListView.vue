<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import WorkspaceDialog from '@/components/ui/WorkspaceDialog.vue'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { getApiErrorDetails } from '@/services/apiClient'
import { useAuthStore } from '@/stores/auth'
import { useUserStore } from '@/stores/users'
import type { ManagedUser, ManageableUserRole, UserPayload } from '@/types/users'

interface RoleOption {
  value: ManageableUserRole
  label: string
  summary: string
}

const auth = useAuthStore()
const userStore = useUserStore()

const canCreate = computed(() => auth.can('users.create') && auth.can('users.assign-roles'))
const canUpdateProfile = computed(() => auth.can('users.update'))
const canUpdateStatus = computed(() => auth.can('users.update-status'))
const canAssignRoles = computed(() => auth.can('users.assign-roles'))
const canEditDetails = computed(() => canUpdateProfile.value || canAssignRoles.value)

const roleOptions: RoleOption[] = [
  {
    value: 'Pharmacist',
    label: 'Pharmacist',
    summary:
      'Manages products, reviews stock records, performs adjustments, and handles expired stock.',
  },
  {
    value: 'Storekeeper',
    label: 'Storekeeper',
    summary:
      'Receives and issues stock, records daily inventory movements, and monitors alerts.',
  },
]

const dialogOpen = ref(false)
const editingUser = ref<ManagedUser | null>(null)
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const successMessage = ref<string | null>(null)
const nameInput = ref<HTMLInputElement | null>(null)
const form = reactive({
  name: '',
  email: '',
  role: 'Pharmacist' as ManageableUserRole,
  is_active: true,
  password: '',
  password_confirmation: '',
})
const dialogTitle = computed(() => (editingUser.value ? 'Edit staff account' : 'Add staff account'))

const statusTarget = ref<ManagedUser | null>(null)
const statusBusy = ref(false)
const statusError = ref<string | null>(null)

const statusConfirmTitle = computed(() =>
  statusTarget.value?.is_active ? 'Deactivate staff account' : 'Reactivate staff account',
)
const statusConfirmMessage = computed(() => {
  const user = statusTarget.value

  if (!user) return ''

  return user.is_active
    ? `Deactivate ${user.name}? They will be signed out and will not be able to sign in until the account is reactivated.`
    : `Reactivate ${user.name}? They will be able to sign in again with their existing role.`
})
const statusConfirmLabel = computed(() =>
  statusTarget.value?.is_active ? 'Deactivate account' : 'Activate account',
)

function isAdministrator(user: ManagedUser): boolean {
  return user.roles.includes('Administrator')
}

function roleLabel(user: ManagedUser): string {
  return user.roles.length ? user.roles.join(', ') : 'No role assigned'
}

function canEdit(user: ManagedUser): boolean {
  return !isAdministrator(user) && canEditDetails.value
}

function canToggleStatus(user: ManagedUser): boolean {
  return !isAdministrator(user) && canUpdateStatus.value
}

function clearFilters(): void {
  userStore.query.search = ''
  userStore.query.role = undefined
  userStore.query.is_active = undefined
  userStore.query.page = 1
}

function applyFilters(): void {
  userStore.query.page = 1
}

function changePage(page: number): void {
  userStore.query.page = page
}

function changePageSize(size: number): void {
  userStore.query.per_page = size
  userStore.query.page = 1
}

async function focusForm(): Promise<void> {
  await nextTick()
  nameInput.value?.focus()
}

function openDialog(user: ManagedUser | null = null): void {
  editingUser.value = user
  form.name = user?.name ?? ''
  form.email = user?.email ?? ''
  form.role = user?.roles.find((role): role is ManageableUserRole => role !== 'Administrator') ?? 'Pharmacist'
  form.is_active = user?.is_active ?? true
  form.password = ''
  form.password_confirmation = ''
  fieldErrors.value = {}
  submitError.value = null
  successMessage.value = null
  dialogOpen.value = true
}

function closeDialog(): void {
  if (!saving.value) dialogOpen.value = false
}

async function saveUser(): Promise<void> {
  if (saving.value) return

  const isEditing = editingUser.value !== null
  const errors: Record<string, string[]> = {}
  const payload: UserPayload = {}

  if (!isEditing || canUpdateProfile.value) {
    const name = form.name.trim()
    const email = form.email.trim()

    if (!name) errors.name = ['Enter the staff member’s full name.']
    if (!email) errors.email = ['Enter a work email address.']

    payload.name = name
    payload.email = email

    const wantsPasswordChange = form.password !== '' || form.password_confirmation !== ''

    if (!isEditing || wantsPasswordChange) {
      if (!form.password) {
        errors.password = ['Set an initial password.']
      } else if (form.password.length < 8) {
        errors.password = ['Use at least 8 characters.']
      }

      if (form.password !== form.password_confirmation) {
        errors.password_confirmation = ['Passwords do not match.']
      }

      if (!errors.password && !errors.password_confirmation) {
        payload.password = form.password
        payload.password_confirmation = form.password_confirmation
      }
    }
  }

  if (canAssignRoles.value) {
    payload.roles = [form.role]
  }

  if (canUpdateStatus.value) {
    payload.is_active = form.is_active
  }

  fieldErrors.value = errors

  if (Object.keys(errors).length > 0) {
    await focusForm()
    return
  }

  submitError.value = null
  saving.value = true

  try {
    const saved = isEditing && editingUser.value
      ? await userStore.saveUser(editingUser.value.id, payload)
      : await userStore.createUser(payload)

    dialogOpen.value = false
    successMessage.value = isEditing
      ? `Staff account for ${saved.name} updated.`
      : `Staff account for ${saved.name} created. Share the initial password through a secure channel.`
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)

    fieldErrors.value = details.fields
    if (Object.keys(details.fields).length === 0) submitError.value = details.message
  } finally {
    saving.value = false
  }
}

function requestStatusChange(user: ManagedUser): void {
  statusError.value = null
  statusTarget.value = user
}

function closeStatusDialog(): void {
  if (statusBusy.value) return

  statusTarget.value = null
  statusError.value = null
}

async function confirmStatusChange(): Promise<void> {
  const user = statusTarget.value

  if (!user || statusBusy.value) return

  statusBusy.value = true
  statusError.value = null

  try {
    const updated = await userStore.saveUser(user.id, { is_active: !user.is_active })

    statusTarget.value = null
    successMessage.value = `${updated.name} has been ${updated.is_active ? 'reactivated' : 'deactivated'}.`
  } catch (error: unknown) {
    statusError.value = getApiErrorDetails(error).message
  } finally {
    statusBusy.value = false
  }
}

onMounted(() => void userStore.fetchUsers())
useQueryFilters(userStore.query, () => void userStore.fetchUsers(), ['role', 'is_active'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="ADMINISTRATION"
      title="Staff accounts"
      subtitle="Create and manage the Pharmacist and Storekeeper accounts that access StockPilot."
    >
      <template #actions>
        <button v-if="canCreate" type="button" class="btn btn--primary" @click="openDialog()">
          <AppIcon name="plus" :size="16" />
          <span>Add staff account</span>
        </button>
      </template>
    </PageHeader>

    <StateBanner v-if="successMessage" tone="success" :message="successMessage" />

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field filter-field--search">
          <span class="filter-field__label">Search staff</span>
          <div class="input-wrap">
            <span class="input-wrap__icon"><AppIcon name="search" :size="16" /></span>
            <input
              v-model.trim="userStore.query.search"
              type="search"
              class="ui-input ui-input--with-icon"
              placeholder="Search by name or email"
            />
          </div>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Role</span>
          <select v-model="userStore.query.role" class="ui-select">
            <option :value="undefined">All roles</option>
            <option value="Pharmacist">Pharmacist</option>
            <option value="Storekeeper">Storekeeper</option>
            <option value="Administrator">Administrator</option>
          </select>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Account status</span>
          <select v-model="userStore.query.is_active" class="ui-select">
            <option :value="undefined">All accounts</option>
            <option :value="true">Active</option>
            <option :value="false">Inactive</option>
          </select>
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="userStore.loading">
            Apply filters
          </button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>
    </div>

    <StateBanner
      v-if="userStore.error"
      tone="error"
      title="Staff accounts could not be loaded"
      :message="userStore.error"
      action-label="Try again"
      @action="userStore.fetchUsers()"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Staff directory</h2>
          <p class="table-header__meta tabular-nums">
            {{
              userStore.loading && !userStore.pagination
                ? 'Loading staff accounts…'
                : userStore.pagination
                  ? `${userStore.pagination.total.toLocaleString()} staff ${userStore.pagination.total === 1 ? 'account' : 'accounts'}`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Access control</span>
      </div>

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <th>Staff member</th>
              <th>Email</th>
              <th>Role</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody v-if="userStore.loading && userStore.users.length === 0">
            <tr v-for="item in 5" :key="item">
              <td v-for="column in 5" :key="column">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!userStore.error && userStore.users.length === 0">
            <tr>
              <td colspan="5">
                <EmptyState
                  icon="users"
                  title="No staff accounts match these filters"
                  description="Try another search or clear the filters to see every staff account."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="user in userStore.users" :key="user.id">
              <td>
                <div class="cell-stack">
                  <strong class="cell-primary">{{ user.name }}</strong>
                  <span v-if="user.id === auth.user?.id" class="cell-secondary">Signed in as you</span>
                </div>
              </td>
              <td>{{ user.email }}</td>
              <td>
                <StatusBadge
                  :label="roleLabel(user)"
                  :tone="isAdministrator(user) ? 'neutral' : 'info'"
                />
              </td>
              <td>
                <StatusBadge
                  :label="user.is_active ? 'Active' : 'Inactive'"
                  :tone="user.is_active ? 'success' : 'neutral'"
                />
              </td>
              <td>
                <span v-if="isAdministrator(user)" class="cell-secondary">Managed separately</span>
                <div v-else class="staff-actions">
                  <button
                    v-if="canEdit(user)"
                    type="button"
                    class="staff-action"
                    @click="openDialog(user)"
                  >
                    <AppIcon name="edit" :size="14" />
                    <span>Edit</span>
                  </button>
                  <button
                    v-if="canToggleStatus(user)"
                    type="button"
                    class="staff-action"
                    :class="{ 'staff-action--danger': user.is_active }"
                    @click="requestStatusChange(user)"
                  >
                    <AppIcon :name="user.is_active ? 'close' : 'check'" :size="14" />
                    <span>{{ user.is_active ? 'Deactivate' : 'Activate' }}</span>
                  </button>
                  <span v-if="!canEdit(user) && !canToggleStatus(user)" class="cell-secondary">
                    View only
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="userStore.pagination"
        :loading="userStore.loading"
        item-label="staff accounts"
        @page="changePage"
        @size="changePageSize"
      />
    </section>

    <WorkspaceDialog
      :open="dialogOpen"
      :title="dialogTitle"
      @close="closeDialog"
      @opened="focusForm"
    >
      <form class="staff-form" novalidate @submit.prevent="saveUser">
        <StateBanner v-if="submitError" tone="error" :message="submitError" />

        <template v-if="!editingUser || canUpdateProfile">
          <label class="staff-field">
            <span>Full name <b aria-hidden="true">*</b></span>
            <input
              ref="nameInput"
              v-model="form.name"
              class="ui-input"
              maxlength="150"
              autocomplete="off"
              :disabled="saving"
              :aria-invalid="Boolean(fieldErrors.name?.[0])"
              :aria-describedby="fieldErrors.name?.[0] ? 'staff-name-error' : undefined"
              placeholder="e.g. Hana Tesfaye"
              @input="delete fieldErrors.name"
            />
            <small v-if="fieldErrors.name?.[0]" id="staff-name-error" class="field-error">
              {{ fieldErrors.name[0] }}
            </small>
          </label>

          <label class="staff-field">
            <span>Work email <b aria-hidden="true">*</b></span>
            <input
              v-model="form.email"
              class="ui-input"
              type="email"
              maxlength="255"
              autocomplete="off"
              :disabled="saving"
              :aria-invalid="Boolean(fieldErrors.email?.[0])"
              :aria-describedby="fieldErrors.email?.[0] ? 'staff-email-error' : undefined"
              placeholder="name@greencross.pharmacy"
              @input="delete fieldErrors.email"
            />
            <small v-if="fieldErrors.email?.[0]" id="staff-email-error" class="field-error">
              {{ fieldErrors.email[0] }}
            </small>
          </label>

          <div class="staff-password-grid">
            <label class="staff-field">
              <span>
                {{ editingUser ? 'New password (optional)' : 'Initial password' }}
                <b v-if="!editingUser" aria-hidden="true">*</b>
              </span>
              <input
                v-model="form.password"
                class="ui-input"
                type="password"
                autocomplete="new-password"
                :disabled="saving"
                :aria-invalid="Boolean(fieldErrors.password?.[0])"
                :aria-describedby="fieldErrors.password?.[0] ? 'staff-password-error' : 'staff-password-hint'"
                @input="delete fieldErrors.password"
              />
              <small v-if="fieldErrors.password?.[0]" id="staff-password-error" class="field-error">
                {{ fieldErrors.password[0] }}
              </small>
              <small v-else id="staff-password-hint" class="field-hint">
                {{
                  editingUser
                    ? 'Leave both password fields blank to keep the current password.'
                    : 'At least 8 characters. Share it with the staff member securely.'
                }}
              </small>
            </label>

            <label class="staff-field">
              <span>Confirm password</span>
              <input
                v-model="form.password_confirmation"
                class="ui-input"
                type="password"
                autocomplete="new-password"
                :disabled="saving"
                :aria-invalid="Boolean(fieldErrors.password_confirmation?.[0])"
                :aria-describedby="fieldErrors.password_confirmation?.[0] ? 'staff-password-confirm-error' : undefined"
                @input="delete fieldErrors.password_confirmation"
              />
              <small
                v-if="fieldErrors.password_confirmation?.[0]"
                id="staff-password-confirm-error"
                class="field-error"
              >
                {{ fieldErrors.password_confirmation[0] }}
              </small>
            </label>
          </div>
        </template>

        <fieldset v-if="canAssignRoles" class="staff-roles">
          <legend>Role <b aria-hidden="true">*</b></legend>
          <label
            v-for="option in roleOptions"
            :key="option.value"
            class="staff-role-option"
            :class="{ 'staff-role-option--selected': form.role === option.value }"
          >
            <input
              v-model="form.role"
              type="radio"
              name="staff-role"
              :value="option.value"
              :disabled="saving"
            />
            <span>
              <strong>{{ option.label }}</strong>
              <small>{{ option.summary }}</small>
            </span>
          </label>
          <small v-if="fieldErrors.roles?.[0] || fieldErrors['roles.0']?.[0]" class="field-error">
            {{ fieldErrors.roles?.[0] || fieldErrors['roles.0']?.[0] }}
          </small>
        </fieldset>

        <label v-if="canUpdateStatus" class="staff-status-toggle">
          <input v-model="form.is_active" type="checkbox" :disabled="saving" />
          <span>
            <strong>Account is active</strong>
            <small>
              {{
                form.is_active
                  ? 'The staff member can sign in as soon as the account is saved.'
                  : 'Sign-in stays blocked until the account is reactivated.'
              }}
            </small>
          </span>
        </label>

        <div class="staff-form__actions">
          <button type="button" class="btn btn--secondary" :disabled="saving" @click="closeDialog">
            Cancel
          </button>
          <button type="submit" class="btn btn--primary" :disabled="saving">
            {{ saving ? 'Saving…' : editingUser ? 'Save changes' : 'Create account' }}
          </button>
        </div>
      </form>
    </WorkspaceDialog>

    <ConfirmDialog
      :open="statusTarget !== null"
      :title="statusConfirmTitle"
      :message="statusConfirmMessage"
      :confirm-label="statusConfirmLabel"
      :busy="statusBusy"
      :danger="Boolean(statusTarget?.is_active)"
      :error="statusError"
      @confirm="confirmStatusChange"
      @cancel="closeStatusDialog"
    />
  </section>
</template>

<style scoped>
.staff-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

.staff-action {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
  border: 0;
  border-radius: var(--radius-sm);
  color: var(--color-brand);
  background: transparent;
  font-size: var(--text-ui);
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
}

.staff-action:hover {
  color: var(--color-brand-hover);
  text-decoration: underline;
  text-underline-offset: 3px;
}

.staff-action--danger,
.staff-action--danger:hover {
  color: var(--status-danger-text);
}

.staff-action:focus-visible {
  outline: 2px solid var(--color-brand);
  outline-offset: 2px;
}

.staff-form {
  display: grid;
  gap: 14px;
}

.staff-field {
  display: grid;
  gap: 6px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.staff-field b,
.staff-roles b,
.field-error {
  color: var(--status-danger-text);
}

.field-error {
  font-size: var(--text-caption);
  font-weight: 500;
}

.field-hint {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 500;
  line-height: 1.45;
}

.staff-password-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.staff-roles {
  display: grid;
  gap: 8px;
  padding: 0;
  margin: 0;
  border: 0;
}

.staff-roles legend {
  padding: 0;
  margin-bottom: 8px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.staff-role-option {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px 12px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
  cursor: pointer;
  transition: border-color 0.15s ease, background-color 0.15s ease;
}

.staff-role-option:hover {
  border-color: var(--color-line-strong);
}

.staff-role-option--selected {
  border-color: var(--color-brand);
  background: var(--color-brand-soft);
}

.staff-role-option input {
  margin-top: 3px;
  accent-color: var(--color-brand);
}

.staff-role-option span {
  display: grid;
  gap: 2px;
}

.staff-role-option strong {
  color: var(--color-ink);
  font-size: var(--text-ui);
  font-weight: 600;
}

.staff-role-option small {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 500;
  line-height: 1.45;
}

.staff-status-toggle {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px 12px;
  border: 1px solid var(--color-line-subtle);
  border-radius: var(--radius-md);
  background: var(--color-surface-subtle);
  cursor: pointer;
}

.staff-status-toggle input {
  margin-top: 3px;
  accent-color: var(--color-brand);
}

.staff-status-toggle span {
  display: grid;
  gap: 2px;
}

.staff-status-toggle strong {
  color: var(--color-ink);
  font-size: var(--text-ui);
  font-weight: 600;
}

.staff-status-toggle small {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 500;
  line-height: 1.45;
}

.staff-form__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
}

@media (max-width: 560px) {
  .staff-password-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .staff-role-option {
    transition: none;
  }
}
</style>
