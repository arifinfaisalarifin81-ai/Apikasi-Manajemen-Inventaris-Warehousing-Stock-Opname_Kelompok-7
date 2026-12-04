<script setup>
import AppLayout from '../../Layouts/AppLayout.vue';
import StatGrid from '../../Components/StatGrid.vue';
import BarChart from '../../Components/BarChart.vue';
import LowStockCard from '../../Components/LowStockCard.vue';
import WarehouseCompare from '../../Components/WarehouseCompare.vue';
import CountUp from '../../Components/CountUp.vue';
import { useLiveDashboard } from '../../lib/live';

const props = defineProps({
  summary: Object, chart: Object, warehouses: Array, low: Array, logs: Array, users: Number, pending: Number,
});
const { summary, chart, error } = useLiveDashboard(props.summary, props.chart);
</script>

<template>
  <AppLayout title="Dashboard Admin">
    <div v-if="error" class="flash error">{{ error }}</div>

    <StatGrid :summary="summary" />

    <div class="grid g4 mt">
      <div v-fx class="card lift tilt reveal in stat tone-blue"><div class="ico"><svg class="ic"><use href="#i-users" /></svg></div><div><div class="num"><CountUp :value="users" /></div><div class="lbl">Pengguna</div></div></div>
      <div v-fx class="card lift tilt reveal in stat tone-warn"><div class="ico"><svg class="ic"><use href="#i-alert" /></svg></div><div><div class="num"><CountUp :value="summary.low" /></div><div class="lbl">Stok Menipis</div></div></div>
      <div v-fx class="card lift tilt reveal in stat tone-mag"><div class="ico"><svg class="ic"><use href="#i-clip" /></svg></div><div><div class="num"><CountUp :value="pending" /></div><div class="lbl">Menunggu Persetujuan</div></div></div>
      <div class="card lift reveal in flex" style="justify-content:center"><a class="btn navy" href="/transfers/create"><svg class="ic"><use href="#i-shuffle" /></svg> Transfer Baru</a></div>
    </div>

    <div class="mt"><WarehouseCompare :warehouses="warehouses" /></div>

    <div class="grid g-main mt">
      <BarChart :chart="chart" />
      <LowStockCard :low="low" />
    </div>

    <div class="card mt reveal in">
      <h3><svg class="ic"><use href="#i-activity" /></svg> Aktivitas Terbaru</h3>
      <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th></tr></thead>
        <tbody>
          <tr v-for="(l, i) in logs" :key="l.id" class="fade-in" :style="{ '--i': i }">
            <td class="muted">{{ l.time }}</td><td>{{ l.user }}</td><td><span class="badge b-info">{{ l.action }}</span></td><td>{{ l.description }}</td>
          </tr>
          <tr v-if="!logs.length"><td colspan="4" class="empty">Belum ada aktivitas.</td></tr>
        </tbody>
      </table></div>
    </div>
  </AppLayout>
</template>