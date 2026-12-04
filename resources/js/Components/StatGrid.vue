<script setup>
import CountUp from './CountUp.vue';

defineProps({ summary: { type: Object, required: true } });
const cards = [
  ['Jenis Barang', 'items', 'package', ''],
  ['Total Stok', 'total_stock', 'layers', 'tone-blue'],
  ['Masuk Hari Ini', 'in_today', 'in', 'tone-ok'],
  ['Keluar Hari Ini', 'out_today', 'out', 'tone-coral'],
];
</script>

<template>
  <div class="grid g4">
    <div v-for="(c, i) in cards" :key="c[1]" v-fx class="card lift tilt reveal in stat" :class="c[3]" :style="{ '--i': i }">
      <div class="ico"><svg class="ic"><use :href="'#i-' + c[2]" /></svg></div>
      <div><div class="num"><CountUp :value="summary[c[1]]" /></div><div class="lbl">{{ c[0] }}</div></div>
    </div>
  </div>
</template>
