<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { profileService } from '@/services/profileService'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const canUpdateProfile = computed(() => auth.can('profile.update'))
const canChangePassword = computed(() => auth.can('profile.change-password'))

const initials = computed(() => {
  const user = auth.user

  if (!user) return '?'

  const letters = user.name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')

  return (letters || user.email[0] || '?').toUpperCase()
})

const loading = ref(false)
const loadError = ref<string | null>(null)

const profileForm = reactive({
  name: auth.user?.name ?? '',
  email: auth.user?.email ?? '',
})
const profileSaving = ref(false)
const profileError = ref<string | null>(null)
const profileSuccess = ref<string | null>(null)
const profileFieldErrors = ref<Record<string, string[]>>({})

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})
const passwordSaving = ref(false)
const passwordError = ref<string | null>(null)
const passwordSuccess = ref<string | null>(null)
const passwordFieldErrors = ref<Record<string, string[]>>({})

function syncProfileForm(): void {
  profileForm.name = auth.user?.name ?? ''
  profileForm.email = auth.user?.email ?? ''
}

async function refreshProfile(): Promise<void> {
  if (loading.value) return

  loading.value = true
  loadError.value = null

  try {
    const profile = await profileService.getProfile()
    auth.setUser(profile)
    syncProfileForm()
  } catch (error: unknown) {
    loadError.value = getApiErrorDetails(error).message
  } finally {
    loading.value = false
  }
}

async function saveProfile(): Promise<void> {
  if (!canUpdateProfile.value || profileSaving.value) return

  profileError.value = null
  profileSuccess.value = null
  profileFieldErrors.value = {}

  const name = profileForm.name.trim()
  const email = profileForm.email.trim()
  const errors: Record<string, string[]> = {}

  if (!name) errors.name = ['Enter your full name.']
  if (!email) errors.email = ['Enter your email address.']

  profileFieldErrors.value = errors

  if (Object.keys(errors).length > 0) return

  profileSaving.value = true

  try {
    const updated = await profileService.updateProfile({ name, email })
    auth.setUser(updated)
    syncProfileForm()
    profileSuccess.value = 'Your profile details have been updated.'
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    profileFieldErrors.value = details.fields
    if (Object.keys(details.fields).length === 0) profileError.value = details.message
  } finally {
    profileSaving.value = false
  }
}

async function changePassword(): Promise<void> {
  if (!canChangePassword.value || passwordSaving.value) return

  passwordError.value = null
  passwordSuccess.value = null
  passwordFieldErrors.value = {}

  const current = passwordForm.current_password
  const next = passwordForm.password
  const confirmation = passwordForm.password_confirmation
  const errors: Record<string, string[]> = {}

  if (!current) errors.current_password = ['Enter your current password.']
  if (!next) errors.password = ['Enter a new password.']
  else if (next.length < 8) errors.password = ['Use at least 8 characters.']
  else if (next === current) errors.password = ['Choose a password different from your current one.']
  if (!confirmation) errors.password_confirmation = ['Confirm your new password.']
  else if (next !== confirmation) errors.password_confirmation = ['Passwords do not match.']

  passwordFieldErrors.value = errors

  if (Object.keys(errors).length > 0) return

  passwordSaving.value = true

  try {
    await profileService.changePassword({
      current_password: current,
      password: next,
      password_confirmation: confirmation,
    })
    passwordForm.current_password = ''
    passwordForm.password = ''
    passwordForm.password_confirmation = ''
    passwordSuccess.value = 'Your password has been changed. Use it the next time you sign in.'
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    passwordFieldErrors.value = details.fields
    if (Object.keys(details.fields).length === 0) passwordError.value = details.message
  } finally {
    passwordSaving.value = false
  }
}

onMounted(() => {
  void refreshProfile()
})
</script>

