<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import ProductCard from './components/ProductCard.vue'
import CartItem from './components/CartItem.vue'

const products = ref([])
const isLoading = ref(true)
const catalogError = ref('')

const selectedCategory = ref('Всі')
const searchQuery = ref('')
const sortBy = ref('default')

const savedCart = localStorage.getItem('m0r1an_cs2_cart')
const cart = ref(savedCart ? JSON.parse(savedCart) : [])

const promoInput = ref('')
const discountPercent = ref(0)
const promoMessage = ref('')

const customerName = ref('')
const customerContact = ref('')
const formError = ref('')
const orderSuccess = ref(false)

onMounted(async () => {
  try {
    const apiUrl = import.meta.env.VITE_API_URL || '/api/products.php'
    const response = await fetch(apiUrl)
    if (!response.ok) {
      throw new Error(`Catalog API returned HTTP ${response.status}`)
    }

    const catalog = await response.json()
    if (!Array.isArray(catalog)) {
      throw new Error('Catalog API response must be an array')
    }

    products.value = catalog
  } catch (error) {
    console.error('Помилка завантаження каталогу:', error)
    catalogError.value = 'Не вдалося завантажити каталог. Перевірте, чи запущено PHP API.'
  } finally {
    isLoading.value = false
  }
})

watch(
  cart,
  (newCart) => {
    localStorage.setItem('m0r1an_cs2_cart', JSON.stringify(newCart))
  },
  { deep: true }
)

const categories = ['Всі', 'Скіни', 'Девайси', 'Коучинг']

const filteredProducts = computed(() => {
  let list = products.value.filter((item) => {
    const matchesCategory =
      selectedCategory.value === 'Всі' || item.category === selectedCategory.value
    const matchesSearch = item.title
      .toLowerCase()
      .includes(searchQuery.value.trim().toLowerCase())
    return matchesCategory && matchesSearch
  })

  if (sortBy.value === 'price-asc') {
    list = [...list].sort((a, b) => a.price - b.price)
  } else if (sortBy.value === 'price-desc') {
    list = [...list].sort((a, b) => b.price - a.price)
  }

  return list
})

const totalItemsCount = computed(() =>
  cart.value.reduce((sum, item) => sum + item.quantity, 0)
)

const subtotalPrice = computed(() =>
  cart.value.reduce((sum, item) => sum + item.price * item.quantity, 0)
)

const discountAmount = computed(() =>
  Math.round((subtotalPrice.value * discountPercent.value) / 100)
)

const finalTotalPrice = computed(() => subtotalPrice.value - discountAmount.value)

function addToCart(product) {
  orderSuccess.value = false
  const existing = cart.value.find((item) => item.id === product.id)
  if (existing) {
    existing.quantity += 1
  } else {
    cart.value.push({ ...product, quantity: 1 })
  }
}

function incrementQty(id) {
  const item = cart.value.find((i) => i.id === id)
  if (item) item.quantity += 1
}

function decrementQty(id) {
  const index = cart.value.findIndex((i) => i.id === id)
  if (index === -1) return
  if (cart.value[index].quantity > 1) {
    cart.value[index].quantity -= 1
  } else {
    cart.value.splice(index, 1)
  }
}

function removeFromCart(id) {
  cart.value = cart.value.filter((item) => item.id !== id)
}

function resetFilters() {
  selectedCategory.value = 'Всі'
  searchQuery.value = ''
  sortBy.value = 'default'
}

function applyPromo() {
  if (promoInput.value.trim().toUpperCase() === 'M0R1AN10') {
    discountPercent.value = 10
    promoMessage.value = 'Промокод M0R1AN10 застосовано (−10%)'
  } else {
    discountPercent.value = 0
    promoMessage.value = 'Невірний промокод (спробуйте M0R1AN10)'
  }
}

function submitOrder() {
  formError.value = ''
  if (customerName.value.trim().length < 2) {
    formError.value = 'Введіть ваш нікнейм або імʼя (мінімум 2 символи).'
    return
  }
  if (customerContact.value.trim().length < 5) {
    formError.value = 'Вкажіть коректний Steam Trade URL або Discord.'
    return
  }

  cart.value = []
  discountPercent.value = 0
  promoInput.value = ''
  promoMessage.value = ''
  customerName.value = ''
  customerContact.value = ''
  orderSuccess.value = true
}
</script>

