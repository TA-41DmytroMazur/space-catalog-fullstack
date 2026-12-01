<script setup>
import { formatPrice } from '@/utils/formatters'

defineProps({
  totalCount: {
    type: Number,
    required: true,
  },
  totalPrice: {
    type: Number,
    required: true,
  },
  ordersCount: {
    type: Number,
    default: 0,
  },
})

const emit = defineEmits(['go-to-cart', 'open-orders'])
</script>

<template>
  <header class="site-header">
    <div class="container nav-container">
      <div class="logo-group">
        <span class="logo">🚀 КосмоСвіт Store</span>
        <span class="logo-subtitle">Постери · 3D-моделі · Сувеніри · Астро-послуги</span>
      </div>

      <div class="header-actions">
        <button
          type="button"
          class="header-orders-btn"
          aria-label="Переглянути збережені замовлення з бази даних"
          @click="emit('open-orders')"
        >
          <span>📦 Замовлення</span>
          <span class="orders-badge">{{ ordersCount }}</span>
        </button>

        <button
          type="button"
          class="header-cart-btn"
          aria-label="Перейти до кошика"
          @click="emit('go-to-cart')"
        >
          <span>🛒 Кошик</span>
          <span class="cart-badge">{{ totalCount }}</span>
          <span class="header-total">{{ formatPrice(totalPrice) }}</span>
        </button>
      </div>
    </div>
  </header>
</template>
