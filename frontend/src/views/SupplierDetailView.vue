<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { supplierBatchService } from '@/services/supplierBatchService'
import { supplierService } from '@/services/supplierService'
import { useSupplierStore } from '@/stores/suppliers'
import type { SupplierBatch } from '@/types/suppliers'
import { formatCurrency, formatDate, formatExpiryCountdown } from '@/utils/formatters'

const route = useRoute()
const router = useRouter()
const supplierStore = useSupplierStore()

const batches = ref<SupplierBatch[]>([])
const batchesLoading = ref(false)
const batchesError = ref<string | null>(null)
const deleting = ref(false)
const deleteError = ref<string | null>(null)
const confirmDeleteOpen = ref(false)

const supplierId = computed(() => Number(route.params.id))
const supplier = computed(() => supplierStore.selectedSupplier)
const wasSaved = computed(() => route.query.saved === '1')

watch(
  () => route.params.id,
  (id) => {
    const parsed = Number(id)
    if (!Number.isInteger(parsed) || parsed < 1) return
    void supplierStore.fetchSupplier(parsed)
    void loadBatches(parsed)
  },
  { immediate: true },
)

async function loadBatches(id: number): Promise<void> {
  batchesLoading.value = true
  batchesError.value = null
  try {
    batches.value = (await supplierBatchService.getSupplierBatches(id)).data
  } catch (error: unknown) {
    batchesError.value = getApiErrorDetails(error).message
  } finally {
    batchesLoading.value = false
  }
}

