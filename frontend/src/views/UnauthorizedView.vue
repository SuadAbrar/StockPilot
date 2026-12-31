<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'

const route = useRoute()
const router = useRouter()

const requestedPath = computed(() => {
  const from = route.query.from
  return typeof from === 'string' && from.startsWith('/') && !from.startsWith('//') ? from : null
})
</script>

<template>
  <section class="page-stack unauthorized-page">
    <div class="surface-card surface-card--padded unauthorized-card">
      <span class="unauthorized-icon"><AppIcon name="alert-triangle" :size="24" /></span>
      <p class="unauthorized-eyebrow">ACCESS DENIED · 403</p>
      <h1>You do not have access to this page</h1>
      <p class="unauthorized-copy">
        Your account is signed in, but it does not include permission to open this workspace
        module. Ask your administrator if you need access.
      </p>
      <p v-if="requestedPath" class="requested-path">
        Requested page: <code>{{ requestedPath }}</code>
      </p>
      <div class="unauthorized-actions">
        <RouterLink to="/" class="btn btn--primary">Back to dashboard</RouterLink>
        <button type="button" class="btn btn--secondary" @click="router.back()">Go back</button>
      </div>
    </div>
  </section>
</template>

<style scoped>
.unauthorized-page {
  padding-top: 24px;
}

.unauthorized-card {
  display: grid;
  max-width: 620px;
  justify-items: start;
  gap: 12px;
  margin: 0 auto;
  border: 1px solid var(--color-line);
}

.unauthorized-icon {
  display: grid;
  width: 48px;
  height: 48px;
  place-items: center;
  border-radius: var(--radius-lg);
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
}

.unauthorized-eyebrow {
  margin: 4px 0 0;
  color: var(--status-danger-text);
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.08em;
}

.unauthorized-card h1 {
  margin: 0;
  color: var(--color-ink);
  font-size: var(--text-page-title);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.unauthorized-copy {
  max-width: 520px;
  margin: 0;
  color: var(--color-muted);
  line-height: 1.6;
}

.requested-path {
  max-width: 100%;
  padding: 8px 10px;
  margin: 4px 0 0;
  border-radius: var(--radius-md);
  color: var(--color-ink-secondary);
  background: var(--color-surface-subtle);
  font-size: var(--text-caption);
  overflow-wrap: anywhere;
}

.requested-path code {
  font-family: var(--font-mono);
}

.unauthorized-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 8px;
}
</style>
