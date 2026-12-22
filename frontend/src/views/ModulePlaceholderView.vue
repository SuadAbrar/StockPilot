<script setup lang="ts">
import { useRoute } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'

const route = useRoute()
</script>

<template>
  <section class="module-page">
    <div class="page-intro">
      <div>
        <p class="eyebrow">{{ route.meta.section ?? 'STOCKPILOT WORKSPACE' }}</p>
        <h1>{{ route.meta.title }}</h1>
        <p class="intro-copy">{{ route.meta.description }}</p>
      </div>
      <span class="stage-pill"><span></span> Integration in progress</span>
    </div>

    <div class="welcome-card">
      <div class="welcome-illustration" aria-hidden="true">
        <div class="illustration-ring illustration-ring--outer"></div>
        <div class="illustration-ring illustration-ring--inner"></div>
        <div class="illustration-cross"><span></span><span></span></div>
        <div class="illustration-leaf illustration-leaf--one"></div>
        <div class="illustration-leaf illustration-leaf--two"></div>
      </div>
      <div class="welcome-content">
        <span class="welcome-label"><AppIcon name="batches" :size="16" /> PHASE 5 · VUE INTEGRATION</span>
        <h2>This workspace is ready to connect</h2>
        <p>
          The application shell and API foundation are in place. This module will be connected to the
          live StockPilot API in its approved implementation stage.
        </p>
      </div>
      <div class="welcome-corner">{{ route.meta.stage ?? 'PHASE 5' }}</div>
    </div>

    <div class="foundation-note">
      <div class="note-check"><AppIcon name="check" :size="15" /></div>
      <div>
        <strong>No sample inventory is shown</strong>
        <p>Once connected, values and status will come directly from the Laravel API.</p>
      </div>
    </div>
  </section>
</template>
