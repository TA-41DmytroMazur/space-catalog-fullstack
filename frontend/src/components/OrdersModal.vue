<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { fetchOrders } from '@/api/client'
import { formatPrice } from '@/utils/formatters'

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true,
  },
})

const emit = defineEmits(['close'])

const orders = ref([])
const isLoading = ref(false)
const loadError = ref('')

async function loadOrders() {
  isLoading.value = true
  loadError.value = ''
  try {
    const response = await fetchOrders(20)
    orders.value = response.data || []
  } catch (error) {
    loadError.value = error.message || 'Не вдалося завантажити список замовлень.'
  } finally {
    isLoading.value = false
  }
}

function handleKeydown(event) {
  if (event.key === 'Escape' && props.isOpen) {
    emit('close')
  }
}

watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      loadOrders()
    }
  },
)

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <div
    v-if="isOpen"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="orders-modal-title"
    @click.self="emit('close')"
  >
    <div class="modal-card modal-card-wide">
      <div class="modal-header">
        <h2 id="orders-modal-title">📦 Історія замовлень (SQLite БД)</h2>
        <button
          type="button"
          class="modal-close"
          aria-label="Закрити вікно"
          @click="emit('close')"
        >
          ✕
        </button>
      </div>

      <div v-if="isLoading" class="empty-state cart-empty">
        <div class="empty-icon">🛰️</div>
        <h3>Завантажуємо замовлення...</h3>
        <p>Отримуємо записи з таблиць orders та order_items через PHP API.</p>
      </div>

      <div v-else-if="loadError" class="empty-state cart-empty">
        <div class="empty-icon">⚠️</div>
        <h3>Помилка запиту</h3>
        <p>{{ loadError }}</p>
        <button type="button" class="btn" @click="loadOrders">Спробувати ще раз</button>
      </div>

      <div v-else-if="orders.length === 0" class="empty-state cart-empty">
        <div class="empty-icon">📋</div>
        <h3>Замовлень ще немає</h3>
        <p>Оформіть перше замовлення через кошик — воно одразу з’явиться тут із бази SQLite.</p>
      </div>

      <div v-else class="orders-list">
        <article v-for="order in orders" :key="order.id" class="order-card">
          <div class="order-card-head">
            <div>
              <strong class="order-number">#{{ order.orderNumber }}</strong>
              <span class="order-date">{{ order.createdAt }} UTC</span>
            </div>
            <span class="order-total">{{ formatPrice(order.finalTotal) }}</span>
          </div>

          <div class="order-customer">
            <span>{{ order.fullName }}</span> · <span>{{ order.email }}</span> · <span>{{ order.deliveryLabel }}</span>
          </div>

          <ul class="order-items-ul">
            <li v-for="(item, idx) in order.items" :key="idx">
              <span>{{ item.productName }} × {{ item.quantity }}</span>
              <span>{{ formatPrice(item.lineTotal) }}</span>
            </li>
          </ul>

          <div v-if="order.promoCode" class="order-promo-note">
            Промокод: <strong>{{ order.promoCode }}</strong> (знижка −{{ formatPrice(order.discountAmount) }})
          </div>
        </article>
      </div>
    </div>
  </div>
</template>
