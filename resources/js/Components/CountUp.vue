<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({ value: { type: Number, default: 0 } });
const shown = ref(0);
let raf = 0;

function run(from, to) {
  cancelAnimationFrame(raf);
  const t0 = performance.now(), dur = 1100;
  const step = (ts) => {
    const p = Math.min((ts - t0) / dur, 1), e = 1 - Math.pow(1 - p, 4);
    shown.value = Math.round(from + (to - from) * e);
    if (p < 1) raf = requestAnimationFrame(step);
  };
  raf = requestAnimationFrame(step);
}
onMounted(() => run(0, props.value));
watch(() => props.value, (n, o) => run(o ?? 0, n));
onBeforeUnmount(() => cancelAnimationFrame(raf));
</script>

<template>{{ shown.toLocaleString('id-ID') }}</template>