<template>
  <header class="site-header">
    <div class="container header-inner">
      <a href="#" class="logo">M0r1an<span>.STORE</span></a>

      <div class="cart-badge-btn">
        <span>Кошик</span>
        <span class="cart-count">{{ totalItemsCount }}</span>
      </div>
    </div>
  </header>

  <main class="container">
    <section class="hero-top">
      <h1>CS2 Маркет скінів, девайсів та коучингу</h1>
      <p>Реактивний каталог на Vue 3 • Промокод на знижку 10%: <strong>M0R1AN10</strong></p>
    </section>

    <section class="controls-bar">
      <div class="category-tabs">
        <button
          v-for="cat in categories"
          :key="cat"
          class="cat-btn"
          :class="{ active: selectedCategory === cat }"
          @click="selectedCategory = cat"
        >
          {{ cat }}
        </button>
      </div>

      <div class="search-sort">
        <input
          v-model="searchQuery"
          type="text"
          class="input-dark"
          placeholder="Пошук за назвою..."
        />
        <select v-model="sortBy" class="input-dark">
          <option value="default">За замовчуванням</option>
          <option value="price-asc">Спочатку дешевші</option>
          <option value="price-desc">Спочатку дорожчі</option>
        </select>
      </div>
    </section>

    <div class="shop-layout">
      <section>
        <div v-if="isLoading" class="empty-state">Завантаження каталогу...</div>

        <div v-else-if="catalogError" class="empty-state" role="alert">
          {{ catalogError }}
        </div>

        <div v-else-if="filteredProducts.length === 0" class="empty-state">
          <p style="margin-bottom: 12px;">Нічого не знайдено за вашим запитом.</p>
          <button class="btn btn-outline" @click="resetFilters">Скинути фільтри</button>
        </div>

        <div v-else class="products-grid">
          <ProductCard
            v-for="product in filteredProducts"
            :key="product.id"
            :product="product"
            @add-to-cart="addToCart"
          />
        </div>
      </section>

      <aside class="cart-panel">
        <h2>Ваш кошик ({{ totalItemsCount }})</h2>

        <div v-if="cart.length === 0" class="empty-state">
          <p>Кошик порожній. Додайте скіни, девайси або тренування з каталогу.</p>
          <div v-if="orderSuccess" class="success-box">
            Замовлення успішно оформлено! Ми звʼяжемося з вами найближчим часом.
          </div>
        </div>

        <div v-else>
          <div class="cart-items-list">
            <CartItem
              v-for="item in cart"
              :key="item.id"
              :item="item"
              @increment="incrementQty"
              @decrement="decrementQty"
              @remove="removeFromCart"
            />
          </div>

          <div class="promo-row">
            <input
              v-model="promoInput"
              type="text"
              class="input-dark"
              placeholder="Промокод (M0R1AN10)"
            />
            <button class="btn btn-outline" @click="applyPromo">ОК</button>
          </div>
          <p v-if="promoMessage" style="font-size: 0.82rem; color: #f97316; margin-bottom: 10px;">
            {{ promoMessage }}
          </p>

          <div class="cart-summary">
            <div class="summary-row">
              <span>Сума без знижки:</span>
              <span>{{ subtotalPrice }} ₴</span>
            </div>
            <div v-if="discountAmount > 0" class="summary-row" style="color: #22c55e;">
              <span>Знижка ({{ discountPercent }}%):</span>
              <span>−{{ discountAmount }} ₴</span>
            </div>
            <div class="summary-total">
              <span>Разом:</span>
              <span>{{ finalTotalPrice }} ₴</span>
            </div>
          </div>

          <form class="checkout-form" @submit.prevent="submitOrder">
            <input
              v-model="customerName"
              type="text"
              class="input-dark"
              placeholder="Ваш нікнейм / імʼя"
            />
            <input
              v-model="customerContact"
              type="text"
              class="input-dark"
              placeholder="Steam Trade URL або Discord"
            />
            <p v-if="formError" class="error-text">{{ formError }}</p>
            <button type="submit" class="btn">Оформити замовлення</button>
          </form>
        </div>
      </aside>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">
      © 2026 M0r1an.STORE — Каталог з кошиком на Vue.js 3
    </div>
  </footer>
</template>