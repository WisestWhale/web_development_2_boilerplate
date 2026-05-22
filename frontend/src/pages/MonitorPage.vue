<script setup>
import { ref, onMounted } from 'vue'
import api from '../utils/axios.js'

const monitors   = ref([])
const newEmail   = ref('')
const loading    = ref(false)
const addLoading = ref(false)
const error      = ref('')
const success    = ref('')

onMounted(fetchMonitors)

async function fetchMonitors() {
  loading.value = true
  error.value   = ''
  try {
    const res      = await api.get('/breaches/monitors')
    monitors.value = res.data.monitors || []
  } catch (e) {
    error.value = e.response?.data?.error || 'Failed to load monitors'
  } finally {
    loading.value = false
  }
}

async function addMonitor() {
  if (!newEmail.value) return
  addLoading.value = true
  error.value      = ''
  success.value    = ''
  try {
    await api.post('/breaches/monitors', { email: newEmail.value })
    success.value  = `Now monitoring ${newEmail.value}`
    newEmail.value = ''
    await fetchMonitors()
  } catch (e) {
    error.value = e.response?.data?.error || 'Failed to add monitor'
  } finally {
    addLoading.value = false
  }
}

async function removeMonitor(id) {
  try {
    await api.delete(`/breaches/monitors/${id}`)
    await fetchMonitors()
  } catch (e) {
    error.value = e.response?.data?.error || 'Failed to remove monitor'
  }
}

function formatDate(d) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Email Monitor</h1>
        <p class="page-sub">Register email addresses to watch for new data breaches</p>
      </div>
    </div>

    <div class="how-it-works">
      <div class="hiw-item">
        <span class="hiw-icon">◉</span>
        <div>
          <div class="hiw-title">Register</div>
          <div class="hiw-desc">Add emails to your watchlist</div>
        </div>
      </div>
      <div class="hiw-arrow">→</div>
      <div class="hiw-item">
        <span class="hiw-icon">⬡</span>
        <div>
          <div class="hiw-title">We scan</div>
          <div class="hiw-desc">Automatic periodic breach checks</div>
        </div>
      </div>
      <div class="hiw-arrow">→</div>
      <div class="hiw-item">
        <span class="hiw-icon">⚡</span>
        <div>
          <div class="hiw-title">Get alerted</div>
          <div class="hiw-desc">Receive notifications on new breaches</div>
        </div>
      </div>
    </div>

    <div class="add-card">
      <h2 class="add-title">Add email to watchlist</h2>

      <div v-if="error" class="msg-box msg-box--error">⚠ {{ error }}</div>
      <div v-if="success" class="msg-box msg-box--success">✓ {{ success }}</div>

      <div class="add-row">
        <input v-model="newEmail" type="email" placeholder="email@example.com" @keydown.enter="addMonitor" />
        <button class="add-btn" :disabled="addLoading || !newEmail" @click="addMonitor">
          <span v-if="addLoading" class="spinner-s" />
          <span v-else>+ Add</span>
        </button>
      </div>
    </div>

    <div class="section">
      <h2 class="section-title">
        Monitored Emails
        <span class="count-badge">{{ monitors.length }}</span>
      </h2>

      <div v-if="loading" class="loading-row">
        <span class="spinner" /> Loading…
      </div>

      <div v-else-if="monitors.length === 0" class="empty-state">
        <div class="empty-icon">◉</div>
        <p>No emails being monitored yet.</p>
      </div>

      <div v-else class="monitor-list">
        <div
          v-for="(m, i) in monitors"
          :key="m.id"
          class="monitor-row"
          :style="{ animationDelay: i * 0.04 + 's' }"
        >
          <div class="monitor-dot" :class="m.is_active ? 'dot--active' : 'dot--off'" />
          <div class="monitor-info">
            <div class="monitor-email font-mono">{{ m.email }}</div>
            <div class="monitor-meta">
              Added {{ formatDate(m.created_at) }}
              <span v-if="m.last_checked"> · Last checked {{ formatDate(m.last_checked) }}</span>
            </div>
          </div>
          <div class="monitor-status" :class="m.is_active ? 'status--on' : 'status--off'">
            {{ m.is_active ? 'Active' : 'Paused' }}
          </div>
          <button class="remove-btn" @click="removeMonitor(m.id)" title="Remove">✕</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page{animation:pageIn .3s ease both}
