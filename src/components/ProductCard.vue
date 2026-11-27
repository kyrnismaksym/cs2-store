<script setup>
defineProps({
  product: {
    type: Object,
    required: true
  }
})

const emit = defineEmits(['add-to-cart'])
</script>

<template>
  <article class="product-card">
    <div class="product-img-wrap">
      <img :src="product.image" :alt="product.title" />
      <span class="product-cat">{{ product.category }}</span>
    </div>

    <div class="product-body">
      <h3>{{ product.title }}</h3>
      <div class="product-footer">
        <span class="price">{{ product.price }} ₴</span>
        <button class="btn" @click="emit('add-to-cart', product)">
          У кошик
        </button>
      </div>
    </div>
  </article>
</template>