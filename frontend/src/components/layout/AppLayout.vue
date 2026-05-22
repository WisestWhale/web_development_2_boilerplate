<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth.js'

const route  = useRoute()
const router = useRouter()
const auth   = useAuthStore()

const isAuthPage = computed(() =>
  ['/login', '/register'].includes(route.path)
)

const navItems = [
  { path: '/dashboard', label: 'Overview', icon: '◈' },
  { path: '/check',     label: 'Check',    icon: '⬡' },
  { path: '/history',   label: 'History',  icon: '◷' },
  { path: '/monitor',   label: 'Monitor',  icon: '◉' },
  { path: '/password',  label: 'Password', icon: '◆' },
  { path: '/timeline',  label: 'Timeline', icon: '◈' },
  { path: '/darkweb',   label: 'Dark Web', icon: '◉' },
]

function logout() {
  auth.logout()
  router.push('/login')
}
</script>

<template>
  <slot v-if="isAuthPage" />

  <div v-else class="app-shell">
    <aside class="sidebar">
      <div class="sidebar-logo">
        <span class="logo-icon">⬡</span>
        <span class="logo-text">BREACH<br><em>CHECKER</em></span>
      </div>

      <div class="sidebar-divider" />

      <nav class="sidebar-nav">
        <router-link
          v-for="item in navItems"
          :key="item.path"
          :to="item.path"
          class="nav-item"
          :class="{ active: route.path === item.path }"
        >
          <span class="nav-icon">{{ item.icon }}</span>
          <span class="nav-label">{{ item.label }}</span>
          <span v-if="route.path === item.path" class="nav-pip" />
        </router-link>

        <router-link
          v-if="auth.isAdmin"
          to="/admin"
          class="nav-item"
          :class="{ active: route.path === '/admin' }"
        >
          <span class="nav-icon">◆</span>
          <span class="nav-label">Admin</span>
          <span v-if="route.path === '/admin'" class="nav-pip" />
        </router-link>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-divider" />
        <div class="user-block">
          <div class="user-avatar">{{ auth.user?.email?.[0]?.toUpperCase() || '?' }}</div>
          <div class="user-info">
            <div class="user-email">{{ auth.user?.email }}</div>
            <div class="user-role">{{ auth.user?.role }}</div>
          </div>
        </div>
        <button class="logout-btn" @click="logout">
          <span>⏻</span> Sign out
        </button>
      </div>
    </aside>

    <main class="main-content">
      <slot />
    </main>
  </div>
</template>

<style scoped>
.app-shell{display:flex;min-height:100vh;background:var(--void)}
.sidebar{width:240px;min-height:100vh;background:var(--abyss);border-right:1px solid var(--border);display:flex;flex-direction:column;position:sticky;top:0;flex-shrink:0}
.sidebar-logo{display:flex;align-items:center;gap:12px;padding:28px 24px 24px}
.logo-icon{font-size:24px;color:var(--gold);line-height:1;filter:drop-shadow(0 0 8px var(--gold))}
.logo-text{font-size:11px;font-weight:800;letter-spacing:.12em;color:var(--text-0);line-height:1.3}
.logo-text em{font-style:normal;color:var(--gold)}
.sidebar-divider{height:1px;background:var(--border);margin:0 24px}
.sidebar-nav{padding:20px 12px;display:flex;flex-direction:column;gap:2px;flex:1}
.nav-item{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;font-size:13px;font-weight:600;letter-spacing:.04em;color:var(--text-2);position:relative;transition:background .15s,color .15s}
.nav-item:hover{background:var(--surface);color:var(--text-1)}
.nav-item.active{background:var(--gold-dim);color:var(--gold-light)}
.nav-icon{font-size:15px;width:20px;text-align:center;line-height:1}
.nav-label{flex:1}
.nav-pip{width:4px;height:4px;background:var(--gold);border-radius:50%;box-shadow:0 0 6px var(--gold)}
.sidebar-footer{padding:16px 12px 20px;display:flex;flex-direction:column;gap:12px}
.user-block{display:flex;align-items:center;gap:10px;padding:8px 12px}
.user-avatar{width:32px;height:32px;background:var(--gold-dim);border:1px solid var(--gold);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:var(--gold);flex-shrink:0}
.user-info{overflow:hidden}
.user-email{font-size:11px;font-family:var(--font-mono);color:var(--text-1);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.user-role{font-size:10px;color:var(--text-3);text-transform:uppercase;letter-spacing:.08em}
.logout-btn{display:flex;align-items:center;gap:8px;padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;letter-spacing:.04em;color:var(--text-2);background:transparent;width:100%;transition:all .15s}
.logout-btn:hover{background:var(--crimson-dim);color:var(--crimson)}
.main-content{flex:1;min-width:0;padding:40px 48px;overflow-y:auto}
</style>