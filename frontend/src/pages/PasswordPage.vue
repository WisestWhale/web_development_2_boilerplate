<script setup>
import { ref, computed } from 'vue'

const password   = ref('')
const show       = ref(false)
const loading    = ref(false)
const result     = ref(null)
const error      = ref('')

// Password strength checker
const strength = computed(() => {
  const p = password.value
  if (!p) return null

  let score = 0
  let tips  = []

  if (p.length >= 8)  score++; else tips.push('At least 8 characters')
  if (p.length >= 12) score++; else tips.push('12+ characters is better')
  if (/[A-Z]/.test(p)) score++; else tips.push('Add uppercase letters')
  if (/[0-9]/.test(p)) score++; else tips.push('Add numbers')
  if (/[^A-Za-z0-9]/.test(p)) score++; else tips.push('Add symbols (!@#$...)')

  const levels = ['Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong']
  const colors = ['var(--crimson)', 'var(--crimson)', 'var(--amber)', 'var(--emerald)', 'var(--emerald)']

  return { score, level: levels[score - 1] || 'Very Weak', color: colors[score - 1] || 'var(--crimson)', tips }
})

// SHA1 hash using Web Crypto API — runs entirely in browser
async function sha1(str) {
  const buffer  = new TextEncoder().encode(str)
  const hash    = await crypto.subtle.digest('SHA-1', buffer)
  const arr     = Array.from(new Uint8Array(hash))
  return arr.map(b => b.toString(16).padStart(2, '0')).join('').toUpperCase()
}

