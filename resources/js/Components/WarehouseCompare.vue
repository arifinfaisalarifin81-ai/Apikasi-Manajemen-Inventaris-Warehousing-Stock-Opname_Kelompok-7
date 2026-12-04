<script setup>
import { computed, onMounted, ref } from 'vue';
import CountUp from './CountUp.vue';

const props = defineProps({ warehouses: { type: Array, default: () => [] } });
const max = computed(() => Math.max(1, ...props.warehouses.map((w) => w.total)));
const grown = ref(false);                       // bar tumbuh saat halaman muncul
onMounted(() => setTimeout(() => { grown.value = true; }, 150));
</script>

<template>
  <div class="grid g2">
    <div v-for="(w, i) in warehouses" :key="w.id" v-fx class="card lift reveal in" :style="{ '--i': i }">
      <div class="wh-top">
        <div class="wh-name"><svg class="ic"><use href="#i-home" /></svg> {{ w.name }}</div>
        <span class="code-chip" :class="{ teal: i % 2 === 1 }">{{ w.code }}</span>
      </div>
      <div class="wh-num"><CountUp :value="w.total" /></div>
      <div class="bar-h" :class="{ teal: i % 2 === 1 }"><b :style="{ width: grown ? Math.round((w.total / max) * 100) + '%' : '0%' }"></b></div>
      <div class="wh-meta">
        <span>↓ Masuk 7h: <b>{{ w.in_week }}</b> &nbsp; ↑ Keluar 7h: <b>{{ w.out_week }}</b></span>
        <span>⚠ Menipis: <b>{{ w.low }}</b></span>
      </div>
    </div>
  </div>
</template>