<template>
  <section class="page-stack profile-page">
    <PageHeader
      kicker="MY ACCOUNT"
      title="Profile & security"
      subtitle="Review your account access, keep your personal details current, and change your password."
    >
      <template #actions>
        <button
          type="button"
          class="btn btn--secondary"
          :disabled="loading"
          @click="refreshProfile"
        >
          <AppIcon name="refresh" :size="16" :class="{ 'refresh-spin': loading }" />
          <span>{{ loading ? 'Refreshing…' : 'Refresh' }}</span>
        </button>
      </template>
    </PageHeader>

    <StateBanner
      v-if="loadError"
      tone="error"
      title="Profile could not be loaded"
      :message="loadError"
      action-label="Try again"
      @action="refreshProfile"
    />

    <div class="profile-layout">
      <aside class="surface-card profile-identity" aria-label="Account summary">
        <div class="profile-identity__top">
          <span class="profile-avatar" aria-hidden="true">{{ initials }}</span>
          <div class="profile-identity__copy">
            <h2>{{ auth.user?.name ?? 'Your account' }}</h2>
            <p>{{ auth.user?.email }}</p>
          </div>
        </div>

        <div class="profile-badges">
          <StatusBadge
            v-for="role in auth.roles"
            :key="role"
            :label="role"
            tone="info"
          />
          <StatusBadge v-if="!auth.roles.length" label="No role assigned" tone="neutral" />
          <StatusBadge
            :label="auth.user?.is_active ? 'Active account' : 'Inactive account'"
            :tone="auth.user?.is_active ? 'success' : 'neutral'"
          />
        </div>

        <dl class="profile-facts">
          <div>
            <dt>Workspace role</dt>
            <dd>{{ auth.roles.length ? auth.roles.join(' · ') : 'Unassigned' }}</dd>
          </div>
          <div>
            <dt>Account status</dt>
            <dd>{{ auth.user?.is_active ? 'Active' : 'Inactive' }}</dd>
          </div>
          <div>
            <dt>Granted permissions</dt>
            <dd class="tabular-nums">{{ auth.permissions.size }}</dd>
          </div>
        </dl>

        <p class="profile-note">
          Roles and account status are managed by an administrator. Contact them if your access
          needs to change.
        </p>
      </aside>

      <div class="profile-forms">
        <section class="surface-card profile-card" aria-labelledby="profile-details-heading">
          <div class="profile-card__heading">
            <div>
              <p class="profile-kicker">PERSONAL DETAILS</p>
              <h2 id="profile-details-heading">Name and email</h2>
              <p>Used across StockPilot for sign-in and activity attribution.</p>
            </div>
          </div>

          <StateBanner v-if="profileSuccess" tone="success" :message="profileSuccess" />
          <StateBanner v-if="profileError" tone="error" :message="profileError" />

          <form class="profile-form" novalidate @submit.prevent="saveProfile">
            <label class="profile-field">
              <span>Full name <b aria-hidden="true">*</b></span>
              <input
                v-model="profileForm.name"
                class="ui-input"
                maxlength="150"
                autocomplete="name"
                :disabled="profileSaving || !canUpdateProfile"
                :aria-invalid="Boolean(profileFieldErrors.name?.[0])"
                @input="delete profileFieldErrors.name"
              />
              <small v-if="profileFieldErrors.name?.[0]" class="field-error">
                {{ profileFieldErrors.name[0] }}
              </small>
            </label>

            <label class="profile-field">
              <span>Email address <b aria-hidden="true">*</b></span>
              <input
                v-model="profileForm.email"
                class="ui-input"
                type="email"
                maxlength="255"
                autocomplete="email"
                :disabled="profileSaving || !canUpdateProfile"
                :aria-invalid="Boolean(profileFieldErrors.email?.[0])"
                @input="delete profileFieldErrors.email"
              />
              <small v-if="profileFieldErrors.email?.[0]" class="field-error">
                {{ profileFieldErrors.email[0] }}
              </small>
            </label>

            <p v-if="!canUpdateProfile" class="profile-permission-note">
              Your role does not allow profile edits. Ask an administrator for access.
            </p>

            <div class="profile-form__actions">
              <button
                type="submit"
                class="btn btn--primary"
                :disabled="profileSaving || !canUpdateProfile"
              >
                {{ profileSaving ? 'Saving…' : 'Save details' }}
              </button>
            </div>
          </form>
        </section>

        <section id="password" class="surface-card profile-card" aria-labelledby="profile-password-heading">
          <div class="profile-card__heading">
            <div>
              <p class="profile-kicker">SECURITY</p>
              <h2 id="profile-password-heading">Change password</h2>
              <p>Confirm your current password, then set a new one with at least 8 characters.</p>
            </div>
          </div>

          <StateBanner v-if="passwordSuccess" tone="success" :message="passwordSuccess" />
          <StateBanner v-if="passwordError" tone="error" :message="passwordError" />

          <form class="profile-form" novalidate @submit.prevent="changePassword">
            <label class="profile-field">
              <span>Current password <b aria-hidden="true">*</b></span>
              <input
                v-model="passwordForm.current_password"
                class="ui-input"
                type="password"
                autocomplete="current-password"
                :disabled="passwordSaving || !canChangePassword"
                :aria-invalid="Boolean(passwordFieldErrors.current_password?.[0])"
                @input="delete passwordFieldErrors.current_password"
              />
              <small v-if="passwordFieldErrors.current_password?.[0]" class="field-error">
                {{ passwordFieldErrors.current_password[0] }}
              </small>
            </label>

            <div class="profile-password-grid">
              <label class="profile-field">
                <span>New password <b aria-hidden="true">*</b></span>
                <input
                  v-model="passwordForm.password"
                  class="ui-input"
                  type="password"
                  autocomplete="new-password"
                  :disabled="passwordSaving || !canChangePassword"
                  :aria-invalid="Boolean(passwordFieldErrors.password?.[0])"
                  aria-describedby="profile-password-hint"
                  @input="delete passwordFieldErrors.password"
                />
                <small v-if="passwordFieldErrors.password?.[0]" class="field-error">
                  {{ passwordFieldErrors.password[0] }}
                </small>
                <small v-else id="profile-password-hint" class="field-hint">
                  At least 8 characters and different from your current password.
                </small>
              </label>

              <label class="profile-field">
                <span>Confirm new password <b aria-hidden="true">*</b></span>
                <input
                  v-model="passwordForm.password_confirmation"
                  class="ui-input"
                  type="password"
                  autocomplete="new-password"
                  :disabled="passwordSaving || !canChangePassword"
                  :aria-invalid="Boolean(passwordFieldErrors.password_confirmation?.[0])"
                  @input="delete passwordFieldErrors.password_confirmation"
                />
                <small v-if="passwordFieldErrors.password_confirmation?.[0]" class="field-error">
                  {{ passwordFieldErrors.password_confirmation[0] }}
                </small>
              </label>
            </div>

            <p v-if="!canChangePassword" class="profile-permission-note">
              Your role does not allow password changes. Ask an administrator for help.
            </p>

            <div class="profile-form__actions">
              <button
                type="submit"
                class="btn btn--primary"
                :disabled="passwordSaving || !canChangePassword"
              >
                {{ passwordSaving ? 'Updating…' : 'Update password' }}
              </button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </section>