@keyframes pageIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.page-header{margin-bottom:32px}
.page-title{font-size:28px;font-weight:800;color:var(--text-0);letter-spacing:-.02em}
.page-sub{font-size:13px;color:var(--text-2);margin-top:4px}
.how-it-works{display:flex;align-items:center;gap:16px;background:var(--obsidian);border:1px solid var(--border);border-radius:12px;padding:20px 28px;margin-bottom:28px}
.hiw-item{display:flex;align-items:center;gap:12px;flex:1}
.hiw-icon{font-size:20px;color:var(--gold);width:36px;height:36px;display:flex;align-items:center;justify-content:center;background:var(--gold-dim);border-radius:8px;flex-shrink:0}
.hiw-title{font-size:13px;font-weight:700;color:var(--text-0)}
.hiw-desc{font-size:11px;color:var(--text-2);margin-top:2px}
.hiw-arrow{font-size:18px;color:var(--text-3);flex-shrink:0}
.add-card{background:var(--obsidian);border:1px solid var(--border-md);border-radius:12px;padding:24px 28px;margin-bottom:28px}
.add-title{font-size:15px;font-weight:700;color:var(--text-0);margin-bottom:16px}
.msg-box{padding:10px 14px;border-radius:8px;font-size:13px;font-family:var(--font-mono);margin-bottom:14px}
.msg-box--error{background:var(--crimson-dim);border:1px solid rgba(224,82,82,.25);color:var(--crimson)}
.msg-box--success{background:var(--emerald-dim);border:1px solid rgba(76,175,130,.25);color:var(--emerald)}
.add-row{display:flex;gap:10px}
.add-row input{flex:1}
.add-btn{background:var(--gold);color:var(--void);font-size:13px;font-weight:700;padding:0 24px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;gap:6px}
.add-btn:hover:not(:disabled){background:var(--gold-light)}
.add-btn:disabled{opacity:.5;cursor:not-allowed}
.spinner-s{width:14px;height:14px;border:2px solid rgba(0,0,0,.15);border-top-color:var(--void);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
.section{display:flex;flex-direction:column;gap:12px}
.section-title{font-size:16px;font-weight:700;color:var(--text-0);display:flex;align-items:center;gap:10px}
.count-badge{font-size:11px;font-weight:700;padding:2px 10px;background:var(--gold-dim);color:var(--gold);border-radius:20px;font-family:var(--font-mono)}
.loading-row{display:flex;align-items:center;gap:10px;color:var(--text-2);font-size:13px;padding:20px 0}
.spinner{width:16px;height:16px;border:2px solid var(--border-md);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
.empty-state{text-align:center;padding:60px 0;display:flex;flex-direction:column;align-items:center;gap:10px}
.empty-icon{font-size:36px;color:var(--text-3)}
.empty-state p{font-size:14px;color:var(--text-2)}
.monitor-list{display:flex;flex-direction:column;gap:4px}
.monitor-row{display:flex;align-items:center;gap:14px;padding:16px 20px;background:var(--obsidian);border:1px solid var(--border);border-radius:10px;animation:rowIn .3s ease both;transition:border-color .12s}
.monitor-row:hover{border-color:var(--border-md)}
@keyframes rowIn{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:translateX(0)}}
.monitor-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.dot--active{background:var(--emerald);box-shadow:0 0 6px var(--emerald);animation:blink 2s ease infinite}
.dot--off{background:var(--text-3)}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.4}}
.monitor-info{flex:1;min-width:0}
.monitor-email{font-size:14px;color:var(--text-0);font-weight:500}
.monitor-meta{font-size:11px;color:var(--text-3);margin-top:2px}
.monitor-status{font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;flex-shrink:0}
.status--on{background:var(--emerald-dim);color:var(--emerald)}
.status--off{background:var(--surface);color:var(--text-3)}
.remove-btn{background:none;font-size:12px;color:var(--text-3);padding:6px;border-radius:6px;transition:all .15s}
.remove-btn:hover{background:var(--crimson-dim);color:var(--crimson)}
</style>