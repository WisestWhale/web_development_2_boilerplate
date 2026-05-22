<script setup>
import { onMounted, computed } from 'vue'
import { useBreachStore } from '../stores/breach.js'
import { useAuthStore } from '../stores/auth.js'

const breach = useBreachStore()
const auth   = useAuthStore()

onMounted(async () => {
  await Promise.all([breach.fetchHistory(), breach.fetchRiskScore()])
})

const darkScore = computed(() => {
  if (!breach.history.length) return { score: 0, grade: 'A', label: 'Clean', color: 'var(--emerald)' }

  let score = 0

  // Factor 1: number of breaches (max 30)
  score += Math.min(breach.history.length * 5, 30)

  // Factor 2: risk score from backend (max 40)
  score += Math.min((breach.riskScore?.score || 0) * 0.4, 40)

  // Factor 3: critical breaches (max 20)
  const critical = breach.history.filter(b => b.is_critical).length
  score += Math.min(critical * 10, 20)

  // Factor 4: high severity breaches (max 10)
  const severe = breach.history.filter(b => b.severity >= 4).length
  score += Math.min(severe * 5, 10)

  score = Math.min(Math.round(score), 100)

  let grade, label, color
  if (score >= 80)      { grade = 'F'; label = 'Critical Exposure';  color = 'var(--crimson)' }
  else if (score >= 60) { grade = 'D'; label = 'High Risk';          color = 'var(--crimson)' }
  else if (score >= 40) { grade = 'C'; label = 'Moderate Risk';      color = 'var(--amber)'   }
  else if (score >= 20) { grade = 'B'; label = 'Low Risk';           color = 'var(--gold)'    }
  else                  { grade = 'A'; label = 'Clean';              color = 'var(--emerald)' }

  return { score, grade, label, color }
})

const factors = computed(() => {
  if (!breach.history.length) return []
  const critical = breach.history.filter(b => b.is_critical).length
  const severe   = breach.history.filter(b => b.severity >= 4).length

  return [
    {
      label: 'Total breach sources',
      value: breach.history.length,
      max: 10,
      fill: Math.min(breach.history.length / 10, 1),
      color: breach.history.length > 5 ? 'var(--crimson)' : 'var(--amber)',
    },
    {
      label: 'Overall risk score',
      value: breach.riskScore?.score || 0,
      max: 100,
      fill: (breach.riskScore?.score || 0) / 100,
      color: breach.riskScore?.risk_level === 'HIGH' ? 'var(--crimson)' : breach.riskScore?.risk_level === 'MEDIUM' ? 'var(--amber)' : 'var(--emerald)',
    },
    {
      label: 'Critical breaches (passwords exposed)',
      value: critical,
      max: 5,
      fill: Math.min(critical / 5, 1),
      color: critical > 0 ? 'var(--crimson)' : 'var(--emerald)',
    },
    {
      label: 'High severity breaches (4-5/5)',
      value: severe,
      max: 5,
      fill: Math.min(severe / 5, 1),
      color: severe > 0 ? 'var(--crimson)' : 'var(--emerald)',
    },
  ]
})

