/* Dimuat sinkron di <head> agar tidak ada "kedip" tema. Default: terang. File eksternal -> aman untuk CSP. */
(function () {
  var t = 'light';
  try { t = localStorage.getItem('wms-theme') || 'light'; } catch (e) {}
  document.documentElement.setAttribute('data-theme', t);
})();