async function confirmDeleteSupplier(): Promise<void> {
  if (!supplier.value) return
  deleting.value = true
  deleteError.value = null
  try {
    await supplierService.deleteSupplier(supplier.value.id)
    confirmDeleteOpen.value = false
    await router.push('/suppliers')
  } catch (error: unknown) {
    deleteError.value = getApiErrorDetails(error).message
    confirmDeleteOpen.value = false
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <section class="page-stack page-stack--detail">
    <div class="detail-toolbar">
      <RouterLink to="/suppliers" class="row-action">
        <AppIcon name="arrow-left" :size="15" />
        <span>Back to suppliers</span>
      </RouterLink>
      <div v-if="supplier" class="toolbar-actions">
        <RouterLink :to="`/suppliers/${supplier.id}/edit`" class="btn btn--secondary btn--sm">
          <AppIcon name="edit" :size="15" />
          <span>Edit supplier</span>
        </RouterLink>
        <button
          type="button"
          class="btn btn--danger btn--sm"
          :disabled="deleting"
          @click="confirmDeleteOpen = true"
        >
          <AppIcon name="trash" :size="15" />
          <span>{{ deleting ? 'Deleting…' : 'Delete' }}</span>
        </button>
      </div>
    </div>

    <StateBanner v-if="wasSaved" tone="success" message="Supplier saved successfully." />

    <StateBanner
      v-if="deleteError"
      tone="error"
      title="Supplier could not be deleted"
      :message="deleteError"
    />

    <StateBanner
      v-if="supplierStore.detailError"
      tone="error"
      title="Supplier could not be loaded"
      :message="supplierStore.detailError"
      action-label="Try again"
      @action="supplierStore.fetchSupplier(supplierId)"
    />

    <div
      v-else-if="supplierStore.detailLoading"
      class="detail-skeleton"
      aria-label="Loading supplier details"
    >
      <span v-for="item in 4" :key="item" class="skeleton-line" style="height: 86px; border-radius: 12px"></span>
    </div>

    <template v-else-if="supplier">
      <section class="surface-card supplier-hero">
        <div class="supplier-identity">
          <span class="supplier-mark" aria-hidden="true">SC</span>
          <PageHeader kicker="SUPPLIER PROFILE" :title="supplier.name" />
        </div>
        <StatusBadge
          :label="supplier.is_active ? 'Active supplier' : 'Inactive supplier'"
          :tone="supplier.is_active ? 'success' : 'neutral'"
        />
      </section>

      <section class="surface-card contact-grid">
        <article>
          <span>Contact person</span>
          <strong>{{ supplier.contact_person || 'Not provided' }}</strong>
        </article>
        <article>
          <span>Phone</span>
          <strong class="tabular-nums">{{ supplier.phone || 'Not provided' }}</strong>
        </article>
        <article>
          <span>Email</span>
          <strong>{{ supplier.email || 'Not provided' }}</strong>
        </article>
        <article>
          <span>Address</span>
          <strong>{{ supplier.address || 'Not provided' }}</strong>
        </article>
      </section>

      <section class="surface-card">
        <div class="table-header">
          <div>
            <p class="section-kicker">DELIVERY TRACEABILITY</p>
            <h2 class="table-header__title">Associated batches</h2>
            <p class="table-header__meta">Inventory batches recorded against this supplier.</p>
          </div>
          <RouterLink to="/batches" class="row-action">
            <span>All batches</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </div>

        <div v-if="batchesError" class="panel-state-wrap">
          <StateBanner
            tone="error"
            :message="batchesError"
            action-label="Try again"
            @action="loadBatches(supplierId)"
          />
        </div>

        <div v-else-if="batchesLoading" class="batch-skeleton">
          <span v-for="item in 3" :key="item" class="skeleton-line" style="height: 22px"></span>
        </div>

        <EmptyState
          v-else-if="batches.length === 0"
          icon="batches"
          title="No associated batches"
          description="Received inventory linked to this supplier will appear here."
        />

        <ResponsiveTable v-else>
          <table class="data-table">
            <thead>
              <tr>
                <th>Batch</th>
                <th>Product</th>
                <th>Expiry</th>
                <th>Status</th>
                <th class="num-col">Remaining</th>
                <th class="num-col">Unit cost</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="batch in batches" :key="batch.id">
                <td>
                  <strong class="code-mono batch-code">{{ batch.batch_number }}</strong>
                </td>
                <td>
                  <RouterLink
                    v-if="batch.product"
                    :to="`/products/${batch.product.id}`"
                    class="row-action"
                  >
                    {{ batch.product.name }}
                  </RouterLink>
                  <span v-else>Product unavailable</span>
                </td>
                <td class="tabular-nums">{{ formatDate(batch.expiry_date) }}</td>
                <td>
                  <StatusBadge
                    :label="formatExpiryCountdown(batch.days_until_expiry, batch.is_expired)"
                    :tone="
                      batch.is_expired
                        ? 'danger'
                        : batch.days_until_expiry <= 30
                          ? 'warning'
                          : 'success'
                    "
                  />
                </td>
                <td class="num-col">{{ batch.quantity_on_hand.toLocaleString() }}</td>
                <td class="num-col">{{ formatCurrency(batch.unit_cost) }}</td>
              </tr>
            </tbody>
          </table>
        </ResponsiveTable>
      </section>
    </template>

    <ConfirmDialog
      :open="confirmDeleteOpen"
      :title="`Delete ${supplier?.name ?? 'supplier'}?`"
      message="This will remove the supplier from the directory. Suppliers linked to inventory batches may be blocked by the server."
      confirm-label="Delete supplier"
      :busy="deleting"
      danger
      @cancel="confirmDeleteOpen = false"
      @confirm="confirmDeleteSupplier"
    />
  </section>
</template>

<style scoped>
.detail-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.toolbar-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.supplier-hero {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 22px 24px;
  background: linear-gradient(110deg, var(--color-white), var(--color-surface-subtle));
}

.supplier-identity {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 12px;
}

.supplier-mark {
  display: grid;
  width: 50px;
  height: 50px;
  flex: 0 0 50px;
  place-items: center;
  border: 1px solid var(--status-success-border);
  border-radius: var(--radius-md);
  color: var(--status-success-text);
  background: var(--status-success-bg);
  font-size: 15px;
  font-weight: 700;
}

.contact-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.contact-grid article {
  display: grid;
  align-content: start;
  gap: 6px;
  min-height: 86px;
  padding: 12px 16px;
}

.contact-grid article + article {
  border-left: 1px solid var(--color-line-subtle);
}

.contact-grid article span {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 600;
}

.contact-grid article strong {
  overflow-wrap: anywhere;
  color: var(--color-ink);
  font-size: var(--text-body);
  font-weight: 600;
}

.section-kicker {
  margin: 0 0 3px;
  color: var(--color-emerald);
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.06em;
}

.batch-code {
  color: var(--color-ink);
  font-weight: 600;
}

.panel-state-wrap {
  padding: 12px 16px;
}

.batch-skeleton {
  display: grid;
  gap: 12px;
  padding: 14px 16px;
}

.detail-skeleton {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
}

@media (max-width: 840px) {
  .contact-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .contact-grid article:nth-child(3) {
    border-top: 1px solid var(--color-line-subtle);
    border-left: 0;
  }

  .contact-grid article:nth-child(4) {
    border-top: 1px solid var(--color-line-subtle);
  }

  .detail-skeleton {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 560px) {
  .contact-grid {
    grid-template-columns: 1fr;
  }

  .contact-grid article + article {
    border-top: 1px solid var(--color-line-subtle);
    border-left: 0;
  }
}
</style>
