<script setup>
import { onMounted, ref, computed } from 'vue'
import api from '../utils/axios.js'

const breaches    = ref([])
const total       = ref(0)
const totalPages  = ref(1)
const currentPage = ref(1)
const limit       = ref(10)
const search      = ref('')
const loading     = ref(false)

onMounted(() => fetchBreaches())

async function fetchBreaches() {
  loading.value = true
  try {
    const res = await api.get('/breaches/my', {
      params: {
        page:   currentPage.value,
        limit:  limit.value,
        filter: search.value || undefined,
      }
    })
    breaches.value   = res.data.breaches   || []
    total.value      = res.data.total      || 0
    totalPages.value = res.data.total_pages || 1
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

async function goToPage(page) {
  if (page < 1 || page > totalPages.value) return
  currentPage.value = page
  await fetchBreaches()
}

async function onSearch() {
  currentPage.value = 1
  await fetchBreaches()
}

function sevColor(s) {
  if (s >= 4) return 'var(--crimson)'
  if (s === 3) return 'var(--amber)'
  return 'var(--emerald)'
}

function sevBg(s) {
  if (s >= 4) return 'var(--crimson-dim)'
  if (s === 3) return 'var(--amber-dim)'
  return 'var(--emerald-dim)'
}

function formatDate(d) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

const pages = computed(() => {
  const p = []
  for (let i = 1; i <= totalPages.value; i++) p.push(i)
  return p
})
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">Breach History</h1>
        <p class="page-sub">All breach sources linked to your account</p>
      </div>
      <div class="header-right">
        <input
          v-model="search"
          type="text"
          placeholder="Filter breaches…"
          class="search-input"
          @keydown.enter="onSearch"
        />
        <button class="filter-btn" @click="onSearch">Filter</button>
      </div>
    </div>

    <div v-if="loading" class="loading-row">
      <span class="spinner" /> Loading…
    </div>

    <div v-else-if="breaches.length === 0" class="empty-state">
      <div class="empty-icon">◷</div>
      <p>No breach history yet.</p>
      <p class="empty-hint">Run a breach check to populate your history.</p>
    </div>

    <div v-else class="table-wrap">
      <div class="table-meta">
        Showing <span class="gold">{{ breaches.length }}</span>
        of <span class="gold">{{ total }}</span> total results
        — Page {{ currentPage }} of {{ totalPages }}
      </div>

      <div class="breach-table">
        <div class="table-head">
          <div>Source</div>
          <div>Domain</div>
          <div>Email checked</div>
          <div>Records</div>
          <div>Severity</div>
          <div>Date</div>
        </div>

        <div
          v-for="(b, i) in breaches"
          :key="i"
          class="table-row"
          :style="{ animationDelay: i * 0.03 + 's' }"
        >
          <div class="row-name">
            <span class="row-icon">⬡</span>
            {{ b.breach_name }}
          </div>
          <div class="font-mono row-muted">{{ b.domain }}</div>
          <div class="font-mono row-muted small">{{ b.email || '—' }}</div>
          <div class="font-mono">{{ b.pwn_count }}</div>
          <div>
            <span class="sev-badge" :style="{ color: sevColor(b.severity), background: sevBg(b.severity) }">
              {{ b.severity }}/5
            </span>
          </div>
          <div class="font-mono row-muted small">{{ formatDate(b.checked_at) }}</div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="pagination" v-if="totalPages > 1">
        <button
          class="page-btn"
          :disabled="currentPage === 1"
          @click="goToPage(currentPage - 1)"
        >← Prev</button>

        <button
          v-for="p in pages"
          :key="p"
          class="page-btn"
          :class="{ active: p === currentPage }"
          @click="goToPage(p)"
        >{{ p }}</button>

        <button
          class="page-btn"
          :disabled="currentPage === totalPages"
          @click="goToPage(currentPage + 1)"
        >Next →</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page{animation:pageIn .3s ease both}
@keyframes pageIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.page-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:32px;gap:24px;flex-wrap:wrap}
.page-title{font-size:28px;font-weight:800;color:var(--text-0);letter-spacing:-.02em}
.page-sub{font-size:13px;color:var(--text-2);margin-top:4px}
.header-right{display:flex;align-items:center;gap:8px}
.search-input{width:220px;font-size:13px}
.filter-btn{background:var(--gold);color:var(--void);font-size:13px;font-weight:700;padding:0 16px;border-radius:8px;height:42px}
.filter-btn:hover{background:var(--gold-light)}
.loading-row{display:flex;align-items:center;gap:10px;color:var(--text-2);font-size:13px;padding:40px 0}
.spinner{width:16px;height:16px;border:2px solid var(--border-md);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
.empty-state{text-align:center;padding:80px 0;display:flex;flex-direction:column;align-items:center;gap:12px}
.empty-icon{font-size:40px;color:var(--text-3)}
.empty-state p{font-size:15px;color:var(--text-2)}
.empty-hint{font-size:13px;color:var(--text-3) !important}
.table-wrap{display:flex;flex-direction:column;gap:12px}
.table-meta{font-size:12px;color:var(--text-3);font-family:var(--font-mono)}
.gold{color:var(--gold)}
.breach-table{background:var(--obsidian);border:1px solid var(--border);border-radius:12px;overflow:hidden}
.table-head{display:grid;grid-template-columns:2fr 1.5fr 2fr 1fr 1fr 1.5fr;padding:10px 20px;font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-3);border-bottom:1px solid var(--border);background:var(--surface)}
.table-row{display:grid;grid-template-columns:2fr 1.5fr 2fr 1fr 1fr 1.5fr;padding:14px 20px;font-size:13px;color:var(--text-1);border-bottom:1px solid var(--border);animation:rowIn .3s ease both;transition:background .12s;align-items:center}
.table-row:last-child{border-bottom:none}
.table-row:hover{background:var(--surface)}
@keyframes rowIn{from{opacity:0}to{opacity:1}}
.row-name{display:flex;align-items:center;gap:8px;font-weight:600}
.row-icon{color:var(--gold);font-size:11px;flex-shrink:0}
.row-muted{color:var(--text-3)}
.small{font-size:11px}
.sev-badge{font-size:10px;font-weight:800;padding:3px 10px;border-radius:20px;font-family:var(--font-mono)}

/* Pagination */
.pagination{display:flex;align-items:center;gap:4px;justify-content:center;padding-top:8px}
.page-btn{background:var(--obsidian);border:1px solid var(--border);color:var(--text-2);font-size:13px;font-weight:600;padding:7px 14px;border-radius:8px;transition:all .15s;font-family:var(--font-mono)}
.page-btn:hover:not(:disabled){border-color:var(--gold);color:var(--gold)}
.page-btn.active{background:var(--gold-dim);border-color:var(--gold);color:var(--gold-light)}
.page-btn:disabled{opacity:.3;cursor:not-allowed}
</style>