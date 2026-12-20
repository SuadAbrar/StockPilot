<script setup lang="ts">
import AppIcon, { type AppIconName } from '@/components/layout/AppIcon.vue'

withDefaults(
  defineProps<{
    label: string
    value: number | string
    note: string
    icon: AppIconName
    tone?: 'forest' | 'emerald' | 'amber' | 'red'
  }>(),
  { tone: 'emerald' },
)
</script>

<template>
  <article class="stat-card">
    <span class="stat-icon" :class="`stat-icon--${tone}`"><AppIcon :name="icon" :size="18" /></span>
    <div class="stat-copy">
      <span class="stat-label">{{ label }}</span>
      <strong>{{ value }}</strong>
      <small>{{ note }}</small>
    </div>
  </article>
</template>

<style scoped>
.stat-card { display: flex; min-height: 112px; align-items: flex-start; gap: 13px; padding: 17px 17px 15px; border: 1px solid #e8eeea; border-radius: 13px; background: white; box-shadow: 0 4px 15px #17382a05; }
.stat-icon { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 10px; }
.stat-icon--forest { color: #123b35; background: #edf3f1; }
.stat-icon--emerald { color: #16865b; background: #e8f5ee; }
.stat-icon--amber { color: #ad7300; background: #fff5dd; }
.stat-icon--red { color: #c43131; background: #fef0ef; }
.stat-copy { display: grid; min-width: 0; gap: 4px; }
.stat-label { overflow: hidden; color: #718078; font-size: 10px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
.stat-copy strong { color: #1c342b; font-size: 23px; font-weight: 730; letter-spacing: -.7px; line-height: 1.1; }
.stat-copy small { color: #95a19b; font-size: 9px; }
</style>
