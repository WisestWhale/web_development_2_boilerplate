import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import api from '../utils/axios.js'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('breach_token') || null)
  const user  = ref(null)

  const isLoggedIn = computed(() => !!token.value)
  const isAdmin    = computed(() => user.value?.role === 'admin')

  async function fetchMe(silent = true) {
    try {
      const res  = await api.get('/auth/me')
      user.value = res.data
    } catch (e) {
      // ✅ FIX: Only logout on 401 (unauthorized), not on network errors,
      //    500s, timeouts, etc. Previously ANY error would silently log
      //    the user out — a backend hiccup would kill their session.
      if (e.response?.status === 401) {
        logout()
      }
      if (!silent) throw e
    }
  }

  async function login(email, password) {
    const res   = await api.post('/auth/login', { email, password })
    token.value = res.data.token
    localStorage.setItem('breach_token', token.value)
    await fetchMe(false)
  }

  async function register(email, password) {
    await api.post('/auth/register', { email, password })
  }

  function logout() {
    token.value = null
    user.value  = null
    localStorage.removeItem('breach_token')
  }

  if (token.value) {
    fetchMe()
  }

  return { token, user, isLoggedIn, isAdmin, login, register, logout, fetchMe }
})