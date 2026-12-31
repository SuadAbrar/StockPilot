<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ProductForm from '@/components/catalog/ProductForm.vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { useAuthStore } from '@/stores/auth'
import { useCategoryStore } from '@/stores/categories'
import { useProductStore } from '@/stores/products'
import type { ProductPayload } from '@/types/catalog'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const categoryStore = useCategoryStore()
const productsStore = useProductStore()
const canManageStatus = computed(() => auth.can('products.update-status'))

const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const isEditing = computed(() => route.params.id !== undefined)
const productId = computed(() => Number(route.params.id))
const productLoading = computed(() => isEditing.value && productsStore.detailLoading)
const productError = computed(() => (isEditing.value ? productsStore.detailError : null))

onMounted(() => {
  if (auth.can('categories.view') && categoryStore.categories.length === 0) void categoryStore.fetchCategories()
})

watch(
  () => route.params.id,
  (id) => {
    if (id === undefined) {
      productsStore.selectedProduct = null
      productsStore.detailError = null
      return
    }

    void productsStore.fetchProduct(Number(id))
  },
  { immediate: true },
)

async function saveProduct(payload: ProductPayload): Promise<void> {
  saving.value = true
  submitError.value = null
  fieldErrors.value = {}

  try {
    const product = isEditing.value
      ? await productService.updateProduct(productId.value, payload)
      : await productService.createProduct(payload)

    await router.push({ name: 'product-detail', params: { id: product.id }, query: { saved: '1' } })
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    submitError.value = details.message
    fieldErrors.value = details.fields
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="page-stack page-stack--form">
    <PageHeader
      kicker="PRODUCT CATALOG"
      :title="isEditing ? 'Edit product' : 'Add product'"
      :subtitle="
        isEditing
          ? 'Update the medicine details used across the inventory.'
          : 'Add a medicine to the GreenCross Pharmacy catalog.'
      "
    >
      <template #actions>
        <RouterLink to="/products" class="row-action">
          <AppIcon name="arrow-left" :size="15" />
          <span>Back to products</span>
        </RouterLink>
      </template>
    </PageHeader>

    <StateBanner
      v-if="categoryStore.error"
      tone="error"
      title="Categories are unavailable"
      :message="categoryStore.error"
      action-label="Try again"
      @action="categoryStore.fetchCategories()"
    />

    <StateBanner
      v-else-if="productError"
      tone="error"
      title="Product could not be loaded"
      :message="productError"
      action-label="Try again"
      @action="productsStore.fetchProduct(productId)"
    />

    <div
      v-else-if="categoryStore.loading || productLoading"
      class="surface-card surface-card--padded form-loading"
      aria-label="Loading product form"
    >
      <span v-for="row in 6" :key="row" class="skeleton-line" style="height: 36px"></span>
    </div>

    <StateBanner
      v-else-if="isEditing && !productsStore.selectedProduct"
      tone="error"
      title="Product not found"
      message="Return to the product catalog and select another product."
    />

    <StateBanner
      v-else-if="categoryStore.categories.length === 0"
      tone="warning"
      title="No categories are available"
      message="A category is required before a medicine can be added to the catalog."
    />

    <ProductForm
      v-else
      :categories="categoryStore.categories"
      :initial-product="productsStore.selectedProduct ?? undefined"
      :saving="saving"
      :submit-error="submitError"
      :field-errors="fieldErrors"
      :can-manage-status="canManageStatus"
      @submit="saveProduct"
    />
  </section>
</template>

<style scoped>
.form-loading {
  display: grid;
  gap: 12px;
}
</style>
