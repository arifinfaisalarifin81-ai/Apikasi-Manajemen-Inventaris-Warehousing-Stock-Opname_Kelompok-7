<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps({ title: { type: String, default: 'Dashboard' } });

const page = usePage();
const user = computed(() => page.props.auth?.user);
const nav = computed(() => page.props.nav ?? []);
const flash = computed(() => page.props.flash ?? {});
const open = ref(false);

// Tema gelap/terang (disimpan di localStorage, dibaca theme-init.js saat muat)
function toggleTheme() {
  const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  try { localStorage.setItem('wms-theme', next); } catch (e) { /* abaikan */ }
  window.dispatchEvent(new Event('wms-theme'));
}
</script>

<template>
  <Head :title="title" />
  <div class="app">
    <!-- Semua Role (Admin, Kepala Gudang, Staff): Sidebar Kiri -->
    <aside class="sidebar" :class="{ open }">
      <div class="brand">
        <div class="logo"><svg class="ic"><use href="#i-package" /></svg></div>
        <div>Jaya Abadi<small>BKL · SBY</small></div>
      </div>
      <nav class="nav">
        <template v-for="section in nav" :key="section.title">
          <div class="nav-title">{{ section.title }}</div>
          <!-- Inertia <Link> = navigasi SPA tanpa reload; halaman Blade memakai <a> biasa -->
          <template v-for="l in section.items" :key="l.href">
            <Link v-if="l.inertia" :href="l.href" :class="{ active: l.active }" @click="open = false"><svg class="ic"><use :href="'#i-' + l.icon" /></svg>{{ l.label }}</Link>
            <a v-else :href="l.href" :class="{ active: l.active }"><svg class="ic"><use :href="'#i-' + l.icon" /></svg>{{ l.label }}<span v-if="l.badge" class="badge-n">{{ l.badge }}</span></a>
          </template>
        </template>
      </nav>
    </aside>

    <div class="main" @click="open = false">
      <header class="topbar">
        <button class="icon-btn menu-btn" aria-label="Menu" @click.stop="open = !open"><svg class="ic"><use href="#i-menu" /></svg></button>
        <h1>{{ title }}</h1>
        <div class="sp"></div>
        <a v-if="user?.can?.approve" class="pill-yellow" href="/transfers?status=diajukan">Menunggu persetujuan</a>
        <span v-if="user?.role === 'staff'" class="pill-gray">{{ user.warehouse }}</span>
        <button class="icon-btn theme-toggle" aria-label="Ganti tema" @click="toggleTheme"><svg class="ic sun"><use href="#i-sun" /></svg><svg class="ic moon"><use href="#i-moon" /></svg></button>
        <a class="user-chip" href="/profile"><div class="avatar">{{ user?.name?.charAt(0).toUpperCase() }}</div><div><b>{{ user?.name }}</b><span>{{ user?.role_label }}{{ user?.warehouse ? ' · ' + user.warehouse : '' }}</span></div></a>
        <form method="POST" action="/logout"><input type="hidden" name="_token" :value="page.props.csrf" /><button class="icon-btn" title="Keluar" aria-label="Keluar"><svg class="ic"><use href="#i-logout" /></svg></button></form>
      </header>

      <div v-if="flash.success" class="flash success"><svg class="ic"><use href="#i-check" /></svg>{{ flash.success }}</div>
      <div v-if="flash.error" class="flash error"><svg class="ic"><use href="#i-alert" /></svg>{{ flash.error }}</div>

      <slot />
    </div>
  </div>
</template>