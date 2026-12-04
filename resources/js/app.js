// resources/js/app.js — titik masuk aplikasi Inertia (Modul 7)
import '../css/wms.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

// Efek visual kartu: cahaya mengikuti kursor + tilt 3D (v-fx)
const fx = {
  mounted(el) {
    el.addEventListener('mousemove', (e) => {
      const r = el.getBoundingClientRect();
      el.style.setProperty('--mx', e.clientX - r.left + 'px');
      el.style.setProperty('--my', e.clientY - r.top + 'px');
      if (el.classList.contains('tilt')) {
        const x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
        el.style.transform = `perspective(900px) rotateY(${x * 10}deg) rotateX(${-y * 10}deg) translateZ(6px)`;
      }
    });
    el.addEventListener('mouseleave', () => { el.style.transform = ''; });
  },
};

const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
  resolve: (name) => pages[`./Pages/${name}.vue`](),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .directive('fx', fx)
      .mount(el);
  },
});