const circumference = 2 * Math.PI * 54
const dashOffset = computed(() =>
  circumference - (darkScore.value.score / 100) * circumference
)
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Dark Web Score</h1>
        <p class="page-sub">Your combined digital exposure rating across all risk factors</p>
      </div>
    </div>

    <div v-if="breach.isLoading" class="loading-row">
      <span class="spinner" /> Calculating…
    </div>

    <div v-else class="content">
      <!-- Score hero -->
      <div class="score-hero">
        <div class="score-left">
          <!-- Circular progress -->
          <div class="circle-wrap">
            <svg width="140" height="140" viewBox="0 0 140 140">
              <circle cx="70" cy="70" r="54" fill="none" stroke="var(--surface)" stroke-width="10" />
              <circle
                cx="70" cy="70" r="54"
                fill="none"
                :stroke="darkScore.color"
                stroke-width="10"
                stroke-linecap="round"
                :stroke-dasharray="circumference"
                :stroke-dashoffset="dashOffset"
                transform="rotate(-90 70 70)"
                style="transition: stroke-dashoffset 1s ease"
              />
            </svg>
            <div class="circle-inner">
              <div class="circle-score" :style="{ color: darkScore.color }">{{ darkScore.score }}</div>
              <div class="circle-label">/ 100</div>
            </div>
          </div>
        </div>

        <div class="score-right">
          <div class="grade-badge" :style="{ color: darkScore.color, borderColor: darkScore.color + '44', background: darkScore.color + '11' }">
            Grade {{ darkScore.grade }}
          </div>
          <div class="score-label" :style="{ color: darkScore.color }">{{ darkScore.label }}</div>
          <p class="score-desc">
            This score combines your breach count, risk level, password exposure,
            and breach severity into a single dark web exposure rating.
          </p>
          <div class="user-tag font-mono">{{ auth.user?.email }}</div>
        </div>
      </div>

      <!-- Factor breakdown -->
      <div class="factors-card">
        <h2 class="factors-title">Risk Factor Breakdown</h2>
        <div class="factors-list">
          <div v-for="(f, i) in factors" :key="i" class="factor">
            <div class="factor-top">
              <span class="factor-label">{{ f.label }}</span>
              <span class="factor-value font-mono" :style="{ color: f.color }">
                {{ f.value }} / {{ f.max }}
              </span>
            </div>
            <div class="factor-track">
              <div
                class="factor-fill"
                :style="{
                  width: (f.fill * 100) + '%',
                  background: f.color,
                  transition: 'width 0.8s cubic-bezier(.4,0,.2,1)'
                }"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- What this means -->
      <div class="meaning-card">
        <h2 class="factors-title">What this means</h2>
        <div class="grades">
          <div
            v-for="g in [
              { grade: 'A', label: 'Clean',             range: '0–19',  color: 'var(--emerald)' },
              { grade: 'B', label: 'Low Risk',          range: '20–39', color: 'var(--gold)'    },
              { grade: 'C', label: 'Moderate Risk',     range: '40–59', color: 'var(--amber)'   },
              { grade: 'D', label: 'High Risk',         range: '60–79', color: 'var(--crimson)'  },
              { grade: 'F', label: 'Critical Exposure', range: '80–100',color: 'var(--crimson)'  },
            ]"
            :key="g.grade"
            class="grade-row"
            :class="{ 'grade-row--active': darkScore.grade === g.grade }"
          >
            <span class="grade-letter" :style="{ color: g.color }">{{ g.grade }}</span>
            <span class="grade-range font-mono">{{ g.range }}</span>
            <span class="grade-name">{{ g.label }}</span>
          </div>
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

.loading-row{display:flex;align-items:center;gap:10px;color:var(--text-2);font-size:13px;padding:40px 0}
.spinner{width:16px;height:16px;border:2px solid var(--border-md);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}

.content{display:flex;flex-direction:column;gap:20px}

.score-hero{background:var(--obsidian);border:1px solid var(--border-md);border-radius:16px;padding:36px;display:flex;align-items:center;gap:48px}
.score-left{flex-shrink:0}

.circle-wrap{position:relative;width:140px;height:140px}
.circle-inner{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center}
.circle-score{font-size:36px;font-weight:800;line-height:1}
.circle-label{font-size:12px;color:var(--text-3);font-family:var(--font-mono)}

.score-right{display:flex;flex-direction:column;gap:12px}
.grade-badge{font-size:12px;font-weight:800;letter-spacing:.1em;padding:5px 16px;border-radius:20px;border:1px solid;width:fit-content}
.score-label{font-size:24px;font-weight:800}
.score-desc{font-size:13px;color:var(--text-2);line-height:1.6;max-width:400px}
.user-tag{font-size:11px;color:var(--text-3)}

.factors-card,.meaning-card{background:var(--obsidian);border:1px solid var(--border);border-radius:16px;padding:28px}
.factors-title{font-size:16px;font-weight:700;color:var(--text-0);margin-bottom:20px}
.factors-list{display:flex;flex-direction:column;gap:16px}

.factor-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
.factor-label{font-size:13px;color:var(--text-1)}
.factor-value{font-size:12px;font-weight:700}
.factor-track{height:4px;background:var(--surface);border-radius:2px;overflow:hidden}
.factor-fill{height:100%;border-radius:2px}

.grades{display:flex;flex-direction:column;gap:4px}
.grade-row{display:flex;align-items:center;gap:16px;padding:10px 16px;border-radius:8px;border:1px solid transparent;transition:all .15s}
.grade-row--active{background:var(--gold-dim);border-color:var(--gold)}
.grade-letter{font-size:18px;font-weight:800;width:24px;text-align:center}
.grade-range{font-size:12px;color:var(--text-3);width:60px}
.grade-name{font-size:13px;color:var(--text-1);font-weight:600}
</style>