<script setup>
import AppLayout from '../../Layouts/AppLayout.vue';
import StatGrid from '../../Components/StatGrid.vue';
import BarChart from '../../Components/BarChart.vue';
import LowStockCard from '../../Components/LowStockCard.vue';
import WarehouseCompare from '../../Components/WarehouseCompare.vue';
import TaskList from '../../Components/TaskList.vue';
import { useLiveDashboard } from '../../lib/live';

const props = defineProps({
  summary: Object, chart: Object, warehouses: Array, low: Array, opnames: Array, transfers: Array,
  transit: Array, discrepancy: Number, logs: Array,
});
const { summary, chart, loading, error, refresh } = useLiveDashboard(props.summary, props.chart);
</script>

<template>
  <AppLayout title="Dashboard Kepala Gudang">
    <div class="sub-row">
      <p style="font-size:1.15rem">Pantau kedua gudang; keputusan persetujuan ada di tangan Anda.</p>
      <button class="btn sec" :disabled="loading" @click="refresh"><svg class="ic"><use href="#i-refresh" /></svg> {{ loading ? 'Memuat…' : 'Muat ulang' }}</button>
    </div>
    <div v-if="error" class="flash error">{{ error }}</div>

    <StatGrid :summary="summary" />
    <div class="mt"><WarehouseCompare :warehouses="warehouses" /></div>

    <div class="grid g-32 mt">
      <TaskList title="Transfer Menunggu Persetujuan" icon="checkc" tile="orange" :items="transfers" base="/transfers/" empty="Tidak ada permintaan transfer." />
      <TaskList title="Opname Menunggu Persetujuan" icon="file" tile="yellow" :items="opnames" base="/opnames/" empty="Tidak ada opname untuk diperiksa." />
    </div>

    <div class="grid g-32 mt">
      <BarChart :chart="chart" />
      <div class="grid" style="align-content:start">
        <TaskList title="Dalam Perjalanan" icon="truck" tile="blue" :items="transit" base="/transfers/" action="Lihat" soft empty="Tidak ada kiriman aktif." />
        <div class="small muted" style="padding:0 6px">Transfer dengan selisih penerimaan: <b>{{ discrepancy }}</b></div>
        <LowStockCard :low="low" />
      </div>
    </div>

    <div class="card mt reveal in">
      <h3><svg class="ic"><use href="#i-activity" /></svg> Aktivitas Staff Terbaru</h3>
      <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Keterangan</th></tr></thead>
        <tbody><tr v-for="(l, i) in logs" :key="l.id" class="fade-in" :style="{ '--i': i }"><td class="muted">{{ l.time }}</td><td>{{ l.user }}</td><td>{{ l.description }}</td></tr></tbody>
      </table></div>
    </div>
  </AppLayout>
</template>
