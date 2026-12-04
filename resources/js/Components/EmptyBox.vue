<script setup>
// Ilustrasi garis "kotak kosong" untuk keadaan tanpa data
defineProps({ text: { type: String, default: 'Tidak ada data.' } });
</script>

<template>
  <div class="empty-box">
    <svg viewBox="0 0 160 120" fill="none">
      <path d="M22 78c-8-22 10-52 40-56 14-2 22 6 38 4 26-3 52 14 48 40-3 22-22 34-50 32-22-1-30 8-50 4-14-3-22-10-26-24z" fill="currentColor" opacity=".10" />
      <circle cx="132" cy="30" r="5" fill="currentColor" opacity=".18" />
      <rect x="40" y="46" width="80" height="50" rx="6" stroke="currentColor" stroke-width="2" opacity=".55" />
      <path d="M40 58h80" stroke="currentColor" stroke-width="2" opacity=".55" />
      <rect x="70" y="46" width="20" height="14" fill="currentColor" opacity=".25" />
      <path d="M92 78h18M92 85h12" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".4" />
    </svg>
    <div>{{ text }}</div>
  </div>
</template>