async function checkPassword() {
  if (!password.value) return
  loading.value = true
  error.value   = ''
  result.value  = null

  try {
    // Hash the password locally
    const hash   = await sha1(password.value)
    const prefix = hash.slice(0, 5)   // send only first 5 chars
    const suffix = hash.slice(5)      // check the rest locally

    // Call HaveIBeenPwned k-anonymity API
    const res  = await fetch(`https://api.pwnedpasswords.com/range/${prefix}`)
    const text = await res.text()

    // Check if our suffix appears in the response
    const lines = text.split('\n')
    const match = lines.find(line => line.startsWith(suffix))

    if (match) {
      const count = parseInt(match.split(':')[1].trim())
      result.value = { leaked: true, count }
    } else {
      result.value = { leaked: false, count: 0 }
    }

  } catch (e) {
    error.value = 'Check failed. Try again.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Password Check</h1>
        <p class="page-sub">Check if your password was ever leaked — privately, without sending it anywhere</p>
      </div>
    </div>

    <!-- How it works -->
    <div class="how-card">
      <div class="how-item">
        <div class="how-icon">🔒</div>
        <div class="how-text">
          <div class="how-title">100% Private</div>
          <div class="how-desc">Your password is hashed locally. Only 5 characters of the hash are sent.</div>
        </div>
      </div>
      <div class="how-arrow">→</div>
      <div class="how-item">
        <div class="how-icon">⬡</div>
        <div class="how-text">
          <div class="how-title">K-Anonymity</div>
          <div class="how-desc">HaveIBeenPwned returns thousands of possible matches.</div>
        </div>
      </div>
      <div class="how-arrow">→</div>
      <div class="how-item">
        <div class="how-icon">✓</div>
        <div class="how-text">
          <div class="how-title">Local Match</div>
          <div class="how-desc">We check the result in your browser. Server never sees your password.</div>
        </div>
      </div>
    </div>

    <!-- Input -->
    <div class="check-card">
      <h2 class="check-title">Enter password to check</h2>

      <div class="input-wrap">
        <input
          v-model="password"
          :type="show ? 'text' : 'password'"
          placeholder="Enter any password…"
          @keydown.enter="checkPassword"
        />
        <button class="show-btn" @click="show = !show">
          {{ show ? 'Hide' : 'Show' }}
        </button>
      </div>

      <!-- Strength meter -->
      <div v-if="password" class="strength-wrap">
        <div class="strength-track">
          <div
            v-for="i in 5"
            :key="i"
            class="strength-bar"
            :style="{
              background: i <= (strength?.score || 0) ? strength?.color : 'var(--surface)'
            }"
          />
        </div>
        <span class="strength-label" :style="{ color: strength?.color }">
          {{ strength?.level }}
        </span>
      </div>

      <!-- Tips -->
      <div v-if="strength?.tips?.length" class="tips">
        <div v-for="tip in strength.tips" :key="tip" class="tip">
          ◦ {{ tip }}
        </div>
      </div>

      <div v-if="error" class="error-box">⚠ {{ error }}</div>

      <button
        class="scan-btn"
        :disabled="loading || !password"
        @click="checkPassword"
      >
        <span v-if="loading" class="btn-spinner" />
        <span v-else>Check password →</span>
      </button>
    </div>

    <!-- Result -->
    <div v-if="result" class="result-card" :class="result.leaked ? 'result--bad' : 'result--good'">
      <div class="result-icon">{{ result.leaked ? '⚠' : '✓' }}</div>
      <div class="result-body">
        <div class="result-title">
          {{ result.leaked ? 'Password was leaked!' : 'Password not found in breaches' }}
        </div>
        <div class="result-desc" v-if="result.leaked">
          This password appeared <strong>{{ result.count.toLocaleString() }}</strong> times in known data breaches.
          Stop using it immediately and change it everywhere.
        </div>
        <div class="result-desc" v-else>
          Good news — this password has not been found in any known breach database.
          Keep using strong unique passwords.
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page{animation:pageIn .3s ease both}
@keyframes pageIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.page-header{margin-bottom:28px}
.page-title{font-size:28px;font-weight:800;color:var(--text-0);letter-spacing:-.02em}
.page-sub{font-size:13px;color:var(--text-2);margin-top:4px}

.how-card{display:flex;align-items:center;gap:16px;background:var(--obsidian);border:1px solid var(--border);border-radius:12px;padding:20px 28px;margin-bottom:24px}
.how-item{display:flex;align-items:center;gap:12px;flex:1}
.how-icon{font-size:20px;width:40px;height:40px;display:flex;align-items:center;justify-content:center;background:var(--gold-dim);border-radius:8px;flex-shrink:0}
.how-title{font-size:13px;font-weight:700;color:var(--text-0)}
.how-desc{font-size:11px;color:var(--text-2);margin-top:2px;line-height:1.4}
.how-arrow{font-size:18px;color:var(--text-3);flex-shrink:0}

.check-card{background:var(--obsidian);border:1px solid var(--border-md);border-radius:16px;padding:32px;margin-bottom:20px;display:flex;flex-direction:column;gap:16px}
.check-title{font-size:18px;font-weight:700;color:var(--text-0)}
.input-wrap{display:flex;gap:10px}
.input-wrap input{flex:1}
.show-btn{background:var(--surface);color:var(--text-2);font-size:12px;font-weight:600;padding:0 16px;border-radius:8px;flex-shrink:0;border:1px solid var(--border-md)}
.show-btn:hover{color:var(--text-0)}

.strength-wrap{display:flex;align-items:center;gap:12px}
.strength-track{display:flex;gap:4px;flex:1}
.strength-bar{height:4px;flex:1;border-radius:2px;transition:background .3s}
.strength-label{font-size:12px;font-weight:700;font-family:var(--font-mono);flex-shrink:0}

.tips{display:flex;flex-direction:column;gap:4px}
.tip{font-size:12px;color:var(--text-2);font-family:var(--font-mono)}

.error-box{background:var(--crimson-dim);border:1px solid rgba(224,82,82,.25);border-radius:8px;padding:10px 14px;font-size:13px;color:var(--crimson);font-family:var(--font-mono)}

.scan-btn{background:var(--gold);color:var(--void);font-size:14px;font-weight:700;padding:14px;border-radius:8px;display:flex;align-items:center;justify-content:center;gap:8px}
.scan-btn:hover:not(:disabled){background:var(--gold-light);box-shadow:0 6px 20px rgba(201,168,76,.25)}
.scan-btn:disabled{opacity:.5;cursor:not-allowed}
.btn-spinner{width:16px;height:16px;border:2px solid rgba(0,0,0,.2);border-top-color:var(--void);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}

.result-card{background:var(--obsidian);border-radius:16px;padding:28px;display:flex;align-items:flex-start;gap:20px;animation:cardIn .3s ease both}
@keyframes cardIn{from{opacity:0;transform:scale(.97)}to{opacity:1;transform:scale(1)}}
.result--bad{border:1px solid rgba(224,82,82,.3);background:var(--crimson-dim)}
.result--good{border:1px solid rgba(76,175,130,.3);background:var(--emerald-dim)}
.result-icon{font-size:32px;flex-shrink:0;line-height:1}
.result--bad .result-icon{color:var(--crimson)}
.result--good .result-icon{color:var(--emerald)}
.result-title{font-size:18px;font-weight:800;color:var(--text-0);margin-bottom:8px}
.result-desc{font-size:14px;color:var(--text-1);line-height:1.6}
.result-desc strong{color:var(--crimson)}
</style>