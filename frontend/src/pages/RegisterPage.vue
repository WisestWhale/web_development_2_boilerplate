<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'

const router   = useRouter()
const auth     = useAuthStore()
const email    = ref('')
const password = ref('')
const confirm  = ref('')
const loading  = ref(false)
const error    = ref('')

async function submit() {
  error.value = ''
  if (password.value !== confirm.value) {
    error.value = 'Passwords do not match'
    return
  }
  if (password.value.length < 6) {
    error.value = 'Password must be at least 6 characters'
    return
  }
  loading.value = true
  try {
    await auth.register(email.value, password.value)
    await auth.login(email.value, password.value)
    router.push('/dashboard')
  } catch (e) {
    error.value = e.response?.data?.error || 'Registration failed'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth-screen">
    <div class="bg-orb bg-orb--1" />
    <div class="bg-orb bg-orb--2" />
    <div class="bg-grid" />

    <div class="auth-card">
      <div class="auth-brand">
        <span class="brand-hex">⬡</span>
        <div>
          <div class="brand-name">BREACH CHECKER</div>
          <div class="brand-sub">Security Intelligence Platform</div>
        </div>
      </div>

      <h1 class="auth-title">Create account</h1>
      <p class="auth-desc">Start monitoring your digital exposure</p>

      <div v-if="error" class="auth-error">
        <span>⚠</span> {{ error }}
      </div>

      <form @submit.prevent="submit" class="auth-form">
        <div class="field">
          <label class="field-label">Email address</label>
          <input v-model="email" type="email" placeholder="you@example.com" required />
        </div>
        <div class="field">
          <label class="field-label">Password</label>
          <input v-model="password" type="password" placeholder="min. 6 characters" required />
        </div>
        <div class="field">
          <label class="field-label">Confirm password</label>
          <input v-model="confirm" type="password" placeholder="repeat password" required />
        </div>
        <button type="submit" class="auth-btn" :disabled="loading">
          <span v-if="loading" class="btn-spinner" />
          <span v-else>Create account →</span>
        </button>
      </form>

      <p class="auth-switch">
        Already have an account?
        <router-link to="/login" class="auth-link">Sign in</router-link>
      </p>
    </div>
  </div>
</template>

<style scoped>
.auth-screen{min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--void);position:relative;overflow:hidden}
.bg-orb{position:absolute;border-radius:50%;filter:blur(120px);pointer-events:none}
.bg-orb--1{width:600px;height:600px;background:radial-gradient(circle,rgba(201,168,76,.07) 0%,transparent 70%);top:-200px;right:-150px}
.bg-orb--2{width:500px;height:500px;background:radial-gradient(circle,rgba(224,82,82,.05) 0%,transparent 70%);bottom:-150px;left:-100px}
.bg-grid{position:absolute;inset:0;background-image:linear-gradient(var(--border) 1px,transparent 1px),linear-gradient(90deg,var(--border) 1px,transparent 1px);background-size:60px 60px;mask-image:radial-gradient(ellipse 80% 80% at 50% 50%,black,transparent);pointer-events:none}
.auth-card{width:420px;background:var(--obsidian);border:1px solid var(--border-md);border-radius:16px;padding:40px;box-shadow:0 0 0 1px rgba(201,168,76,.04),0 40px 80px rgba(0,0,0,.6);animation:cardIn .4s ease both}
@keyframes cardIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.auth-brand{display:flex;align-items:center;gap:14px;margin-bottom:32px}
.brand-hex{font-size:28px;color:var(--gold);filter:drop-shadow(0 0 10px var(--gold));line-height:1}
.brand-name{font-size:11px;font-weight:800;letter-spacing:.16em;color:var(--text-0)}
.brand-sub{font-size:10px;color:var(--text-3);letter-spacing:.06em;margin-top:2px}
.auth-title{font-size:26px;font-weight:700;color:var(--text-0);margin-bottom:6px}
.auth-desc{font-size:13px;color:var(--text-2);margin-bottom:28px}
.auth-error{background:var(--crimson-dim);border:1px solid rgba(224,82,82,.25);border-radius:8px;padding:10px 14px;font-size:13px;color:var(--crimson);margin-bottom:20px;display:flex;align-items:center;gap:8px;font-family:var(--font-mono)}
.auth-form{display:flex;flex-direction:column;gap:16px}
.field{display:flex;flex-direction:column;gap:6px}
.field-label{font-size:11px;font-weight:600;letter-spacing:.08em;color:var(--text-2);text-transform:uppercase}
.auth-btn{background:var(--gold);color:var(--void);font-size:14px;font-weight:700;letter-spacing:.06em;padding:14px;border-radius:8px;width:100%;margin-top:4px;display:flex;align-items:center;justify-content:center;gap:8px}
.auth-btn:hover:not(:disabled){background:var(--gold-light);transform:translateY(-1px);box-shadow:0 8px 24px rgba(201,168,76,.25)}
.auth-btn:disabled{opacity:.5;cursor:not-allowed}
.btn-spinner{width:16px;height:16px;border:2px solid rgba(0,0,0,.2);border-top-color:var(--void);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
.auth-switch{text-align:center;font-size:13px;color:var(--text-2);margin-top:24px}
.auth-link{color:var(--gold);font-weight:600;margin-left:4px}
.auth-link:hover{color:var(--gold-light)}
</style>