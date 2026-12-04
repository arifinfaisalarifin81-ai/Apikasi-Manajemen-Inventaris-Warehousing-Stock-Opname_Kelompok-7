// Klien REST API v1 memakai Fetch + async/await (Modul 4 & 7).
// Autentikasi SPA: cookie sesi (Sanctum stateful) - tidak perlu menyimpan token di localStorage.
export async function api(path, params = {}) {
  const url = new URL('/api/v1' + path, window.location.origin);
  Object.entries(params).forEach(([k, v]) => {
    if (v !== '' && v !== null && v !== undefined && v !== false) url.searchParams.set(k, v === true ? 1 : v);
  });
  const res = await fetch(url, {
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    credentials: 'same-origin',
  });
  if (!res.ok) throw new Error(`Permintaan gagal (HTTP ${res.status})`);
  return res.json();
}
