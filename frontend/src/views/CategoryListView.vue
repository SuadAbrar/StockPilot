<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import WorkspaceDialog from '@/components/ui/WorkspaceDialog.vue'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { getApiErrorDetails } from '@/services/apiClient'
import { useCategoryStore } from '@/stores/categories'
import type { Category } from '@/types/catalog'
import { getCategorySummary, getVisibleCategories, normalizeCategorySort, normalizeCategoryUsage } from '@/utils/categoryDirectory'

const categoryStore = useCategoryStore()
const dialogOpen = ref(false)
const editingCategory = ref<Category | null>(null)
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const successMessage = ref<string | null>(null)
const deleteCategoryTarget = ref<Category | null>(null)
const blockedCategory = ref<Category | null>(null)
const openMenuId = ref<number | null>(null)
const deleting = ref(false)
const deleteError = ref<string | null>(null)
const pageError = ref<string | null>(null)
const addButton = ref<HTMLButtonElement | null>(null)
const nameInput = ref<HTMLInputElement | null>(null)
const form = reactive({ name: '', description: '' })
const dialogTitle = computed(() => editingCategory.value ? 'Edit category' : 'Add category')
const filters = reactive({ search: '', usage: 'all', sort: 'name-asc' })
useQueryFilters(filters, () => {})

const usageFilter = computed({
  get: () => normalizeCategoryUsage(filters.usage),
  set: (value: string) => { filters.usage = value },
})
const sortOrder = computed({
  get: () => normalizeCategorySort(filters.sort),
  set: (value: string) => { filters.sort = value },
})
const summary = computed(() => getCategorySummary(categoryStore.categories))
const visibleCategories = computed(() => getVisibleCategories(categoryStore.categories, filters))

function clearFilters(): void {
  filters.search = ''
  filters.usage = 'all'
  filters.sort = 'name-asc'
}

onMounted(() => {
  void categoryStore.fetchCategories()
  document.addEventListener('click', closeMenuOutside)
})

onUnmounted(() => document.removeEventListener('click', closeMenuOutside))

function closeMenuOutside(event: MouseEvent): void {
  if (!(event.target instanceof Element) || !event.target.closest('.category-menu')) {
    openMenuId.value = null
  }
}

async function toggleMenu(id: number): Promise<void> {
  openMenuId.value = openMenuId.value === id ? null : id
  if (openMenuId.value !== null) {
    await nextTick()
    document.getElementById(`category-menu-${id}`)?.querySelector('button')?.focus()
  }
}

async function focusCategoryMenu(id: number): Promise<void> {
  await nextTick()
  document.getElementById(`category-menu-trigger-${id}`)?.focus()
}

function dismissMenu(id: number): void {
  openMenuId.value = null
  void focusCategoryMenu(id)
}

function closeMenuOnFocusOut(event: FocusEvent): void {
  const menu = event.currentTarget as HTMLElement
  if (!(event.relatedTarget instanceof Node) || !menu.contains(event.relatedTarget)) {
    openMenuId.value = null
  }
}

function openCategoryDialog(category: Category | null = null): void {
  openMenuId.value = null
  editingCategory.value = category
  form.name = category?.name ?? ''
  form.description = category?.description ?? ''
  fieldErrors.value = {}
  submitError.value = null
  successMessage.value = null
  pageError.value = null
  dialogOpen.value = true
}

function requestDeletion(category: Category): void {
  openMenuId.value = null
  if (category.products_count !== 0) {
    blockedCategory.value = category
    return
  }
  deleteCategoryTarget.value = category
  deleteError.value = null
  pageError.value = null
  successMessage.value = null
}

function cancelDeletion(): void {
  if (!deleting.value) {
    const id = deleteCategoryTarget.value?.id
    deleteCategoryTarget.value = null
    deleteError.value = null
    if (id !== undefined) void focusCategoryMenu(id)
  }
}

function closeBlockedCategory(): void {
  const id = blockedCategory.value?.id
  blockedCategory.value = null
  if (id !== undefined) void focusCategoryMenu(id)
}