</template>

<style scoped>
.profile-page {
  max-width: 1120px;
}

.profile-layout {
  display: grid;
  grid-template-columns: minmax(250px, 0.72fr) minmax(0, 1.28fr);
  align-items: start;
  gap: 12px;
}

.profile-identity {
  display: grid;
  gap: 14px;
  padding: var(--space-panel);
}

.profile-identity__top {
  display: flex;
  align-items: center;
  gap: 12px;
}

.profile-avatar {
  display: grid;
  width: 52px;
  height: 52px;
  flex: 0 0 52px;
  place-items: center;
  border-radius: 50%;
  color: var(--color-on-action);
  background: var(--color-brand);
  font-size: 1rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.profile-identity__copy {
  min-width: 0;
}

.profile-identity__copy h2 {
  margin: 0;
  overflow: hidden;
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 700;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.profile-identity__copy p {
  margin: 2px 0 0;
  overflow: hidden;
  color: var(--color-muted);
  font-size: var(--text-ui);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.profile-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.profile-facts {
  display: grid;
  gap: 0;
  margin: 0;
  padding: 0;
  border-top: 1px solid var(--color-line-subtle);
}

.profile-facts > div {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-height: 38px;
  border-bottom: 1px solid var(--color-line-subtle);
}

.profile-facts dt {
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.profile-facts dd {
  margin: 0;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
  text-align: right;
}

.profile-note {
  margin: 0;
  padding: 10px 12px;
  border-radius: var(--radius-md);
  color: var(--color-ink-secondary);
  background: var(--color-surface-subtle);
  font-size: var(--text-caption);
  line-height: 1.5;
}

.profile-forms {
  display: grid;
  gap: 12px;
}

.profile-card {
  display: grid;
  gap: 12px;
  padding: var(--space-panel);
}

.profile-card__heading h2 {
  margin: 0;
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 600;
}

.profile-card__heading p {
  margin: 3px 0 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
  line-height: 1.45;
}

.profile-card__heading .profile-kicker {
  margin: 0 0 3px;
  color: var(--color-brand);
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.06em;
}

.profile-form {
  display: grid;
  gap: 12px;
}

.profile-field {
  display: grid;
  gap: 5px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.profile-field b {
  color: var(--status-danger-text);
}

.profile-password-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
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
  line-height: 1.45;
}

.profile-permission-note {
  margin: 0;
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.profile-form__actions {
  display: flex;
  justify-content: flex-end;
}

.refresh-spin {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 900px) {
  .profile-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .profile-password-grid {
    grid-template-columns: 1fr;
  }

  .profile-form__actions {
    justify-content: stretch;
  }

  .profile-form__actions .btn {
    width: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .refresh-spin {
    animation: none;
  }
}
</style>
