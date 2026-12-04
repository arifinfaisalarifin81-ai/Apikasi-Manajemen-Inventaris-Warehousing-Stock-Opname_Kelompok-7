<script setup>
import AppLayout from '../../Layouts/AppLayout.vue';
import StatGrid from '../../Components/StatGrid.vue';
import BarChart from '../../Components/BarChart.vue';
import LowStockCard from '../../Components/LowStockCard.vue';
import EmptyBox from '../../Components/EmptyBox.vue';
import { useLiveDashboard } from '../../lib/live';

const props = defineProps({
  warehouse: String, summary: Object, chart: Object, low: Array, incoming: Array, outgoing: Array, opname: Object, mine: Array,
});
const { summary, chart, loading, error, refresh } = useLiveDashboard(props.summary, props.chart);
const statusLabel = (s) => s.replace('_', ' ');
const statusClass = (s) => (s === 'dalam_perjalanan' ? 'b-cyan' : '');
</script>

<template>
  <AppLayout title="Dashboard Staff">
    <div class="banner reveal in">
      <div><div class="small" style="color:#4a5273">Gudang tugas Anda:</div><div class="who">{{ warehouse ?? 'Belum ditugaskan' }}</div></div>
      <div class="flex wrap">
        <a class="btn ok" href="/stock-ins/create"><svg class="ic"><use href="#i-in" /></svg> Barang Masuk</a>
        <a class="btn danger" href="/stock-outs/create"><svg class="ic"><use href="#i-out" /></svg> Barang Keluar</a>
        <a class="btn" href="/transfers/create"><svg class="ic"><use href="#i-shuffle" /></svg> Transfer</a>
        <button class="btn sec sm" :disabled="loading" @click="refresh">{{ loading ? 'Memuat…' : 'Muat ulang' }}</button>
      </div>
    </div>
    <div v-if="error" class="flash error">{{ error }}</div>

    <StatGrid :summary="summary" />

    <div class="grid g2 mt">
      <div v-fx class="card reveal in">
        <div class="panel-head"><svg class="ic"><use href="#i-truck" /></svg> Kiriman Menunggu Diterima <span class="count">{{ incoming.length }}</span></div>
        <div v-for="t in incoming" :key="t.id" class="task-item panel-line">
          <div><b>{{ t.code }}</b><div class="muted small">{{ t.sub }}</div></div>
          <a class="btn sm" :href="'/transfers/' + t.id">Terima</a>
        </div>
        <EmptyBox v-if="!incoming.length" text="Tidak ada kiriman masuk." />
      </div>

      <div class="grid" style="align-content:start">
        <div v-fx class="card reveal in">
          <div class="panel-head"><svg class="ic"><use href="#i-clip" /></svg> Tugas Opname</div>
          <div v-if="opname" class="center" style="padding:14px 0">
            <div><b>{{ opname.code }}</b> <span class="badge" :class="statusClass(opname.status)">{{ opname.status }}</span></div>
            <div class="muted small" style="margin:4px 0 14px">{{ opname.date }}</div>
            <a class="btn" :href="'/opnames/' + opname.id">{{ opname.editable ? 'Lanjutkan Hitung Fisik' : 'Lihat Status' }}</a>
          </div>
          <div v-else class="center" style="padding:22px 0 8px">
            <p style="margin-bottom:14px">Tidak ada opname berjalan.</p>
            <a class="btn sm" href="/opnames/create">Mulai Opname</a>
          </div>
        </div>
        <div v-fx class="card reveal in">
          <div class="panel-head"><svg class="ic"><use href="#i-shuffle" /></svg> Transfer Keluar Saya</div>
          <a v-for="t in outgoing" :key="t.id" :href="'/transfers/' + t.id" class="flex between" style="padding:6px 0">
            <span>{{ t.code }} {{ t.sub }}</span><span class="badge" :class="statusClass(t.status)">{{ statusLabel(t.status) }}</span>
          </a>
          <div v-if="!outgoing.length" class="muted small">Tidak ada.</div>
        </div>
      </div>
    </div>

    <div class="grid g-main mt">
      <BarChart :chart="chart" />
      <LowStockCard :low="low" />
    </div>

    <div class="card mt reveal in">
      <h3><svg class="ic"><use href="#i-activity" /></svg> Aktivitas Stok Saya</h3>
      <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th class="num-c">Jumlah</th></tr></thead>
        <tbody>
          <tr v-for="(m, i) in mine" :key="m.id" class="fade-in" :style="{ '--i': i }">
            <td class="muted">{{ m.time }}</td><td>{{ m.item }}</td><td><span class="badge b-info">{{ m.type }}</span></td><td class="num-c">{{ m.qty > 0 ? '+' : '' }}{{ m.qty }}</td>
          </tr>
          <tr v-if="!mine.length"><td colspan="4" class="empty">Belum ada aktivitas.</td></tr>
        </tbody>
      </table></div>
    </div>
  </AppLayout>
</template>
