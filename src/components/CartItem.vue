<script setup>
defineProps({
  item: {
    type: Object,
    required: true
  }
})

const emit = defineEmits(['increment', 'decrement', 'remove'])
</script>

<template>
  <div class="cart-item">
    <div class="cart-item-info">
      <div class="cart-item-title">{{ item.title }}</div>
      <div class="cart-item-price">{{ item.price }} ₴ × {{ item.quantity }} шт.</div>
    </div>

    <div class="qty-controls">
      <button class="qty-btn" @click="emit('decrement', item.id)" aria-label="Зменшити">−</button>
      <span>{{ item.quantity }}</span>
      <button class="qty-btn" @click="emit('increment', item.id)" aria-label="Збільшити">+</button>
      <button class="remove-btn" @click="emit('remove', item.id)" title="Видалити">✕</button>
    </div>
  </div>
</template>