async function deleteCategory(): Promise<void> {
  const category = deleteCategoryTarget.value
  if (!category || deleting.value) return
  deleting.value = true
  deleteError.value = null
  try {
    await categoryStore.deleteCategory(category.id)
    deleteCategoryTarget.value = null
    successMessage.value = `Category "${category.name}" deleted successfully.`
    await nextTick()
    addButton.value?.focus()
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    if (details.status === 409 || details.status === 404) {
      deleteCategoryTarget.value = null
      pageError.value = details.message
      await categoryStore.fetchCategories()
      await nextTick()
      addButton.value?.focus()
    } else {
      deleteError.value = details.message
    }
  } finally {
    deleting.value = false
  }
}

async function focusCategoryName(): Promise<void> {
  await nextTick()
  nameInput.value?.focus()
}

function closeCategoryDialog(): void {
  if (!saving.value) dialogOpen.value = false
}

async function saveCategory(): Promise<void> {
  if (saving.value) return
  fieldErrors.value = {}
  submitError.value = null

  const name = form.name.trim()
  if (!name) {
    fieldErrors.value = { name: ['Enter a category name.'] }
    await focusCategoryName()
    return
  }

  const isEditing = editingCategory.value !== null
  saving.value = true
  try {
    const category = await categoryStore.saveCategory(
      { name, description: form.description.trim() || null },
      editingCategory.value?.id,
    )
    dialogOpen.value = false
    if (!isEditing) clearFilters()
    successMessage.value = `Category "${category.name}" ${isEditing ? 'updated' : 'created'} successfully.`
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    fieldErrors.value = details.fields
    if (Object.keys(details.fields).length === 0) submitError.value = details.message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="page-stack page-stack--detail">
    <PageHeader
      kicker="MEDICINE CATALOG"
      title="Categories"
      subtitle="Manage the medicine groups used to organize the product catalog."
    >
      <template #actions>
        <button ref="addButton" type="button" class="btn btn--primary" @click="openCategoryDialog()">
          <AppIcon name="plus" :size="16" />
          <span>Add category</span>
        </button>
      </template>
    </PageHeader>

    <StateBanner v-if="successMessage" tone="success" :message="successMessage" />
    <StateBanner v-if="pageError" tone="error" title="Category could not be deleted" :message="pageError" />

    <StateBanner
      v-if="categoryStore.error"
      tone="error"
      title="Categories could not be loaded"
      :message="categoryStore.error"
      action-label="Try again"
      @action="categoryStore.fetchCategories()"
    />

    <template v-if="!categoryStore.error && !categoryStore.loading">
      <section class="category-summary" aria-label="Category summary">
        <div class="category-summary__item">
          <span>Total categories</span>
          <strong>{{ summary.total.toLocaleString() }}</strong>
        </div>
        <div class="category-summary__item">
          <span>With products</span>
          <strong>{{ summary.withProducts.toLocaleString() }}</strong>
        </div>
        <div class="category-summary__item">
          <span>Empty categories</span>
          <strong>{{ summary.empty.toLocaleString() }}</strong>
        </div>
      </section>

      <div class="filter-panel">
        <div class="filter-grid category-filters">
          <label class="filter-field filter-field--search">
            <span class="filter-field__label">Search categories</span>
            <div class="input-wrap">
              <span class="input-wrap__icon"><AppIcon name="search" :size="16" /></span>
              <input v-model="filters.search" type="search" class="ui-input ui-input--with-icon" placeholder="Name or description" />
            </div>
          </label>
          <label class="filter-field">
            <span class="filter-field__label">Product filter</span>
            <select v-model="usageFilter" class="ui-select">
              <option value="all">All categories</option>
              <option value="with-products">With products</option>
              <option value="empty">Empty categories</option>
            </select>
          </label>
          <label class="filter-field">
            <span class="filter-field__label">Sort by</span>
            <select v-model="sortOrder" class="ui-select">
              <option value="name-asc">Name A–Z</option>
              <option value="name-desc">Name Z–A</option>
              <option value="count-desc">Most products</option>
              <option value="count-asc">Fewest products</option>
              <option value="newest">Newest first</option>
            </select>
          </label>
          <button type="button" class="btn btn--ghost category-clear" @click="clearFilters">Clear filters</button>
        </div>
      </div>
      <p class="category-results" role="status">
        Showing {{ visibleCategories.length.toLocaleString() }} of {{ summary.total.toLocaleString() }} categories
      </p>
    </template>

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
        description="Add a category to start organizing the pharmacy catalog."
        action-label="Add category"
        @action="openCategoryDialog()"
      />
    </div>

    <div v-else-if="!categoryStore.error && visibleCategories.length === 0" class="surface-card">
      <EmptyState
        icon="search"
        title="No matching categories"
        description="Try a different search or clear the filters."
        action-label="Clear filters"
        @action="clearFilters"
      />
    </div>

    <div v-else-if="!categoryStore.error" class="category-grid">
      <article
        v-for="category in visibleCategories"
        :key="category.id"
        class="surface-card category-card"
      >
        <div class="category-card-top">
          <span class="category-symbol">
            <AppIcon name="categories" :size="20" />
          </span>
          <div class="category-menu" @focusout="closeMenuOnFocusOut" @keydown.esc.stop.prevent="dismissMenu(category.id)">
            <button
              :id="`category-menu-trigger-${category.id}`"
              type="button"
              class="workspace-icon-button"
              :aria-label="`Actions for ${category.name}`"
              :aria-expanded="openMenuId === category.id"
              :aria-controls="`category-menu-${category.id}`"
              @click="toggleMenu(category.id)"
            >
              <AppIcon name="more" :size="20" />
            </button>
            <div v-if="openMenuId === category.id" :id="`category-menu-${category.id}`" class="category-menu__panel">
              <button type="button" @click="openCategoryDialog(category)">
                <AppIcon name="edit" :size="16" /> Edit
              </button>
              <button type="button" class="category-menu__delete" @click="requestDeletion(category)">
                <AppIcon name="trash" :size="16" /> Delete
              </button>
            </div>
          </div>
        </div>
        <h2>{{ category.name }}</h2>
        <p>{{ category.description || 'No description provided for this category.' }}</p>
        <div class="category-card-bottom">
          <span class="product-count tabular-nums">
            <strong>{{ (category.products_count ?? 0).toLocaleString() }}</strong>
            {{ (category.products_count ?? 0) === 1 ? 'product' : 'products' }}
          </span>
          <div class="category-card-actions">
            <RouterLink
              :to="{ path: '/products', query: { category_id: category.id } }"
              class="row-action"
              :aria-label="`View ${category.products_count ?? 0} products in ${category.name}`"
            >
              <span>View products</span>
              <AppIcon name="arrow-right" :size="14" />
            </RouterLink>
          </div>
        </div>
      </article>
    </div>

    <WorkspaceDialog :open="dialogOpen" :title="dialogTitle" @close="closeCategoryDialog" @opened="focusCategoryName">
      <form class="category-form" @submit.prevent="saveCategory">
        <StateBanner v-if="submitError" tone="error" :message="submitError" />
        <label class="category-field">
          <span>Category name <b aria-hidden="true">*</b></span>
          <input
            ref="nameInput"
            v-model="form.name"
            class="ui-input"
            maxlength="100"
            required
            :disabled="saving"
            :aria-invalid="Boolean(fieldErrors.name?.[0])"
            :aria-describedby="fieldErrors.name?.[0] ? 'category-name-error' : undefined"
            placeholder="e.g. Antibiotics"
            @input="delete fieldErrors.name"
          />
          <small v-if="fieldErrors.name?.[0]" id="category-name-error" class="field-error">{{ fieldErrors.name[0] }}</small>
        </label>
        <label class="category-field">
          <span>Description (optional)</span>
          <textarea
            v-model="form.description"
            class="ui-textarea"
            rows="3"
            maxlength="255"
            :disabled="saving"
            :aria-invalid="Boolean(fieldErrors.description?.[0])"
            :aria-describedby="fieldErrors.description?.[0] ? 'category-description-error' : undefined"
            placeholder="Describe this medicine group"
            @input="delete fieldErrors.description"
          ></textarea>
          <small v-if="fieldErrors.description?.[0]" id="category-description-error" class="field-error">{{ fieldErrors.description[0] }}</small>
        </label>
        <div class="category-form-actions">
          <button type="button" class="btn btn--secondary" :disabled="saving" @click="closeCategoryDialog">Cancel</button>
          <button type="submit" class="btn btn--primary" :disabled="saving">
            {{ saving ? 'Saving…' : editingCategory ? 'Save changes' : 'Create category' }}
          </button>
        </div>
      </form>
    </WorkspaceDialog>

    <WorkspaceDialog :open="Boolean(blockedCategory)" title="Category cannot be deleted" @close="closeBlockedCategory">
      <template v-if="blockedCategory">
        <p class="category-blocked-message">
          {{ blockedCategory.products_count === undefined
            ? 'The product count is unavailable. Refresh the category list before deleting.'
            : 'Reassign products to another category before deleting.' }}
        </p>
        <div class="category-form-actions">
          <button type="button" class="btn btn--secondary" @click="closeBlockedCategory">Close</button>
          <RouterLink
            v-if="blockedCategory.products_count !== undefined"
            class="btn btn--primary"
            :to="{ path: '/products', query: { category_id: blockedCategory.id } }"
            @click="closeBlockedCategory"
          >View products</RouterLink>
          <button v-else type="button" class="btn btn--primary" @click="closeBlockedCategory(); categoryStore.fetchCategories()">Refresh</button>
        </div>
      </template>
    </WorkspaceDialog>

    <ConfirmDialog
      :open="Boolean(deleteCategoryTarget)"
      title="Delete category?"
      :message="deleteCategoryTarget ? `Delete the category ${deleteCategoryTarget.name}? This cannot be undone.` : ''"
      confirm-label="Delete category"
      danger
      :busy="deleting"
      :error="deleteError"
      @cancel="cancelDeletion"
      @confirm="deleteCategory"
    />
  </section>
</template>

<style scoped>
.category-summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.category-summary__item {
  display: grid;
  gap: 4px;
  padding: 14px 18px;
  border: 1px solid var(--color-line-subtle);
  border-radius: var(--radius-lg);
  background: var(--color-white);
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.category-summary__item strong {
  color: var(--color-ink);
  font-size: var(--text-section-title);
}

.category-filters {
  display: grid;
  grid-template-columns: minmax(180px, 2fr) repeat(2, minmax(130px, 1fr)) auto;
  align-items: end;
}

.category-filters .filter-field {
  min-width: 0;
}

.category-clear {
  align-self: end;
}

.category-results {
  margin: 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.category-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.category-card {
  display: flex;
  min-height: 160px;
  flex-direction: column;
  padding: 12px;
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

.category-menu {
  position: relative;
}

.category-menu__panel {
  position: absolute;
  top: calc(100% + 4px);
  right: 0;
  z-index: 5;
  display: grid;
  min-width: 140px;
  padding: 4px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  background: var(--color-white);
  box-shadow: var(--shadow-elevated);
}

.category-menu__panel button {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  border: 0;
  border-radius: var(--radius-sm);
  color: var(--color-ink);
  background: transparent;
  text-align: left;
  cursor: pointer;
}

.category-menu__panel button:hover {
  background: var(--color-hover);
}

.category-menu__panel .category-menu__delete {
  color: var(--status-danger-text);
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
  flex-wrap: wrap;
  padding-top: 14px;
  margin-top: auto;
  border-top: 1px solid var(--color-line-subtle);
}

.category-card-actions,
.category-form-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}

.category-blocked-message {
  margin: 0 0 16px;
  color: var(--color-ink-secondary);
}

.category-form,
.category-field {
  display: grid;
  gap: 8px;
}

.category-form {
  gap: 12px;
}

.category-field {
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.category-field b,
.field-error {
  color: var(--status-danger-text);
}

.field-error {
  font-size: var(--text-caption);
  font-weight: 500;
}

.category-form-actions {
  justify-content: flex-end;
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
  min-height: 160px;
  align-content: start;
  gap: 12px;
  padding: 12px;
}

@media (max-width: 900px) {
  .category-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .category-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .category-summary,
  .category-filters {
    grid-template-columns: 1fr;
  }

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
