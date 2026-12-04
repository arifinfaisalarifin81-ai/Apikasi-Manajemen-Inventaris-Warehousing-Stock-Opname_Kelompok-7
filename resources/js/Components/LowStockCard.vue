<script setup>
defineProps({ low: { type: Array, default: () => [] } });
</script>

<template>
  <div v-fx class="card reveal in">
    <h3><svg class="ic" style="color:var(--warn)"><use href="#i-alert" /></svg> Stok Menipis</h3>
    <div v-for="s in low" :key="s.id" class="flex between" style="padding:10px 0;border-top:1px solid var(--border)">
      <div><b>{{ s.item }}</b><div class="muted small">{{ s.warehouse }} · min {{ s.min }}</div></div>
      <span class="qty" :class="{ red: s.quantity <= s.min / 2 }">{{ s.quantity }}</span>
    </div>
    <div v-if="!low.length" class="empty">Semua stok aman 🎉</div>
  </div>
</template>
