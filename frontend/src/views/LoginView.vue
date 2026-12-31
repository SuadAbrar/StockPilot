<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { useAuthStore } from '@/stores/auth'
import { resolveSafeRedirect } from '@/utils/redirect'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})
const submitting = ref(false)

async function handleSubmit(): Promise<void> {
  submitting.value = true
  const user = await auth.login({ email: form.email.trim(), password: form.password })
  submitting.value = false

  if (user) {
    await router.replace(resolveSafeRedirect(route.query.redirect))
  }
}
</script>

<template>
  <div class="login-page">
    <section class="login-brand" aria-label="StockPilot introduction">
      <div class="brand-lockup">
        <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <span class="brand-copy"><strong>StockPilot</strong><small>Pharmacy inventory</small></span>
      </div>

      <div class="brand-message">
        <p class="brand-eyebrow">GREENCROSS PHARMACY WORKSPACE</p>
        <h1>Inventory clarity, from delivery to dispensing.</h1>
        <p class="brand-description">
          Track batches, expiry, stock movements, and reports in one focused workspace built for
          pharmacy teams.
        </p>
      </div>

      <ul class="brand-points">
        <li>
          <span class="point-icon"><AppIcon name="check" :size="14" /></span>
          <span>Role-based access to every workspace area</span>
        </li>
        <li>
          <span class="point-icon"><AppIcon name="check" :size="14" /></span>
          <span>Batch and expiry visibility across the catalog</span>
        </li>
        <li>
          <span class="point-icon"><AppIcon name="check" :size="14" /></span>
          <span>Live inventory reporting from the StockPilot API</span>
        </li>
      </ul>

      <p class="brand-footer">StockPilot · GreenCross Pharmacy</p>
    </section>

    <main class="login-panel">
      <div class="login-card">
        <div class="mobile-brand">
          <span class="brand-mark brand-mark--dark" aria-hidden="true"><span></span><span></span><span></span></span>
          <span><strong>StockPilot</strong><small>GreenCross Pharmacy</small></span>
        </div>

        <p class="login-eyebrow">SECURE ACCESS</p>
        <h2>Sign in to StockPilot</h2>
        <p class="login-subtitle">Use your GreenCross staff account to continue to the workspace.</p>

        <StateBanner v-if="auth.error" class="login-banner" title="Sign-in failed" :message="auth.error" />

        <form class="login-form" novalidate @submit.prevent="handleSubmit">
          <label class="login-field">
            <span>Email address</span>
            <input
              v-model="form.email"
              class="ui-input"
              :class="{ 'ui-input--invalid': Boolean(auth.fieldErrors.email) }"
              type="email"
              name="email"
              autocomplete="username"
              placeholder="name@greencross.pharmacy"
              required
              :disabled="submitting"
              :aria-invalid="Boolean(auth.fieldErrors.email)"
            />
            <small v-if="auth.fieldErrors.email?.[0]" class="login-field-error">{{ auth.fieldErrors.email[0] }}</small>
          </label>

          <label class="login-field">
            <span>Password</span>
            <input
              v-model="form.password"
              class="ui-input"
              :class="{ 'ui-input--invalid': Boolean(auth.fieldErrors.password) }"
              type="password"
              name="password"
              autocomplete="current-password"
              placeholder="Enter your password"
              required
              :disabled="submitting"
              :aria-invalid="Boolean(auth.fieldErrors.password)"
            />
            <small v-if="auth.fieldErrors.password?.[0]" class="login-field-error">{{ auth.fieldErrors.password[0] }}</small>
          </label>

          <button class="btn btn--primary login-submit" type="submit" :disabled="submitting">
            <span v-if="submitting" class="login-spinner" aria-hidden="true"></span>
            <span>{{ submitting ? 'Signing in…' : 'Sign in' }}</span>
          </button>
        </form>

        <p class="login-help">Access is managed by your pharmacy administrator.</p>
      </div>
    </main>
  </div>
</template>

<style scoped>
.login-page {
  display: grid;
  min-height: 100vh;
  grid-template-columns: minmax(0, 1.05fr) minmax(420px, 0.95fr);
  background: var(--color-page);
}

.login-brand {
  position: relative;
  display: flex;
  overflow: hidden;
  flex-direction: column;
  justify-content: space-between;
  padding: clamp(28px, 5vw, 64px);
  color: #e8f5ee;
  background:
    radial-gradient(circle at 85% 12%, rgba(165, 223, 190, 0.2), transparent 34%),
    radial-gradient(circle at 8% 88%, rgba(19, 121, 82, 0.55), transparent 32%),
    #123b35;
}

