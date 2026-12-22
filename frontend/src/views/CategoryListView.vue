<script setup lang="ts">
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { useCategoryStore } from '@/stores/categories'

const categoryStore = useCategoryStore()

onMounted(() => {
  void categoryStore.fetchCategories()
})
</script>

<template>
  <section class="page-stack page-stack--detail">
    <PageHeader
      kicker="MEDICINE CATALOG"
      title="Categories"
      subtitle="Browse the medicine groups used to organize the product catalog."
    >
      <template #actions>
        <span class="read-only-tag">
          <AppIcon name="categories" :size="15" />
          <span>Category directory</span>
        </span>
      </template>
    </PageHeader>

    <StateBanner
      v-if="categoryStore.error"
      tone="error"
      title="Categories could not be loaded"
      :message="categoryStore.error"
      action-label="Try again"
      @action="categoryStore.fetchCategories()"
    />

    <div
      v-if="categoryStore.loading && categoryStore.categories.length === 0"
      class="category-grid"
      aria-label="Loading categories"
    >
      <div v-for="item in 6" :key="item" class="surface-card category-skeleton">
        <span class="skeleton-line" style="width: 40px; height: 40px; border-radius: 10px"></span>
        <span class="skeleton-line" style="width: 50%; height: 14px; margin-top: 8px"></span>
        <span class="skeleton-line" style="width: 82%"></span>
      </div>
    </div>

    <div v-else-if="!categoryStore.error && categoryStore.categories.length === 0" class="surface-card">
      <EmptyState
        icon="categories"
        title="No categories available"
        description="Categories will appear here when they are available in the pharmacy catalog."
      />
    </div>

    <div v-else class="category-grid">
      <article
        v-for="(category, index) in categoryStore.categories"
        :key="category.id"
        class="surface-card category-card"
      >
        <div class="category-card-top">
          <span class="category-symbol">
            <AppIcon :name="index % 2 === 0 ? 'categories' : 'products'" :size="20" />
          </span>
          <span class="category-index">{{ String(index + 1).padStart(2, '0') }}</span>
        </div>
        <h2>{{ category.name }}</h2>
        <p>{{ category.description || 'No description provided for this category.' }}</p>
        <div class="category-card-bottom">
          <span class="product-count tabular-nums">
            <strong>{{ (category.products_count ?? 0).toLocaleString() }}</strong>
            {{ (category.products_count ?? 0) === 1 ? 'product' : 'products' }}
          </span>
          <RouterLink
            :to="{ path: '/products', query: { category_id: category.id } }"
            class="row-action"
            :aria-label="`View ${category.products_count ?? 0} products in ${category.name}`"
          >
            <span>View products</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </div>
      </article>
    </div>

    <StateBanner
      tone="info"
      message="Categories are maintained by the pharmacy catalog. Use them to filter products and reports."
    />
  </section>
</template>

<style scoped>
.read-only-tag {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 12px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  color: var(--color-ink-secondary);
  background: var(--color-white);
  font-size: var(--text-caption);
  font-weight: 600;
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}

.category-card {
  display: flex;
  min-height: 204px;
  flex-direction: column;
  padding: 20px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}



.category-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.category-symbol {
  display: grid;
  width: 40px;
  height: 40px;
  place-items: center;
  border-radius: var(--radius-md);
  color: var(--status-success-text);
  background: var(--status-success-bg);
}

.category-index {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 600;
}

.category-card h2 {
  margin: 16px 0 6px;
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 700;
}

.category-card > p {
  min-height: 42px;
  margin: 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
  line-height: 1.5;
}

.category-card-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 14px;
  margin-top: auto;
  border-top: 1px solid var(--color-line-subtle);
}

.product-count {
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.product-count strong {
  color: var(--color-ink);
  font-weight: 700;
}

.category-skeleton {
  display: grid;
  min-height: 204px;
  align-content: start;
  gap: 12px;
  padding: 20px;
}

@media (max-width: 900px) {
  .category-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .category-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .category-card {
    transition: none;
  }
}
</style>
