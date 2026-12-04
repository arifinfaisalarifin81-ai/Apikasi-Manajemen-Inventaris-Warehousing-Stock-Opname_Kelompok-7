<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({ chart: { type: Object, required: true } });
const cv = ref(null);
let raf = 0;
const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();

function draw(progress = 1) {
  const c = cv.value; if (!c) return;
  const cfg = props.chart, dpr = window.devicePixelRatio || 1, w = c.clientWidth, h = c.clientHeight;
  c.width = w * dpr; c.height = h * dpr;
  const g = c.getContext('2d'); g.scale(dpr, dpr); g.clearRect(0, 0, w, h);
  const muted = css('--muted'), border = css('--border'), colors = [css('--chart-a'), css('--chart-b'), '#ec4899', '#f59e0b'];
  const pad = { l: 40, r: 10, t: 14, b: 28 }, cw = w - pad.l - pad.r, ch = h - pad.t - pad.b;
  let max = 1; cfg.series.forEach((s) => s.data.forEach((v) => { if (v > max) max = v; }));
  max = Math.ceil((max * 1.15) / 10) * 10 || 10;
  g.font = '11px system-ui'; g.textBaseline = 'middle'; g.lineWidth = 1;
  for (let i = 0; i <= 4; i++) {
    const y = pad.t + ch - (ch * i) / 4;
    g.strokeStyle = border; g.beginPath(); g.moveTo(pad.l, y); g.lineTo(w - pad.r, y); g.stroke();
    g.fillStyle = muted; g.textAlign = 'right'; g.fillText(Math.round((max * i) / 4), pad.l - 8, y);
  }
  const n = cfg.labels.length, gw = cw / n, sn = cfg.series.length, bw = Math.min(26, (gw * 0.7) / sn);
  cfg.labels.forEach((lb, i) => { g.textAlign = 'center'; g.fillStyle = muted; g.fillText(lb, pad.l + gw * i + gw / 2, h - 10); });
  cfg.series.forEach((s, si) => {
    const col = colors[si % colors.length];
    s.data.forEach((v, i) => {
      const bh = (v / max) * ch * progress, x = pad.l + gw * i + gw / 2 - (bw * sn) / 2 + bw * si, y = pad.t + ch - bh;
      const gr = g.createLinearGradient(0, y, 0, y + bh); gr.addColorStop(0, col); gr.addColorStop(1, col + '55');
      g.fillStyle = gr; g.beginPath();
      if (g.roundRect) g.roundRect(x, y, bw - 3, Math.max(bh, 0), 6); else g.rect(x, y, bw - 3, bh);
      g.fill();
    });
  });
}
function animate() {
  cancelAnimationFrame(raf);
  const t0 = performance.now();
  const f = (ts) => { const p = Math.min((ts - t0) / 1100, 1); draw(1 - Math.pow(1 - p, 3)); if (p < 1) raf = requestAnimationFrame(f); };
  raf = requestAnimationFrame(f);
}
const redraw = () => draw(1);

onMounted(() => { animate(); window.addEventListener('resize', redraw); window.addEventListener('wms-theme', redraw); });
watch(() => props.chart, () => draw(1), { deep: true });
onBeforeUnmount(() => { cancelAnimationFrame(raf); window.removeEventListener('resize', redraw); window.removeEventListener('wms-theme', redraw); });
</script>

<template>
  <div v-fx class="card glow reveal in">
    <div class="flex between wrap">
      <h3><svg class="ic"><use href="#i-chart" /></svg> Pergerakan Barang 7 Hari</h3>
      <div class="legend" style="margin:0"><span><i style="background:var(--chart-a)"></i>Masuk</span><span><i style="background:var(--chart-b)"></i>Keluar</span></div>
    </div>
    <canvas ref="cv" class="chart"></canvas>
  </div>
</template>
