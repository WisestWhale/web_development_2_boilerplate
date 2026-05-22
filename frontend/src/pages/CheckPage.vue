<script setup>
import { ref, computed } from 'vue'
import { useBreachStore } from '../stores/breach.js'

const breach = useBreachStore()
const email  = ref('')

const riskColor = computed(() => {
  const l = breach.result?.risk_level
  if (l === 'HIGH')   return 'var(--crimson)'
  if (l === 'MEDIUM') return 'var(--amber)'
  return 'var(--emerald)'
})

async function runCheck() {
  if (!email.value) return
  await breach.checkEmail(email.value)
}

async function getAiReport() {
  await breach.fetchAiReport()
}

function reset() {
  breach.clearResult()
  email.value = ''
}
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Breach Check</h1>
        <p class="page-sub">Scan any email address against known data breaches</p>
      </div>
    </div>

    <div class="check-card" v-if="!breach.result">
      <div class="check-visual">
        <div class="radar">
          <div class="radar-ring" />
          <div class="radar-ring" />
          <div class="radar-ring" />
          <div class="radar-sweep" />
          <div class="radar-center">⬡</div>
        </div>
      </div>

      <div class="check-form">
        <h2 class="check-title">Enter email to scan</h2>
        <p class="check-desc">We'll check this address against hundreds of known data breach databases and calculate a personal risk score.</p>

        <div v-if="breach.error" class="error-box">
          <span>⚠</span> {{ breach.error }}
        </div>

        <div class="input-row">
          <input v-model="email" type="email" placeholder="victim@example.com" @keydown.enter="runCheck" />
          <button class="scan-btn" :disabled="breach.isLoading || !email" @click="runCheck">
            <span v-if="breach.isLoading" class="btn-spinner" />
            <span v-else>Scan →</span>
          </button>
        </div>

        <p class="check-note">⬡ Results are saved to your breach history automatically</p>
      </div>
    </div>

    <div v-else class="results">
      <div class="results-header">
        <div class="results-email font-mono">{{ email || '—' }}</div>
        <button class="reset-btn" @click="reset">← New scan</button>
      </div>

      <div class="risk-hero" :style="{ '--rc': riskColor, borderColor: riskColor + '33' }">
        <div class="risk-score-col">
          <div class="risk-label">Risk Score</div>
          <div class="risk-number" :style="{ color: riskColor }">{{ breach.result.risk_score }}</div>
          <div class="risk-level" :style="{ color: riskColor }">{{ breach.result.risk_level }}</div>
        </div>
        <div class="risk-divider" />
        <div class="risk-stats">
          <div class="risk-stat">
            <div class="risk-stat-num">{{ breach.result.total_found }}</div>
            <div class="risk-stat-label">Records found</div>
          </div>
          <div class="risk-stat">
            <div class="risk-stat-num">{{ breach.result.breaches?.length ?? 0 }}</div>
            <div class="risk-stat-label">Sources breached</div>
          </div>
        </div>
        <div class="risk-msg">{{ breach.result.message }}</div>
      </div>

      <div class="section" v-if="breach.result.breaches?.length > 0">
        <h2 class="section-title">Breached Sources</h2>
        <div class="breach-grid">
          <div
            v-for="(b, i) in breach.result.breaches"
            :key="i"
            class="breach-card"
            :style="{ animationDelay: i * 0.06 + 's' }"
          >
            <div class="bc-top">
              <span class="bc-icon">⬡</span>
              <span class="bc-name">{{ b.breach_name }}</span>
              <span class="bc-sev" :style="{
                color: b.severity >= 4 ? 'var(--crimson)' : b.severity === 3 ? 'var(--amber)' : 'var(--emerald)',
                background: b.severity >= 4 ? 'var(--crimson-dim)' : b.severity === 3 ? 'var(--amber-dim)' : 'var(--emerald-dim)',
              }">{{ b.severity }}/5</span>
            </div>
            <div class="bc-domain font-mono">{{ b.domain }}</div>
            <div class="bc-meta">
              <span>{{ b.pwn_count }} record(s)</span>
              <span v-if="b.is_critical" class="bc-critical">⚠ Passwords exposed</span>
            </div>
          </div>
        </div>
      </div>

      <div class="ai-section">
        <div class="ai-header">
          <div>
            <h2 class="section-title">AI Security Report</h2>
            <p class="section-sub">Personalised recommendations based on your exposure</p>
          </div>
          <button v-if="!breach.aiReport" class="ai-btn" :disabled="breach.isLoading" @click="getAiReport">
            <span v-if="breach.isLoading" class="btn-spinner" />
            <span v-else>Generate report ✦</span>
          </button>
        </div>
        <div v-if="breach.aiReport" class="ai-report">
          <div class="ai-report-label">✦ AI Analysis</div>
          <div class="ai-report-text">{{ breach.aiReport.report }}</div>
        </div>
        <div v-else class="ai-placeholder">Generate an AI report to receive personalised security recommendations.</div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page{animation:pageIn .3s ease both}
