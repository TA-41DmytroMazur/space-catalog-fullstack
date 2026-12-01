<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import SiteHeader from '@/components/SiteHeader.vue'
import ProductCard from '@/components/ProductCard.vue'
import CartItem from '@/components/CartItem.vue'
import CheckoutModal from '@/components/CheckoutModal.vue'
import OrdersModal from '@/components/OrdersModal.vue'
import {
  fetchHealth,
  fetchProducts,
  getApiBaseUrl,
  validatePromoCode,
} from '@/api/client'
import { formatPrice, resolveAsset } from '@/utils/formatters'

const CART_STORAGE_KEY = 'cosmosvit_cart_v2'

function loadCartFromStorage() {
  try {
    const raw = localStorage.getItem(CART_STORAGE_KEY)
    if (!raw) return []
    const parsed = JSON.parse(raw)
    if (!Array.isArray(parsed)) return []

    return parsed.filter(
      (item) =>
        item &&
        (typeof item.id === 'number' || typeof item.id === 'string') &&
        typeof item.name === 'string' &&
        Number.isFinite(Number(item.price)) &&
        Number.isInteger(item.quantity) &&
        item.quantity > 0,
    )
  } catch {
    return []
  }
}

const products = ref([])
const apiCategories = ref([])
const totalCatalogCount = ref(0)
const backendSource = ref('')
const ordersCount = ref(0)

const isLoading = ref(true)
const isRefreshing = ref(false)
const hasLoadedOnce = ref(false)
const loadError = ref('')

const searchQuery = ref('')
const selectedCategory = ref('Усі')
const sortBy = ref('default')

const cart = ref(loadCartFromStorage())
const cartSectionRef = ref(null)

const promoInput = ref('')
const activePromo = ref(null)
const isValidatingPromo = ref(false)
const promoFeedback = ref({ text: '', status: '' })

const isCheckoutOpen = ref(false)
const isOrdersOpen = ref(false)

let activeCatalogController = null
let searchDebounceTimer = null

watch(
  cart,
  (updatedCart) => {
    try {
      localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(updatedCart))
    } catch (error) {
      console.error('Failed to persist cart:', error)
    }
  },
  { deep: true },
)

const categories = computed(() => [
  { name: 'Усі', count: totalCatalogCount.value },
  ...apiCategories.value.map((cat) => ({
    name: cat.name,
    count: cat.count,
  })),
])

const cartQuantityMap = computed(() => {
  const map = new Map()
  for (const item of cart.value) {
    map.set(item.id, item.quantity)
  }
  return map
})

const cartTotalCount = computed(() =>
  cart.value.reduce((sum, item) => sum + item.quantity, 0),
)

const cartSubtotal = computed(() =>
  cart.value.reduce((sum, item) => sum + item.price * item.quantity, 0),
)

const activePromoCode = computed(() => activePromo.value?.code || '')

const discountRate = computed(() => activePromo.value?.discountRate || 0)

const discountAmount = computed(() =>
  Math.round(cartSubtotal.value * discountRate.value),
)

const finalTotal = computed(() =>
  Math.max(0, cartSubtotal.value - discountAmount.value),
)

function addToCart(product) {
  const existing = cart.value.find((item) => item.id === product.id)
  if (existing) {
    existing.quantity += 1
    return
  }

  cart.value.push({
    id: product.id,
    slug: product.slug,
    name: product.name,
    price: product.price,
    image: product.image,
    category: product.category,
    quantity: 1,
  })
}

function incrementCartItem(id) {
  const target = cart.value.find((item) => item.id === id)
  if (target) {
    target.quantity += 1
  }
}

function decrementCartItem(id) {
  const target = cart.value.find((item) => item.id === id)
  if (!target) return

  if (target.quantity > 1) {
    target.quantity -= 1
  } else {
    removeCartItem(id)
  }
}

function removeCartItem(id) {
  cart.value = cart.value.filter((item) => item.id !== id)
}

