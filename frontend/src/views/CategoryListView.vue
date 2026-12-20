<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import { useCategoryStore } from '@/stores/categories'

const categoryStore = useCategoryStore()

onMounted(() => {
  void categoryStore.fetchCategories()
})
</script>

<template>
  <section class="categories-page">
    <div class="page-toolbar">
      <div><p class="page-kicker">MEDICINE CATALOG</p><h2>Categories</h2><p class="page-subtitle">Browse the medicine groups used to organize the product catalog.</p></div>
      <span class="read-only-tag"><AppIcon name="categories" :size="14" /> Category directory</span>
    </div>

    <div v-if="categoryStore.error" class="request-error" role="alert">
      <div><strong>Categories could not be loaded</strong><span>{{ categoryStore.error }}</span></div>
      <button type="button" @click="categoryStore.fetchCategories()">Try again</button>
    </div>

    <div v-if="categoryStore.loading && categoryStore.categories.length === 0" class="category-grid" aria-label="Loading categories">
      <div v-for="item in 6" :key="item" class="category-skeleton"><span></span><span></span><span></span></div>
    </div>
    <div v-else-if="!categoryStore.error && categoryStore.categories.length === 0" class="empty-state">
      <span><AppIcon name="categories" /></span><strong>No categories available</strong><small>Categories will appear here when they are available in the pharmacy catalog.</small>
    </div>
    <div v-else class="category-grid">
      <article v-for="(category, index) in categoryStore.categories" :key="category.id" class="category-card">
        <div class="category-card-top">
          <span class="category-symbol" :class="`category-symbol--${(index % 6) + 1}`"><AppIcon :name="index % 2 === 0 ? 'categories' : 'products'" :size="19" /></span>
          <span class="category-index">{{ String(index + 1).padStart(2, '0') }}</span>
        </div>
        <h3>{{ category.name }}</h3>
        <p>{{ category.description || 'No description provided for this category.' }}</p>
        <div class="category-card-bottom">
          <span class="product-count"><strong>{{ category.products_count ?? 0 }}</strong> products</span>
          <RouterLink :to="{ path: '/products', query: { category_id: category.id } }" :aria-label="`View ${category.products_count ?? 0} products in ${category.name}`">View products <span>→</span></RouterLink>
        </div>
      </article>
    </div>

    <div class="category-note"><span>i</span><p>Categories are maintained by the pharmacy catalog. You can use them to filter products and reports.</p></div>
  </section>
</template>

<style scoped>
.categories-page { display: grid; max-width: 1240px; gap: 19px; margin: 0 auto; }
.page-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.read-only-tag { display: inline-flex; align-items: center; gap: 6px; padding: 8px 10px; border: 1px solid #e5ece7; border-radius: 8px; color: #63746b; background: white; font-size: 9px; }
.category-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
.category-card { display: flex; min-height: 190px; flex-direction: column; padding: 17px; border: 1px solid #e5ece7; border-radius: 13px; background: white; box-shadow: 0 5px 17px #17382a05; transition: transform .15s ease, box-shadow .15s ease; }
.category-card:hover { transform: translateY(-2px); box-shadow: 0 9px 21px #17382a0c; }
.category-card-top { display: flex; align-items: center; justify-content: space-between; }
.category-symbol { display: grid; width: 37px; height: 37px; place-items: center; border-radius: 11px; }
.category-symbol--1 { color: #16865b; background: #e8f5ee; }
.category-symbol--2 { color: #427e96; background: #eaf5f8; }
.category-symbol--3 { color: #906ab0; background: #f4eef9; }
.category-symbol--4 { color: #bd8616; background: #fff5df; }
.category-symbol--5 { color: #bd5a71; background: #fff0f2; }
.category-symbol--6 { color: #547750; background: #eff5eb; }
.category-index { color: #b4beb8; font-size: 9px; font-weight: 700; letter-spacing: .6px; }
.category-card h3 { margin: 15px 0 5px; color: #263c32; font-size: 13px; font-weight: 700; }
.category-card > p { min-height: 31px; margin: 0; color: #85928b; font-size: 9px; line-height: 1.6; }
.category-card-bottom { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 12px; margin-top: auto; border-top: 1px solid #eff2f0; }
.product-count { color: #87948c; font-size: 8px; }
.product-count strong { color: #41564b; font-size: 10px; }
.category-card-bottom a { color: #16865b; font-size: 8px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.category-card-bottom a:hover { color: #0e6743; }
.category-card-bottom a span { padding-left: 3px; }
.category-note { display: flex; align-items: center; gap: 9px; padding: 11px 13px; border: 1px solid #e5ece7; border-radius: 9px; color: #7f8d85; background: #fff; }
.category-note > span { display: grid; width: 18px; height: 18px; flex: 0 0 18px; place-items: center; border-radius: 50%; color: #4d8060; background: #e8f5ee; font-family: Georgia, serif; font-size: 12px; font-style: italic; }
.category-note p { margin: 0; font-size: 9px; line-height: 1.5; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 15px; border: 1px solid #f0d5d2; border-radius: 10px; color: #a4413a; background: #fff8f7; }
.request-error div { display: grid; gap: 4px; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.empty-state { display: grid; min-height: 230px; justify-items: center; align-content: center; gap: 8px; border: 1px dashed #dce7df; border-radius: 12px; color: #89968f; background: #fff; text-align: center; }
.empty-state > span { display: grid; width: 39px; height: 39px; place-items: center; margin-bottom: 2px; border-radius: 12px; color: #16865b; background: #e8f5ee; }
.empty-state strong { color: #40544a; font-size: 11px; }
.empty-state small { max-width: 290px; font-size: 9px; line-height: 1.6; }
.category-skeleton { display: grid; min-height: 190px; align-content: start; gap: 11px; padding: 17px; border: 1px solid #e5ece7; border-radius: 13px; background: #fff; }
.category-skeleton span { width: 35px; height: 35px; border-radius: 10px; background: #edf3ef; }
.category-skeleton span:nth-child(2) { width: 44%; height: 10px; margin-top: 7px; }
.category-skeleton span:nth-child(3) { width: 78%; height: 7px; }
@media (max-width: 900px) { .category-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) { .page-toolbar { align-items: flex-start; flex-direction: column; } .category-grid { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) { .category-card { transition: none; } }
</style>
