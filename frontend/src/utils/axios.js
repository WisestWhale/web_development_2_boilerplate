import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_DOMAIN || 'http://localhost',
  headers: { 'Content-Type': 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('breach_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401) {
      // ✅ FIX: Use lazy imports to avoid circular dependency
      //    (axios is imported by auth store, so we can't import auth store
      //    at the top of this file — it creates a circular import loop).
      //    Lazy import inside the callback breaks the cycle safely.
      Promise.all([
        import('../stores/auth.js'),
        import('../router/index.js'),
      ]).then(([{ useAuthStore }, { default: router }]) => {
        const auth = useAuthStore()
        auth.logout()         // ✅ clears Pinia state properly
        router.push('/login') // ✅ client-side nav, no hard reload/flash
      })
    }
    return Promise.reject(err)
  }
)

export default api