.login-brand::after {
  position: absolute;
  right: -120px;
  bottom: -140px;
  width: 420px;
  height: 420px;
  border: 1px solid rgba(165, 223, 190, 0.16);
  border-radius: 50%;
  box-shadow: 0 0 0 48px rgba(165, 223, 190, 0.05), 0 0 0 108px rgba(165, 223, 190, 0.035);
  content: '';
  pointer-events: none;
}

.brand-lockup,
.mobile-brand {
  display: flex;
  align-items: center;
  gap: 11px;
}

.brand-mark {
  display: flex;
  width: 40px;
  height: 40px;
  flex: 0 0 40px;
  align-items: center;
  justify-content: center;
  gap: 3px;
  border: 1px solid rgba(255, 255, 255, 0.24);
  border-radius: var(--radius-lg);
  background: rgba(255, 255, 255, 0.08);
}

.brand-mark span {
  display: block;
  width: 5px;
  border-radius: 4px;
  background: var(--color-sidebar-accent);
}

.brand-mark span:nth-child(1) {
  height: 14px;
  opacity: 0.72;
}

.brand-mark span:nth-child(2) {
  height: 23px;
}

.brand-mark span:nth-child(3) {
  height: 17px;
  opacity: 0.85;
}

.brand-copy,
.mobile-brand > span:last-child {
  display: grid;
  gap: 2px;
}

.brand-copy strong,
.mobile-brand strong {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.15;
}

.brand-copy small,
.mobile-brand small {
  color: #a9cbc0;
  font-size: 12px;
  font-weight: 600;
}

.brand-message {
  max-width: 560px;
  margin: auto 0;
  padding: 48px 0;
}

.brand-eyebrow,
.login-eyebrow {
  margin: 0 0 12px;
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.1em;
}

.brand-eyebrow {
  color: #a5dfbe;
}

.brand-message h1 {
  margin: 0 0 16px;
  font-size: clamp(2.15rem, 4vw, 3.5rem);
  font-weight: 700;
  letter-spacing: -0.035em;
  line-height: 1.05;
}

.brand-description {
  max-width: 480px;
  margin: 0;
  color: #c6ded5;
  font-size: 1rem;
  line-height: 1.65;
}

.brand-points {
  display: grid;
  gap: 12px;
  padding: 0;
  margin: 0 0 auto;
  list-style: none;
  color: #d8ebe3;
  font-size: var(--text-ui);
}

.brand-points li {
  display: flex;
  align-items: center;
  gap: 10px;
}

.point-icon {
  display: grid;
  width: 24px;
  height: 24px;
  flex: 0 0 24px;
  place-items: center;
  border: 1px solid rgba(165, 223, 190, 0.3);
  border-radius: 50%;
  color: var(--color-sidebar-accent);
  background: rgba(165, 223, 190, 0.1);
}

.brand-footer {
  margin: 36px 0 0;
  color: #8fbcb0;
  font-size: var(--text-caption);
}

.login-panel {
  display: grid;
  padding: clamp(24px, 5vw, 64px);
  place-items: center;
}

.login-card {
  width: min(100%, 400px);
}

.mobile-brand {
  display: none;
  margin-bottom: 36px;
}

.brand-mark--dark {
  border-color: var(--color-line);
  background: var(--color-pale);
}

.brand-mark--dark span {
  background: var(--color-emerald);
}

.login-eyebrow {
  color: var(--color-emerald);
}

.login-card h2 {
  margin: 0 0 8px;
  color: var(--color-ink);
  font-size: clamp(1.65rem, 2.6vw, 2rem);
  font-weight: 700;
  letter-spacing: -0.03em;
  line-height: 1.15;
}

.login-subtitle {
  margin: 0 0 24px;
  color: var(--color-muted);
  line-height: 1.55;
}

.login-banner {
  margin-bottom: 18px;
}

.login-form {
  display: grid;
  gap: 16px;
}

.login-field {
  display: grid;
  gap: 6px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.login-field .ui-input {
  min-height: 42px;
  font-size: var(--text-body);
}

.ui-input--invalid {
  border-color: var(--status-danger-text);
}

.login-field-error {
  color: var(--status-danger-text);
  font-size: var(--text-caption);
  font-weight: 500;
}

.login-submit {
  min-height: 42px;
  margin-top: 4px;
  font-size: var(--text-body);
}

.login-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #fff;
  border-radius: 50%;
  animation: login-spin 0.7s linear infinite;
}

.login-help {
  margin: 20px 0 0;
  color: var(--color-muted);
  font-size: var(--text-caption);
  line-height: 1.5;
  text-align: center;
}

@keyframes login-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 900px) {
  .login-page {
    display: block;
  }

  .login-brand {
    display: none;
  }

  .login-panel {
    min-height: 100vh;
  }

  .mobile-brand {
    display: flex;
  }
}

@media (max-width: 480px) {
  .login-panel {
    padding: 22px;
    place-items: start center;
  }

  .login-card {
    padding-top: 8vh;
  }
}
</style>
