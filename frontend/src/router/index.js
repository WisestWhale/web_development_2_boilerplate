import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'

import LoginPage     from '../pages/LoginPage.vue'
import RegisterPage  from '../pages/RegisterPage.vue'
import DashBoardPage from '../pages/DashBoardPage.vue' // ✅ FIX: was DashboardPage (lowercase b) — breaks on Linux
import CheckPage     from '../pages/CheckPage.vue'
import HistoryPage   from '../pages/HistoryPage.vue'
import MonitorPage   from '../pages/MonitorPage.vue'
import AdminPage     from '../pages/AdminPage.vue'
import PasswordPage  from '../pages/PasswordPage.vue'
import TimeLinePage  from '../pages/TimeLinePage.vue'  // ✅ FIX: was TimelinePage (lowercase l) — breaks on Linux
import DarkWebPage   from '../pages/DarkWebPage.vue'

const routes = [
  { path: '/',          redirect: '/dashboard' },
  { path: '/login',     component: LoginPage,     meta: { guest: true } },
  { path: '/register',  component: RegisterPage,  meta: { guest: true } },
  { path: '/dashboard', component: DashBoardPage, meta: { auth: true } },
  { path: '/check',     component: CheckPage,     meta: { auth: true } },
  { path: '/history',   component: HistoryPage,   meta: { auth: true } },
  { path: '/monitor',   component: MonitorPage,   meta: { auth: true } },
  { path: '/admin',     component: AdminPage,     meta: { auth: true, admin: true } },
  { path: '/password',  component: PasswordPage,  meta: { auth: true } },
  { path: '/timeline',  component: TimeLinePage,  meta: { auth: true } },
  { path: '/darkweb',   component: DarkWebPage,   meta: { auth: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // If there's a token but no user yet, wait for fetchMe to finish first
  if (auth.token && !auth.user) {
    await auth.fetchMe()
  }

  if (to.meta.auth && !auth.isLoggedIn) return '/login'
  if (to.meta.guest && auth.isLoggedIn) return '/dashboard'
  if (to.meta.admin && !auth.isAdmin)   return '/dashboard'
})

export default router