function resetPromo() {
  promoInput.value = ''
  activePromo.value = null
  promoFeedback.value = { text: '', status: '' }
}

function clearCart() {
  cart.value = []
  resetPromo()
}

async function applyPromoCode() {
  const code = promoInput.value.trim().toUpperCase()
  if (!code) {
    promoFeedback.value = {
      text: 'Введіть промокод (наприклад, COSMOS10).',
      status: 'error',
    }
    return
  }

  isValidatingPromo.value = true
  try {
    const response = await validatePromoCode(code)
    activePromo.value = response.data
    promoFeedback.value = {
      text: response.message || `Промокод ${response.data.code} активовано!`,
      status: 'success',
    }
  } catch (error) {
    activePromo.value = null
    promoFeedback.value = {
      text: error.message || `Промокод «${code}» не знайдено.`,
      status: 'error',
    }
  } finally {
    isValidatingPromo.value = false
  }
}

async function refreshHealth() {
  try {
    const health = await fetchHealth()
    ordersCount.value = health?.stats?.orders ?? 0
    if (health?.phpVersion && health?.database?.engine) {
      backendSource.value = `PHP ${health.phpVersion} + ${health.database.engine}`
    }
  } catch {
    // Health error is already reflected by loadCatalog error state
  }
}

function handleOrderCompleted() {
  clearCart()
  ordersCount.value += 1
  refreshHealth()
}

