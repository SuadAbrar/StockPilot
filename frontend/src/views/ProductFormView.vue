<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ProductForm from '@/components/catalog/ProductForm.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { useCategoryStore } from '@/stores/categories'
import { useProductStore } from '@/stores/products'
import type { ProductPayload } from '@/types/catalog'

const route = useRoute()
const router = useRouter()
const categoryStore = useCategoryStore()
const productsStore = useProductStore()

const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const isEditing = computed(() => route.params.id !== undefined)
const productId = computed(() => Number(route.params.id))
const productLoading = computed(() => isEditing.value && productsStore.detailLoading)
const productError = computed(() => isEditing.value ? productsStore.detailError : null)

onMounted(() => {
  if (categoryStore.categories.length === 0) void categoryStore.fetchCategories()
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
  <section class="product-form-page">
    <div class="form-page-heading">
      <div><p class="page-kicker">PRODUCT CATALOG</p><h2>{{ isEditing ? 'Edit product' : 'Add product' }}</h2><p class="page-subtitle">{{ isEditing ? 'Update the medicine details used across the inventory.' : 'Add a medicine to the GreenCross Pharmacy catalog.' }}</p></div>
      <RouterLink to="/products" class="back-link">← Back to products</RouterLink>
    </div>

    <div v-if="categoryStore.error" class="load-error" role="alert">
      <div><strong>Categories are unavailable</strong><span>{{ categoryStore.error }}</span></div>
      <button type="button" @click="categoryStore.fetchCategories()">Try again</button>
    </div>
    <div v-else-if="productError" class="load-error" role="alert">
      <div><strong>Product could not be loaded</strong><span>{{ productError }}</span></div>
      <button type="button" @click="productsStore.fetchProduct(productId)">Try again</button>
    </div>
    <div v-else-if="categoryStore.loading || productLoading" class="form-loading" aria-label="Loading product form"><span v-for="row in 8" :key="row"></span></div>
    <div v-else-if="isEditing && !productsStore.selectedProduct" class="load-error" role="alert"><div><strong>Product not found</strong><span>Return to the product catalog and select another product.</span></div></div>
    <div v-else-if="categoryStore.categories.length === 0" class="load-error" role="status"><div><strong>No categories are available</strong><span>A category is required before a medicine can be added to the catalog.</span></div></div>
    <ProductForm
      v-else
      :categories="categoryStore.categories"
      :initial-product="productsStore.selectedProduct ?? undefined"
      :saving="saving"
      :submit-error="submitError"
      :field-errors="fieldErrors"
      @submit="saveProduct"
    />
  </section>
</template>

<style scoped>
.product-form-page { display: grid; max-width: 1050px; gap: 17px; margin: 0 auto; }
.form-page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 15px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.back-link { flex: 0 0 auto; color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; }
.back-link:hover { color: #0f6844; }
.load-error { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border: 1px solid #f0d5d2; border-radius: 10px; color: #a4413a; background: #fff8f7; }
.load-error div { display: grid; gap: 4px; font-size: 9px; }
.load-error strong { font-size: 10px; }
.load-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.form-loading { display: grid; gap: 9px; padding: 19px; border: 1px solid #e6ece8; border-radius: 13px; background: white; }
.form-loading span { height: 32px; border-radius: 7px; background: #f0f4f1; }
@media (max-width: 580px) { .form-page-heading { align-items: flex-start; flex-direction: column; } }
</style>