@keyframes pageIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.page-header{margin-bottom:36px}
.page-title{font-size:28px;font-weight:800;color:var(--text-0);letter-spacing:-.02em}
.page-sub{font-size:13px;color:var(--text-2);margin-top:4px}
.check-card{background:var(--obsidian);border:1px solid var(--border-md);border-radius:16px;padding:48px;display:grid;grid-template-columns:1fr 1.6fr;gap:60px;align-items:center}
.radar{width:180px;height:180px;position:relative;margin:0 auto}
.radar-ring{position:absolute;border-radius:50%;border:1px solid var(--gold-dim);animation:pulse 3s ease infinite}
.radar-ring:nth-child(1){inset:0;animation-delay:0s}
.radar-ring:nth-child(2){inset:20%;animation-delay:.4s}
.radar-ring:nth-child(3){inset:40%;animation-delay:.8s}
@keyframes pulse{0%,100%{opacity:.3}50%{opacity:.8}}
.radar-sweep{position:absolute;inset:0;border-radius:50%;background:conic-gradient(from 0deg,transparent 270deg,rgba(201,168,76,.3) 360deg);animation:sweep 2.5s linear infinite}
@keyframes sweep{to{transform:rotate(360deg)}}
.radar-center{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:28px;color:var(--gold);filter:drop-shadow(0 0 12px var(--gold));z-index:1}
.check-title{font-size:22px;font-weight:700;color:var(--text-0);margin-bottom:10px}
.check-desc{font-size:13px;color:var(--text-2);line-height:1.6;margin-bottom:24px}
.error-box{background:var(--crimson-dim);border:1px solid rgba(224,82,82,.25);border-radius:8px;padding:10px 14px;font-size:13px;color:var(--crimson);margin-bottom:16px;display:flex;align-items:center;gap:8px;font-family:var(--font-mono)}
.input-row{display:flex;gap:10px}
.input-row input{flex:1}
.scan-btn{background:var(--gold);color:var(--void);font-size:14px;font-weight:700;padding:0 24px;border-radius:8px;white-space:nowrap;flex-shrink:0;display:flex;align-items:center;gap:8px}
.scan-btn:hover:not(:disabled){background:var(--gold-light);box-shadow:0 6px 20px rgba(201,168,76,.25)}
.scan-btn:disabled{opacity:.5;cursor:not-allowed}
.check-note{font-size:11px;color:var(--text-3);margin-top:12px;font-family:var(--font-mono)}
.results{display:flex;flex-direction:column;gap:24px}
.results-header{display:flex;align-items:center;justify-content:space-between}
.results-email{font-size:15px;color:var(--gold);letter-spacing:.02em}
.reset-btn{background:none;font-size:12px;font-weight:600;color:var(--text-2);padding:0}
.reset-btn:hover{color:var(--text-0)}
.risk-hero{background:var(--obsidian);border:1px solid;border-radius:16px;padding:32px 36px;display:flex;align-items:center;gap:36px;position:relative;overflow:hidden}
.risk-score-col{text-align:center;flex-shrink:0}
.risk-label{font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--text-3);margin-bottom:8px}
.risk-number{font-size:64px;font-weight:800;line-height:1}
.risk-level{font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;margin-top:6px}
.risk-divider{width:1px;background:var(--border);align-self:stretch;flex-shrink:0}
.risk-stats{display:flex;gap:32px}
.risk-stat-num{font-size:32px;font-weight:800;color:var(--text-0)}
.risk-stat-label{font-size:11px;color:var(--text-3);margin-top:4px}
.risk-msg{position:absolute;bottom:16px;right:24px;font-size:11px;font-family:var(--font-mono);color:var(--text-3)}
.section{display:flex;flex-direction:column;gap:16px}
.section-title{font-size:16px;font-weight:700;color:var(--text-0)}
.section-sub{font-size:12px;color:var(--text-2);margin-top:3px}
.breach-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
.breach-card{background:var(--obsidian);border:1px solid var(--border);border-radius:12px;padding:18px;animation:cardIn .3s ease both;transition:border-color .15s}
.breach-card:hover{border-color:var(--border-md)}
@keyframes cardIn{from{opacity:0;transform:scale(.97)}to{opacity:1;transform:scale(1)}}
.bc-top{display:flex;align-items:center;gap:8px;margin-bottom:8px}
.bc-icon{color:var(--gold);font-size:12px}
.bc-name{font-size:14px;font-weight:700;color:var(--text-0);flex:1}
.bc-sev{font-size:10px;font-weight:800;padding:2px 8px;border-radius:20px;flex-shrink:0}
.bc-domain{font-size:11px;color:var(--text-3);margin-bottom:10px}
.bc-meta{display:flex;align-items:center;justify-content:space-between;font-size:11px;color:var(--text-2)}
.bc-critical{color:var(--crimson);font-weight:600}
.ai-section{background:var(--obsidian);border:1px solid var(--border-md);border-radius:16px;padding:28px}
.ai-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px}
.ai-btn{background:linear-gradient(135deg,#1a1a2a,#252535);border:1px solid var(--gold);color:var(--gold);font-size:13px;font-weight:700;padding:10px 20px;border-radius:8px;flex-shrink:0}
.ai-btn:hover:not(:disabled){background:var(--gold-dim);box-shadow:0 0 20px rgba(201,168,76,.15)}
.ai-btn:disabled{opacity:.5;cursor:not-allowed}
.ai-placeholder{font-size:13px;color:var(--text-3);text-align:center;padding:32px 0;font-family:var(--font-mono)}
.ai-report-label{font-size:10px;font-weight:700;letter-spacing:.1em;color:var(--gold);margin-bottom:12px}
.ai-report-text{font-size:14px;color:var(--text-1);line-height:1.75;white-space:pre-line;font-family:var(--font-mono)}
.btn-spinner{width:15px;height:15px;border:2px solid rgba(201,168,76,.3);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
</style>