function scrollToCart() {
  cartSectionRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function resetFilters() {
  searchQuery.value = ''
  selectedCategory.value = 'Усі'
  sortBy.value = 'default'
}

async function loadCatalog() {
  if (activeCatalogController) {
    activeCatalogController.abort()
  }
  const controller = new AbortController()
  activeCatalogController = controller

  if (!hasLoadedOnce.value) {
    isLoading.value = true
  } else {
    isRefreshing.value = true
  }
  loadError.value = ''

  try {
    const payload = await fetchProducts(
      {
        category: selectedCategory.value,
        search: searchQuery.value,
        sort: sortBy.value,
      },
      { signal: controller.signal },
    )

    products.value = Array.isArray(payload.data) ? payload.data : []
    if (payload.meta) {
      totalCatalogCount.value = payload.meta.total ?? products.value.length
      if (Array.isArray(payload.meta.categories)) {
        apiCategories.value = payload.meta.categories
      }
      if (payload.meta.source && !backendSource.value) {
        backendSource.value = payload.meta.source
      }
    }
    hasLoadedOnce.value = true
  } catch (error) {
    if (error?.name === 'AbortError') {
      return
    }
    loadError.value =
      error.message ||
      'Не вдалося завантажити каталог із PHP-бекенду. Спробуйте оновити сторінку.'
    console.error('Catalog API error:', error)
  } finally {
    if (activeCatalogController === controller) {
      isLoading.value = false
      isRefreshing.value = false
    }
  }
}

watch([selectedCategory, sortBy], () => {
  loadCatalog()
})

watch(searchQuery, () => {
  clearTimeout(searchDebounceTimer)
  searchDebounceTimer = setTimeout(() => {
    loadCatalog()
  }, 220)
})

onMounted(() => {
  loadCatalog()
  refreshHealth()
})

onBeforeUnmount(() => {
  clearTimeout(searchDebounceTimer)
  if (activeCatalogController) {
    activeCatalogController.abort()
  }
})
</script>

<template>
  <SiteHeader
    :total-count="cartTotalCount"
    :total-price="finalTotal"
    :orders-count="ordersCount"
    @go-to-cart="scrollToCart"
    @open-orders="isOrdersOpen = true"
  />

  <main class="container shop-main">
    <section class="hero-banner">
      <div class="hero-text">
        <div class="hero-badges">
          <span class="hero-kicker">Космічний каталог · Vue 3 + PHP API</span>
          <span
            v-if="!loadError && backendSource"
            class="api-status-pill api-status-ok"
            :title="`Джерело даних: ${getApiBaseUrl()}/products`"
          >
            ● {{ backendSource }} · {{ totalCatalogCount }} поз. у БД
          </span>
          <span v-else-if="loadError" class="api-status-pill api-status-err">
            ● PHP API недоступний
          </span>
        </div>

        <h1>Космічні постери, 3D-моделі, сувеніри та астро-послуги</h1>
        <p>
          Повноцінний full-stack проєкт «КосмоСвіт»: каталог товарів і послуг, фільтрація,
          промокоди та збереження замовлень працюють через REST API на PHP 8 та базу даних SQLite.
        </p>
      </div>
      <div class="hero-image">
        <img :src="resolveAsset('images/hero.jpg')" alt="Вид на нічну Землю з космосу" />
      </div>
    </section>

    <div class="shop-layout">
      <div class="catalog-column">
        <section class="controls-panel" aria-label="Пошук та фільтрація каталогу">
          <div class="controls-top">
            <div class="search-box">
              <input
                v-model.trim="searchQuery"
                type="search"
                class="search-input"
                placeholder="Пошук у БД за назвою, описом або артикулом (Марс, Сатурн, телескоп)..."
                aria-label="Пошук товару в базі даних"
              />
              <button
                v-if="searchQuery"
                type="button"
                class="search-clear-btn"
                aria-label="Очистити пошук"
                @click="searchQuery = ''"
              >
                ✕
              </button>
            </div>

            <select v-model="sortBy" class="sort-select" aria-label="Сортування каталогу">
              <option value="default">За замовчуванням</option>
              <option value="price-asc">Ціна: спочатку дешевші</option>
              <option value="price-desc">Ціна: спочатку дорожчі</option>
              <option value="rating-desc">Спочатку найвищий рейтинг</option>
            </select>
          </div>

          <div class="controls-bottom">
            <div class="category-pills" role="tablist" aria-label="Фільтр за категорією">
              <button
                v-for="cat in categories"
                :key="cat.name"
                type="button"
                class="category-pill"
                :class="{ active: selectedCategory === cat.name }"
                @click="selectedCategory = cat.name"
              >
                {{ cat.name }} ({{ cat.count }})
              </button>
            </div>

            <span v-if="!isLoading && !loadError" class="results-meta" aria-live="polite">
              <template v-if="isRefreshing">Оновлення з PHP API...</template>
              <template v-else>
                Знайдено: {{ products.length }} з {{ totalCatalogCount }}
              </template>
            </span>
          </div>
        </section>

        <div v-if="isLoading" class="empty-state" aria-busy="true">
          <div class="empty-icon">🛰️</div>
          <h3>Завантажуємо каталог із PHP API...</h3>
          <p>Виконується GET-запит до {{ getApiBaseUrl() }}/products (SQLite).</p>
        </div>

        <div v-else-if="loadError" class="empty-state">
          <div class="empty-icon">⚠️</div>
          <h3>Помилка підключення до бекенду</h3>
          <p>{{ loadError }}</p>
          <code class="error-hint-cmd">php -S 127.0.0.1:8000 -t backend/public backend/public/index.php</code>
          <button type="button" class="btn" @click="loadCatalog">Спробувати ще раз</button>
        </div>

        <div v-else-if="products.length === 0" class="empty-state">
          <div class="empty-icon">🔭</div>
          <h3>Нічого не знайдено</h3>
          <p>
            За запитом
            <strong v-if="searchQuery">«{{ searchQuery }}»</strong>
            <span v-if="searchQuery && selectedCategory !== 'Усі'"> у категорії </span>
            <strong v-if="selectedCategory !== 'Усі'">«{{ selectedCategory }}»</strong>
            у базі даних товарів не знайдено. Спробуйте змінити умови пошуку.
          </p>
          <button type="button" class="btn" @click="resetFilters">Скинути фільтри</button>
        </div>

        <section
          v-else
          class="catalog-grid"
          :class="{ 'is-refreshing': isRefreshing }"
          :aria-busy="isRefreshing"
        >
          <ProductCard
            v-for="product in products"
            :key="product.id"
            :product="product"
            :cart-quantity="cartQuantityMap.get(product.id) || 0"
            @add-to-cart="addToCart"
          />
        </section>
      </div>

      <aside id="cart-section" ref="cartSectionRef" class="cart-panel" aria-label="Кошик">
        <div class="cart-header">
          <h2>🛒 Кошик ({{ cartTotalCount }})</h2>
          <button
            v-if="cart.length > 0"
            type="button"
            class="cart-clear-link"
            @click="clearCart"
          >
            Очистити все
          </button>
        </div>

        <div v-if="cart.length === 0" class="empty-state cart-empty">
          <div class="empty-icon">🛸</div>
          <h3>Кошик порожній</h3>
          <p>Оберіть постери, 3D-моделі, сувеніри чи астро-послуги з каталогу ліворуч.</p>
        </div>

        <template v-else>
          <div class="cart-items-list">
            <CartItem
              v-for="item in cart"
              :key="item.id"
              :item="item"
              @increment="incrementCartItem"
              @decrement="decrementCartItem"
              @remove="removeCartItem"
            />
          </div>

          <form class="promo-box" @submit.prevent="applyPromoCode">
            <label for="promo-code-input" class="promo-label">Промокод (перевірка через PHP API)</label>
            <div class="promo-row">
              <input
                id="promo-code-input"
                v-model="promoInput"
                type="text"
                class="promo-input"
                placeholder="Наприклад: COSMOS10"
                :disabled="isValidatingPromo"
              />
              <button type="submit" class="btn btn-secondary" :disabled="isValidatingPromo">
                {{ isValidatingPromo ? '...' : 'Застосувати' }}
              </button>
            </div>
            <p class="promo-hint">
              Коди в БД: <strong>COSMOS10</strong> (−10%), <strong>ASTRO15</strong> (−15%),
              <strong>MARS20</strong> (−20%)
            </p>
            <div
              v-if="promoFeedback.text"
              class="promo-feedback"
              :class="promoFeedback.status"
              aria-live="polite"
            >
              {{ promoFeedback.text }}
              <button
                v-if="activePromoCode"
                type="button"
                class="cart-clear-link"
                style="margin-left: 8px; color: inherit;"
                @click="resetPromo"
              >
                Скинути
              </button>
            </div>
          </form>

          <div class="cart-summary">
            <div class="summary-row">
              <span>Товарів ({{ cartTotalCount }} шт.):</span>
              <span>{{ formatPrice(cartSubtotal) }}</span>
            </div>
            <div v-if="discountAmount > 0" class="summary-row discount">
              <span>Знижка ({{ activePromoCode }}):</span>
              <span>−{{ formatPrice(discountAmount) }}</span>
            </div>
            <div class="summary-row total">
              <span>Разом до сплати:</span>
              <span>{{ formatPrice(finalTotal) }}</span>
            </div>
          </div>

          <button
            type="button"
            class="btn btn-block"
            @click="isCheckoutOpen = true"
          >
            Оформити замовлення →
          </button>
        </template>
      </aside>
    </div>
  </main>

  <CheckoutModal
    :is-open="isCheckoutOpen"
    :items="cart"
    :total-count="cartTotalCount"
    :subtotal="cartSubtotal"
    :discount-amount="discountAmount"
    :final-total="finalTotal"
    :promo-code="activePromoCode"
    @close="isCheckoutOpen = false"
    @order-completed="handleOrderCompleted"
  />

  <OrdersModal
    :is-open="isOrdersOpen"
    @close="isOrdersOpen = false"
  />

  <footer>
    <div class="container">
      <p>© 2026 КосмоСвіт Store. Комплексний проєкт: Vue 3 + Vite + PHP 8 REST API + SQLite.</p>
    </div>
  </footer>
</template>
