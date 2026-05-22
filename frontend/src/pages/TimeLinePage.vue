<script setup>
import { onMounted, computed } from 'vue'
import { useBreachStore } from '../stores/breach.js'

const breach = useBreachStore()

onMounted(() => breach.fetchHistory())

const timeline = computed(() => {
  if (!breach.history.length) return []

  // Group breaches by year
  const groups = {}
  breach.history.forEach(b => {
    const year = b.breach_date
      ? new Date(b.breach_date).getFullYear()
      : new Date(b.checked_at).getFullYear()
    if (!groups[year]) groups[year] = []
    groups[year].push(b)
  })

  // Sort years descending
  return Object.keys(groups)
    .sort((a, b) => b - a)
    .map(year => ({ year, breaches: groups[year] }))
})

function sevColor(s) {
  if (s >= 4) return 'var(--crimson)'
  if (s === 3) return 'var(--amber)'
  return 'var(--emerald)'
}
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Breach Timeline</h1>
        <p class="page-sub">A visual history of your data exposure over time</p>
      </div>
    </div>

    <div v-if="breach.isLoading" class="loading-row">
      <span class="spinner" /> Loading timeline…
    </div>

    <div v-else-if="breach.history.length === 0" class="empty-state">
      <div class="empty-icon">◷</div>
      <p>No breach history yet.</p>
      <p class="empty-hint">Run a breach check to see your timeline.</p>
    </div>

    <div v-else class="timeline">
      <div
        v-for="(group, gi) in timeline"
        :key="group.year"
        class="timeline-group"
        :style="{ animationDelay: gi * 0.1 + 's' }"
      >
        <!-- Year marker -->
        <div class="year-marker">
          <div class="year-line" />
          <div class="year-badge">{{ group.year }}</div>
          <div class="year-line" />
        </div>

        <!-- Breaches in this year -->
        <div class="breach-items">
          <div
            v-for="(b, i) in group.breaches"
            :key="i"
            class="breach-item"
            :class="i % 2 === 0 ? 'breach-item--left' : 'breach-item--right'"
            :style="{ animationDelay: (gi * 0.1 + i * 0.06) + 's' }"
          >
            <div class="breach-dot" :style="{ background: sevColor(b.severity) }" />
            <div class="breach-content">
              <div class="breach-name">{{ b.breach_name }}</div>
              <div class="breach-domain font-mono">{{ b.domain }}</div>
              <div class="breach-footer">
                <span
                  class="sev-badge"
                  :style="{
                    color: sevColor(b.severity),
                    background: b.severity >= 4 ? 'var(--crimson-dim)' : b.severity === 3 ? 'var(--amber-dim)' : 'var(--emerald-dim)'
                  }"
                >
                  Severity {{ b.severity }}/5
                </span>
                <span v-if="b.is_critical" class="critical-flag">⚠ passwords</span>
              </div>
            </div>
          </div>
        </div>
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

.loading-row{display:flex;align-items:center;gap:10px;color:var(--text-2);font-size:13px;padding:40px 0}
.spinner{width:16px;height:16px;border:2px solid var(--border-md);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}

.empty-state{text-align:center;padding:80px 0;display:flex;flex-direction:column;align-items:center;gap:12px}
.empty-icon{font-size:40px;color:var(--text-3)}
.empty-state p{font-size:15px;color:var(--text-2)}
.empty-hint{font-size:13px;color:var(--text-3) !important}

.timeline{display:flex;flex-direction:column;gap:0}
.timeline-group{animation:fadeIn .4s ease both}
@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}

.year-marker{display:flex;align-items:center;gap:16px;margin:32px 0 24px}
.year-line{flex:1;height:1px;background:var(--border)}
.year-badge{font-size:13px;font-weight:800;font-family:var(--font-mono);color:var(--gold);background:var(--gold-dim);border:1px solid var(--gold);padding:4px 16px;border-radius:20px;flex-shrink:0}

.breach-items{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:0 16px;position:relative}
.breach-items::before{content:'';position:absolute;left:50%;top:0;bottom:0;width:1px;background:var(--border);transform:translateX(-50%)}

.breach-item{display:flex;align-items:flex-start;gap:10px;animation:itemIn .3s ease both}
@keyframes itemIn{from{opacity:0;transform:translateX(-8px)}to{opacity:1;transform:translateX(0)}}
.breach-item--right{flex-direction:row-reverse}
.breach-item--right .breach-content{text-align:right}

.breach-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;margin-top:4px;box-shadow:0 0 8px currentColor}
.breach-content{background:var(--obsidian);border:1px solid var(--border);border-radius:10px;padding:14px;flex:1;transition:border-color .15s}
.breach-content:hover{border-color:var(--border-md)}

.breach-name{font-size:14px;font-weight:700;color:var(--text-0);margin-bottom:2px}
.breach-domain{font-size:11px;color:var(--text-3);margin-bottom:8px}
.breach-footer{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.breach-item--right .breach-footer{justify-content:flex-end}

.sev-badge{font-size:10px;font-weight:800;padding:2px 8px;border-radius:20px;font-family:var(--font-mono)}
.critical-flag{font-size:10px;color:var(--crimson);font-weight:700;font-family:var(--font-mono)}
</style>