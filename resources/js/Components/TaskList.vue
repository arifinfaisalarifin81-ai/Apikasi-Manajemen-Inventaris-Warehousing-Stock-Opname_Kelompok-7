<script setup>
// Kartu tugas bergaya Kepala Gudang: ubin ikon pastel + judul (jumlah) + daftar + tombol aksi.
defineProps({
  title: String, icon: String, tile: { type: String, default: 'orange' },
  items: { type: Array, default: () => [] }, base: String,
  action: { type: String, default: 'Periksa' }, soft: { type: Boolean, default: false },
  empty: { type: String, default: 'Tidak ada data.' },
});
</script>

<template>
  <div v-fx class="card task reveal in">
    <div class="tile" :class="'tile-' + tile"><svg class="ic"><use :href="'#i-' + icon" /></svg></div>
    <div class="task-body">
      <h3>{{ title }} ({{ items.length }})</h3>
      <div v-for="t in items" :key="t.id" class="task-item">
        <div><b>{{ t.code }}</b><div class="muted">{{ t.sub }}</div></div>
        <a :href="base + t.id" class="btn" :class="soft ? 'soft' : 'navy'">{{ action }}</a>
      </div>
      <div v-if="!items.length" class="task-empty">{{ empty }}</div>
    </div>
  </div>
</template>
