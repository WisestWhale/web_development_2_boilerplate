<script setup>
import { onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { useBreachStore } from '../stores/breach.js'

const router = useRouter()
const auth   = useAuthStore()
const breach = useBreachStore()

onMounted(async () => {
  await Promise.all([breach.fetchRiskScore(), breach.fetchHistory()])
})

const riskColor = computed(() => {
  const level = breach.riskScore?.risk_level
  if (level === 'HIGH')   return 'var(--crimson)'
  if (level === 'MEDIUM') return 'var(--amber)'
  return 'var(--emerald)'
})

const scorePercent = computed(() =>
  Math.min(breach.riskScore?.score ?? 0, 100)
)
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Overview</h1>
        <p class="page-sub">Your security intelligence dashboard</p>
      </div>
      <button class="cta-btn" @click="router.push('/check')">
        Run breach check →
      </button>
    </div>

    <div class="stats-grid">
      <div class="stat-card stat-card--risk" :style="{ '--rc': riskColor }">
        <div class="stat-label">Risk Score</div>
        <div class="stat-score-row">
          <span class="stat-number" :style="{ color: riskColor }">
            {{ breach.riskScore?.score ?? '—' }}
          </span>
          <span class="stat-badge" :style="{ background: 'var(--gold-dim)', color: riskColor }">
            {{ breach.riskScore?.risk_level ?? 'UNKNOWN' }}
          </span>
        </div>
        <div class="score-track">
          <div class="score-fill" :style="{ width: scorePercent + '%', background: riskColor }" />
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Total Breaches</div>
        <div class="stat-number gold">{{ breach.history.length }}</div>
        <div class="stat-hint">unique breach sources found</div>
      </div>

      <div class="stat-card">
        <div class="stat-label">Account Status</div>
        <div class="stat-number" style="font-size:18px;text-transform:uppercase;letter-spacing:.08em">
          {{ auth.user?.role || '—' }}
        </div>
        <div class="stat-hint font-mono">{{ auth.user?.email }}</div>
      </div>
    </div>

    <div class="section">
      <div class="section-header">
        <h2 class="section-title">Recent Breaches</h2>
        <button class="text-btn" @click="router.push('/history')">View all →</button>
      </div>

      <div v-if="breach.isLoading" class="loading-row">
        <span class="spinner" /> Loading…
      </div>

      <div v-else-if="breach.history.length === 0" class="empty-state">
        <div class="empty-icon">⬡</div>
        <p>No breaches found yet.</p>
        <button class="cta-btn" @click="router.push('/check')">Check email →</button>
      </div>

      <div v-else class="breach-list">
        <div
          v-for="(b, i) in breach.history.slice(0, 5)"
          :key="i"
          class="breach-row"
          :style="{ animationDelay: i * 0.05 + 's' }"
        >
          <div class="breach-icon">⬡</div>
          <div class="breach-info">
            <div class="breach-name">{{ b.breach_name }}</div>
            <div class="breach-meta font-mono">{{ b.domain }}</div>
          </div>
          <div class="breach-severity" :data-sev="b.severity">Severity {{ b.severity }}/5</div>
        </div>
      </div>
    </div>

    <div class="actions-grid">
      <div class="action-card" @click="router.push('/check')">
        <span class="action-icon">⬡</span>
        <div class="action-title">Check Email</div>
        <div class="action-desc">Scan for data breaches</div>
      </div>
      <div class="action-card" @click="router.push('/history')">
        <span class="action-icon">◷</span>
        <div class="action-title">Breach History</div>
        <div class="action-desc">View all past results</div>
      </div>
      <div class="action-card" @click="router.push('/monitor')">
        <span class="action-icon">◉</span>
        <div class="action-title">Monitor</div>
        <div class="action-desc">Watch emails for new breaches</div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page{animation:pageIn .3s ease both}
@keyframes pageIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.page-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:36px}
.page-title{font-size:28px;font-weight:800;color:var(--text-0);letter-spacing:-.02em}
.page-sub{font-size:13px;color:var(--text-2);margin-top:4px}
.cta-btn{background:var(--gold);color:var(--void);font-size:13px;font-weight:700;padding:10px 20px;border-radius:8px;letter-spacing:.04em}
.cta-btn:hover{background:var(--gold-light);transform:translateY(-1px);box-shadow:0 6px 20px rgba(201,168,76,.25)}
.stats-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:16px;margin-bottom:36px}
.stat-card{background:var(--obsidian);border:1px solid var(--border);border-radius:12px;padding:24px;transition:border-color .2s}
.stat-card:hover{border-color:var(--border-md)}
.stat-label{font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--text-3);margin-bottom:12px}
.stat-score-row{display:flex;align-items:center;gap:12px;margin-bottom:14px}
.stat-number{font-size:40px;font-weight:800;line-height:1;color:var(--text-0)}
.stat-number.gold{color:var(--gold)}
.stat-badge{font-size:10px;font-weight:800;letter-spacing:.1em;padding:4px 10px;border-radius:20px;text-transform:uppercase}
.score-track{height:3px;background:var(--surface);border-radius:2px;overflow:hidden;margin-bottom:10px}
.score-fill{height:100%;border-radius:2px;transition:width .8s cubic-bezier(.4,0,.2,1)}
.stat-hint{font-size:11px;color:var(--text-3);margin-top:8px}
.section{margin-bottom:36px}
.section-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.section-title{font-size:16px;font-weight:700;color:var(--text-0)}
.text-btn{background:none;font-size:12px;color:var(--gold);font-weight:600;padding:0}
.text-btn:hover{color:var(--gold-light)}
.loading-row{display:flex;align-items:center;gap:10px;color:var(--text-2);font-size:13px;padding:20px 0}
.spinner{width:16px;height:16px;border:2px solid var(--border-md);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
.empty-state{background:var(--obsidian);border:1px dashed var(--border-md);border-radius:12px;padding:48px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:12px}
.empty-icon{font-size:32px;color:var(--text-3)}
.empty-state p{font-size:14px;color:var(--text-2)}
.breach-list{display:flex;flex-direction:column;gap:4px}
.breach-row{display:flex;align-items:center;gap:14px;padding:14px 16px;background:var(--obsidian);border:1px solid var(--border);border-radius:10px;animation:rowIn .3s ease both;transition:border-color .15s}
.breach-row:hover{border-color:var(--border-md)}
@keyframes rowIn{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:translateX(0)}}
.breach-icon{color:var(--gold);font-size:14px;flex-shrink:0}
.breach-info{flex:1;min-width:0}
.breach-name{font-size:14px;font-weight:600;color:var(--text-0);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.breach-meta{font-size:11px;color:var(--text-3);margin-top:2px}
.breach-severity{font-size:11px;font-family:var(--font-mono);color:var(--text-2);flex-shrink:0}
.breach-severity[data-sev="4"],.breach-severity[data-sev="5"]{color:var(--crimson)}
.breach-severity[data-sev="3"]{color:var(--amber)}
.actions-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.action-card{background:var(--obsidian);border:1px solid var(--border);border-radius:12px;padding:24px;cursor:pointer;transition:border-color .15s,transform .15s,box-shadow .15s;display:flex;flex-direction:column;gap:8px}
.action-card:hover{border-color:var(--gold);transform:translateY(-2px);box-shadow:0 8px 24px rgba(201,168,76,.08)}
.action-icon{font-size:20px;color:var(--gold);line-height:1}
.action-title{font-size:14px;font-weight:700;color:var(--text-0)}
.action-desc{font-size:12px;color:var(--text-2)}
</style>