import { onBeforeUnmount, ref } from 'vue';
import { api } from './api';

/**
 * Memuat ulang ringkasan + grafik dashboard lewat REST API (Fetch async/await)
 * tiap 30 detik, tanpa reload halaman (SPA).
 */
export function useLiveDashboard(initialSummary, initialChart) {
  const summary = ref(initialSummary);
  const chart = ref(initialChart);
  const loading = ref(false);
  const error = ref('');

  async function refresh() {
    loading.value = true; error.value = '';
    try {
      const data = await api('/dashboard');
      summary.value = data.summary; chart.value = data.chart;
    } catch (e) { error.value = e.message; } finally { loading.value = false; }
  }
  const timer = setInterval(refresh, 30000);
  onBeforeUnmount(() => clearInterval(timer));

  return { summary, chart, loading, error, refresh };
}
