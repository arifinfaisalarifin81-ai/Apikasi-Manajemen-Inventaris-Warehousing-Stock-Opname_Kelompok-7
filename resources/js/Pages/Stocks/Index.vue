<script setup>
import { onMounted, reactive, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import { api } from '../../lib/api';

// Halaman SPA: data dimuat dari REST API (GET /api/v1/stocks) dengan Fetch + async/await,
// seluruh data stok ditampilkan dalam satu halaman tanpa paginasi.
const props = defineProps({ isStaff: Boolean, warehouses: Array, categories: Array });

const filters = reactive({ q: '', warehouse_id: '', category_id: '', low: false });
const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const error = ref('');
let timer;

async function load() {
  loading.value = true; error.value = '';
  try {
    const res = await api('/stocks', { ...filters, per_page: 10000 });
    rows.value = res.data;
    total.value = res.meta?.total ?? res.data.length;
  } catch (e) {
    error.value = e.message;
  } finally {
    loading.value = false;
  }
}
function onFilter() { clearTimeout(timer); timer = setTimeout(() => load(), 300); }  // debounce pencarian

onMounted(() => load());
</script>

<template>
  <AppLayout title="Stok Gudang">
    <div v-fx class="card glow reveal in">
      <div class="filters">
        <div><label>Cari barang</label><input v-model="filters.q" type="text" maxlength="60" placeholder="Kode / nama" @input="onFilter" /></div>
        <div v-if="!props.isStaff">
          <label>Gudang</label>
          <select v-model="filters.warehouse_id" @change="onFilter"><option value="">Semua</option><option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option></select>
        </div>
        <div>
          <label>Kategori</label>
          <select v-model="filters.category_id" @change="onFilter"><option value="">Semua</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
        </div>
        <div class="f-btn"><label class="check"><input v-model="filters.low" type="checkbox" @change="onFilter" /> Stok menipis / kosong saja</label></div>
      </div>

      <div v-if="error" class="flash error"><svg class="ic"><use href="#i-alert" /></svg>{{ error }}</div>

      <div class="table-wrap"><table>
        <thead><tr><th>Kode</th><th>Barang</th><th>Kategori</th><th>Gudang</th><th>Lokasi</th><th class="num-c">Stok</th><th class="num-c">Min</th><th>Status</th></tr></thead>
        <tbody :style="{ opacity: loading ? 0.5 : 1, transition: 'opacity .2s' }">
          <tr v-for="(s, i) in rows" :key="s.id" class="fade-in" :style="{ '--i': i }">
            <td>{{ s.item.code }}</td><td><b>{{ s.item.name }}</b></td><td>{{ s.item.category }}</td><td>{{ s.warehouse.name }}</td><td>{{ s.location ?? '—' }}</td>
            <td class="num-c"><b>{{ s.quantity.toLocaleString('id-ID') }}</b> {{ s.item.unit }}</td><td class="num-c">{{ s.item.min_stock }}</td>
            <td>
              <span
                v-if="s.quantity <= 0"
                class="badge"
                style="background: rgba(239, 68, 68, 0.15); color: #f87171; border-color: rgba(239, 68, 68, 0.3);"
              >
                Kosong
              </span>
              <span v-else-if="s.low" class="badge b-warn">Menipis</span>
              <span v-else class="badge b-ok">Aman</span>
            </td>
          </tr>
          <tr v-if="!rows.length && !loading"><td colspan="8" class="empty">Tidak ada data stok.</td></tr>
        </tbody>
      </table></div>

      <p class="muted small mt">Total {{ total }} baris stok.</p>
    </div>
  </AppLayout>
</template>