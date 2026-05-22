<script setup>
import { onMounted, onBeforeUnmount, ref, computed, watch } from 'vue'
import { useBreachStore } from '../stores/breach.js'
import { useAuthStore } from '../stores/auth.js'
import { useRoute } from 'vue-router'
import api from '../utils/axios.js'

const breach  = useBreachStore()
const auth    = useAuthStore()
const route   = useRoute()
const search  = ref('')
const tab     = ref('breaches')
const users   = ref([])
const uSearch = ref('')
const uLoad   = ref(false)

const panel          = ref(false)
const panelUser      = ref(null)
const panelLoading   = ref(false)
const panelBreaches  = ref([])
const panelRisk      = ref(null)
const editEmail      = ref('')
const editPassword   = ref('')
const editRole       = ref('')
const editSaving     = ref(false)
const editError      = ref('')
const editSuccess    = ref('')
const selectedBreach = ref(null)

onMounted(async () => {
  await breach.fetchAllBreaches()
  await fetchUsers()
})

// ✅ FIX: Clean up ALL overlay state before component unmounts
//    This prevents the overlay from lingering over the next page
onBeforeUnmount(() => {
  panel.value          = false
  selectedBreach.value = null
  panelUser.value      = null
  document.body.style.overflow = ''
})

// ✅ FIX: Also close on route change (e.g. programmatic navigation)
watch(() => route.path, () => {
  panel.value          = false
  selectedBreach.value = null
  panelUser.value      = null
  document.body.style.overflow = ''
})

// ✅ FIX: Lock body scroll when overlay is open so background doesn't scroll
watch([panel, selectedBreach], ([p, b]) => {
  document.body.style.overflow = (p || b) ? 'hidden' : ''
})

async function fetchUsers() {
  uLoad.value = true
  try {
    const res   = await api.get('/admin/users')
    users.value = res.data.users || []
  } catch (e) {
    console.error(e)
  } finally {
    uLoad.value = false
  }
}

async function openPanel(user) {
  panel.value          = true
  panelUser.value      = user
  panelLoading.value   = true
  panelBreaches.value  = []
  panelRisk.value      = null
  editEmail.value      = user.email
  editPassword.value   = ''
  editRole.value       = user.role
  editError.value      = ''
  editSuccess.value    = ''
  selectedBreach.value = null

  try {
    const res           = await api.get(`/admin/users/${user.id}/profile`)
    panelBreaches.value = res.data.breaches   || []
    panelRisk.value     = res.data.risk_score || null
    panelUser.value     = res.data.user       || user
  } catch (e) {
    editError.value = e.response?.data?.error || 'Failed to load user profile'
  } finally {
    panelLoading.value = false
  }
}

function closePanel() {
  panel.value          = false
  panelUser.value      = null
  selectedBreach.value = null
}

async function saveProfile() {
  editError.value   = ''
  editSuccess.value = ''
  editSaving.value  = true
  try {
    const payload = { email: editEmail.value, role: editRole.value }
    if (editPassword.value) payload.password = editPassword.value

    const res = await api.put(`/admin/users/${panelUser.value.id}/profile`, payload)

    const idx = users.value.findIndex(u => u.id === panelUser.value.id)
    if (idx !== -1) {
      users.value[idx].email = res.data.user.email
      users.value[idx].role  = res.data.user.role
    }
    panelUser.value    = { ...panelUser.value, ...res.data.user }
    editSuccess.value  = 'Saved successfully'
    editPassword.value = ''
  } catch (e) {
    editError.value = e.response?.data?.error || 'Failed to save'
  } finally {
    editSaving.value = false
  }
}

async function toggleRole(user) {
  const newRole = user.role === 'admin' ? 'user' : 'admin'
  try {
    await api.put(`/admin/users/${user.id}/role`, { role: newRole })
    user.role = newRole
  } catch (e) {
    alert(e.response?.data?.error || 'Failed to update role')
  }
}

async function deleteUser(user) {
  if (!confirm(`Delete ${user.email}? This cannot be undone.`)) return
  try {
    await api.delete(`/admin/users/${user.id}`)
    users.value = users.value.filter(u => u.id !== user.id)
    if (panelUser.value?.id === user.id) closePanel()
  } catch (e) {
    alert(e.response?.data?.error || 'Failed to delete user')
  }
}

const filteredBreaches = computed(() =>
  breach.allBreaches.filter(b =>
    !search.value ||
    b.breach_name?.toLowerCase().includes(search.value.toLowerCase()) ||
    b.domain?.toLowerCase().includes(search.value.toLowerCase())
  )
)

const filteredUsers = computed(() =>
  users.value.filter(u =>
    !uSearch.value ||
    u.email.toLowerCase().includes(uSearch.value.toLowerCase()) ||
    u.role.toLowerCase().includes(uSearch.value.toLowerCase())
  )
)

const totalSevere = computed(() =>
  breach.allBreaches.filter(b => b.severity >= 4).length
)

const riskColor = computed(() => {
  const l = panelRisk.value?.risk_level
  if (l === 'HIGH')   return 'var(--crimson)'
  if (l === 'MEDIUM') return 'var(--amber)'
  return 'var(--emerald)'
})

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
function isOwnAccount(user) {
  return user?.id === auth.user?.id
}
</script>

<template>
  <div class="page">
    <div class="page-header">
      <div>
        <h1 class="page-title">
          Admin Panel
          <span class="admin-badge">ADMIN</span>
        </h1>
        <p class="page-sub">System-wide management</p>
      </div>
    </div>

    <div class="admin-stats">
      <div class="astat">
        <div class="astat-label">Total Breaches</div>
        <div class="astat-num gold">{{ breach.allBreaches.length }}</div>
      </div>
      <div class="astat">
        <div class="astat-label">Critical (4+)</div>
        <div class="astat-num" style="color:var(--crimson)">{{ totalSevere }}</div>
      </div>
      <div class="astat">
        <div class="astat-label">Total Users</div>
        <div class="astat-num" style="color:var(--emerald)">{{ users.length }}</div>
      </div>
      <div class="astat">
        <div class="astat-label">Total Records</div>
        <div class="astat-num">{{ breach.allBreaches.reduce((s, b) => s + (b.pwn_count || 0), 0).toLocaleString() }}</div>
      </div>
    </div>

    <div class="tabs">
      <button class="tab-btn" :class="{ active: tab === 'breaches' }" @click="tab = 'breaches'">⬡ Breaches</button>
      <button class="tab-btn" :class="{ active: tab === 'users' }"   @click="tab = 'users'">◈ Users</button>
    </div>

    <!-- Breaches Tab -->
    <div v-if="tab === 'breaches'">
      <div class="tab-toolbar">
        <input v-model="search" type="text" placeholder="Search breaches…" class="search-input" />
        <span class="table-meta">Showing <span class="gold">{{ filteredBreaches.length }}</span> of {{ breach.allBreaches.length }}</span>
      </div>
      <div v-if="breach.isLoading" class="loading-row"><span class="spinner" /> Loading…</div>
      <div v-else class="breach-table">
        <div class="table-head" style="grid-template-columns:2fr 1.5fr 1fr 1fr 1fr 1fr 1.2fr">
          <div>Breach Name</div><div>Domain</div><div>Records</div>
          <div>Severity</div><div>Critical</div><div>Verified</div><div>Added</div>
        </div>
        <div
          v-for="(b, i) in filteredBreaches" :key="b.id"
          class="table-row clickable"
          style="grid-template-columns:2fr 1.5fr 1fr 1fr 1fr 1fr 1.2fr"
          :style="{ animationDelay: i * 0.02 + 's' }"
          @click="selectedBreach = b"
        >
          <div class="row-name">
            <span class="row-dot" :style="{ background: sevColor(b.severity) }" />
            {{ b.breach_name }}
          </div>
          <div class="font-mono muted">{{ b.domain }}</div>
          <div class="font-mono">{{ b.pwn_count?.toLocaleString() }}</div>
          <div><span class="sev-badge" :style="{ color: sevColor(b.severity), background: sevBg(b.severity) }">{{ b.severity }}/5</span></div>
          <div><span v-if="b.is_critical" class="flag flag--crit">⚠ Yes</span><span v-else class="flag flag--no">No</span></div>
          <div><span v-if="b.is_verified" class="flag flag--ok">✓</span><span v-else class="flag flag--no">—</span></div>
          <div class="font-mono muted small">{{ formatDate(b.created_at) }}</div>
        </div>
        <div v-if="filteredBreaches.length === 0" class="no-results">No breaches found.</div>
      </div>
    </div>

    <!-- Users Tab -->
    <div v-if="tab === 'users'">
      <div class="tab-toolbar">
        <input v-model="uSearch" type="text" placeholder="Search users…" class="search-input" />
        <span class="table-meta">Showing <span class="gold">{{ filteredUsers.length }}</span> of {{ users.length }}</span>
      </div>
      <div v-if="uLoad" class="loading-row"><span class="spinner" /> Loading users…</div>
      <div v-else class="breach-table">
        <div class="table-head" style="grid-template-columns:2fr 1fr 1.5fr 1fr 1fr 1fr">
          <div>Email</div><div>Role</div><div>Joined</div>
          <div>View</div><div>Change Role</div><div>Delete</div>
        </div>
        <div
          v-for="(u, i) in filteredUsers" :key="u.id"
          class="table-row"
          style="grid-template-columns:2fr 1fr 1.5fr 1fr 1fr 1fr"
          :style="{ animationDelay: i * 0.03 + 's' }"
        >
          <div class="row-name font-mono">
            <span class="user-dot" />
            {{ u.email }}
            <span v-if="isOwnAccount(u)" class="you-badge">you</span>
          </div>
          <div>
            <span class="role-badge" :class="u.role === 'admin' ? 'role--admin' : 'role--user'">{{ u.role }}</span>
          </div>
          <div class="font-mono muted small">{{ formatDate(u.created_at) }}</div>
          <div><button class="action-btn action-btn--view" @click="openPanel(u)">View →</button></div>
          <div>
            <button class="action-btn action-btn--role" :disabled="isOwnAccount(u)" @click="toggleRole(u)">
              {{ u.role === 'admin' ? '→ user' : '→ admin' }}
            </button>
          </div>
          <div>
            <button class="action-btn action-btn--delete" :disabled="isOwnAccount(u)" @click="deleteUser(u)">Delete</button>
          </div>
        </div>
        <div v-if="filteredUsers.length === 0" class="no-results">No users found.</div>
      </div>
    </div>
  </div>

  <!--
    ✅ FIX: <Teleport to="body"> moves the overlay OUT of the component's DOM subtree
       and attaches it directly to <body>. This means:
       1. It won't inherit any overflow:hidden or z-index stacking from parent layouts
       2. Vue still controls its lifecycle — it's destroyed when this component unmounts
       3. It CANNOT block pointer events on the page underneath after navigation
       4. No more blank page on navigate-away
  -->
  <Teleport to="body">
    <div v-if="panel || selectedBreach" class="overlay-host">

      <!-- User Side Panel -->
      <div v-if="panel" class="overlay" @click.self="closePanel">
        <div class="side-panel">
          <div class="panel-header">
            <div class="panel-avatar">{{ panelUser?.email?.[0]?.toUpperCase() }}</div>
            <div class="panel-title-block">
              <div class="panel-email">{{ panelUser?.email }}</div>
              <span class="role-badge" :class="panelUser?.role === 'admin' ? 'role--admin' : 'role--user'">
                {{ panelUser?.role }}
              </span>
            </div>
            <button class="close-btn" @click="closePanel">✕</button>
          </div>

          <div v-if="panelLoading" class="panel-loading"><span class="spinner" /> Loading profile…</div>

          <div v-else class="panel-body">
            <div class="panel-section">
              <div class="section-label">Risk Score</div>
              <div class="risk-row">
                <span class="risk-num" :style="{ color: riskColor }">{{ panelRisk?.score ?? 0 }}</span>
                <span class="risk-badge" :style="{ color: riskColor }">{{ panelRisk?.risk_level ?? 'UNKNOWN' }}</span>
                <span class="risk-count muted">{{ panelBreaches.length }} breach{{ panelBreaches.length !== 1 ? 'es' : '' }}</span>
              </div>
            </div>

            <div class="panel-section">
              <div class="section-label">Edit Profile</div>
              <div v-if="editError"   class="form-msg form-msg--err">{{ editError }}</div>
              <div v-if="editSuccess" class="form-msg form-msg--ok">{{ editSuccess }}</div>
              <div class="edit-form">
                <div class="field">
                  <label class="field-label">Email</label>
                  <input v-model="editEmail" type="email" />
                </div>
                <div class="field">
                  <label class="field-label">New Password <span class="muted">(leave blank to keep)</span></label>
                  <input v-model="editPassword" type="password" placeholder="••••••••" />
                </div>
                <div class="field">
                  <label class="field-label">Role</label>
                  <select v-model="editRole" class="role-select">
                    <option value="user">user</option>
                    <option value="admin">admin</option>
                  </select>
                </div>
                <button class="save-btn" :disabled="editSaving" @click="saveProfile">
                  <span v-if="editSaving" class="spinner" />
                  <span v-else>Save changes</span>
                </button>
              </div>
            </div>

            <div class="panel-section">
              <div class="section-label">Breach History ({{ panelBreaches.length }})</div>
              <div v-if="panelBreaches.length === 0" class="empty-hint">No breaches on record.</div>
              <div v-else class="breach-mini-list">
                <div
                  v-for="b in panelBreaches" :key="b.id"
                  class="breach-mini-row"
                  @click="selectedBreach = b"
                >
                  <span class="mini-dot" :style="{ background: sevColor(b.severity) }" />
                  <span class="mini-name">{{ b.breach_name }}</span>
                  <span class="mini-sev" :style="{ color: sevColor(b.severity) }">{{ b.severity }}/5</span>
                  <span class="mini-date muted">{{ formatDate(b.checked_at || b.created_at) }}</span>
                </div>
              </div>
            </div>

            <div class="panel-section danger-zone">
              <div class="section-label" style="color:var(--crimson)">Danger Zone</div>
              <button
                class="action-btn action-btn--delete"
                style="width:100%;justify-content:center;padding:10px"
                :disabled="isOwnAccount(panelUser)"
                @click="deleteUser(panelUser)"
              >Delete this account</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Breach Detail Modal -->
      <div v-if="selectedBreach" class="overlay" @click.self="selectedBreach = null">
        <div class="breach-modal">
          <div class="modal-header">
            <div class="modal-title">{{ selectedBreach.breach_name }}</div>
            <button class="close-btn" @click="selectedBreach = null">✕</button>
          </div>
          <div class="modal-body">
            <div class="detail-grid">
              <div class="detail-item">
                <div class="detail-label">Domain</div>
                <div class="detail-val font-mono">{{ selectedBreach.domain || '—' }}</div>
              </div>
              <div class="detail-item">
                <div class="detail-label">Severity</div>
                <div class="detail-val" :style="{ color: sevColor(selectedBreach.severity) }">{{ selectedBreach.severity }}/5</div>
              </div>
              <div class="detail-item">
                <div class="detail-label">Records Exposed</div>
                <div class="detail-val font-mono">{{ selectedBreach.pwn_count?.toLocaleString() || '—' }}</div>
              </div>
              <div class="detail-item">
                <div class="detail-label">Breach Date</div>
                <div class="detail-val font-mono">{{ formatDate(selectedBreach.breach_date) }}</div>
              </div>
              <div class="detail-item">
                <div class="detail-label">Critical</div>
                <div class="detail-val" :style="{ color: selectedBreach.is_critical ? 'var(--crimson)' : 'var(--emerald)' }">
                  {{ selectedBreach.is_critical ? '⚠ Yes' : 'No' }}
                </div>
              </div>
              <div class="detail-item">
                <div class="detail-label">Verified</div>
                <div class="detail-val" :style="{ color: selectedBreach.is_verified ? 'var(--emerald)' : 'var(--text-3)' }">
                  {{ selectedBreach.is_verified ? '✓ Verified' : 'Unverified' }}
                </div>
              </div>
            </div>
            <div class="detail-item" style="margin-top:16px">
              <div class="detail-label">Data Classes</div>
              <div class="tags">
                <span
                  v-for="cls in (typeof selectedBreach.data_classes === 'string'
                    ? JSON.parse(selectedBreach.data_classes || '[]')
                    : (selectedBreach.data_classes || []))"
                  :key="cls"
                  class="tag"
                >{{ cls }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </Teleport>
</template>

<style scoped>
.page{animation:pageIn .3s ease both}
@keyframes pageIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.page-header{margin-bottom:24px}
.page-title{font-size:28px;font-weight:800;color:var(--text-0);letter-spacing:-.02em;display:flex;align-items:center;gap:12px}
.admin-badge{font-size:10px;font-weight:800;letter-spacing:.12em;padding:4px 10px;background:var(--crimson-dim);color:var(--crimson);border-radius:20px;border:1px solid rgba(224,82,82,.2)}
.page-sub{font-size:13px;color:var(--text-2);margin-top:4px}
.admin-stats{display:flex;gap:16px;margin-bottom:24px}
.astat{background:var(--obsidian);border:1px solid var(--border);border-radius:12px;padding:20px 28px;flex:1}
.astat-label{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-3);margin-bottom:8px}
.astat-num{font-size:36px;font-weight:800;color:var(--text-0);line-height:1}
.gold{color:var(--gold)}
.tabs{display:flex;gap:4px;margin-bottom:20px;background:var(--obsidian);border:1px solid var(--border);border-radius:10px;padding:4px;width:fit-content}
.tab-btn{background:none;font-size:13px;font-weight:600;color:var(--text-2);padding:8px 20px;border-radius:7px;transition:all .15s}
.tab-btn:hover{color:var(--text-1)}
.tab-btn.active{background:var(--gold-dim);color:var(--gold-light)}
.tab-toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;gap:16px}
.search-input{width:260px;font-size:13px}
.table-meta{font-size:12px;color:var(--text-3);font-family:var(--font-mono)}
.loading-row{display:flex;align-items:center;gap:10px;color:var(--text-2);font-size:13px;padding:40px 0}
.spinner{width:16px;height:16px;border:2px solid var(--border-md);border-top-color:var(--gold);border-radius:50%;animation:spin .6s linear infinite;display:inline-block}
@keyframes spin{to{transform:rotate(360deg)}}
.breach-table{background:var(--obsidian);border:1px solid var(--border);border-radius:12px;overflow:hidden}
.table-head{display:grid;padding:10px 20px;font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-3);border-bottom:1px solid var(--border);background:var(--surface)}
.table-row{display:grid;padding:13px 20px;font-size:13px;color:var(--text-1);border-bottom:1px solid var(--border);animation:rowIn .3s ease both;transition:background .12s;align-items:center}
.table-row:last-child{border-bottom:none}
.table-row:hover{background:var(--surface)}
.table-row.clickable{cursor:pointer}
@keyframes rowIn{from{opacity:0}to{opacity:1}}
.row-name{display:flex;align-items:center;gap:8px;font-weight:600}
.row-dot{width:6px;height:6px;border-radius:50%;flex-shrink:0}
.user-dot{width:6px;height:6px;border-radius:50%;background:var(--emerald);flex-shrink:0}
.you-badge{font-size:9px;font-weight:800;padding:2px 7px;background:var(--gold-dim);color:var(--gold);border-radius:10px;letter-spacing:.06em}
.muted{color:var(--text-3)}
.small{font-size:11px}
.sev-badge{font-size:10px;font-weight:800;padding:3px 10px;border-radius:20px;font-family:var(--font-mono)}
.flag{font-size:11px;font-weight:700;font-family:var(--font-mono)}
.flag--crit{color:var(--crimson)}
.flag--ok{color:var(--emerald)}
.flag--no{color:var(--text-3)}
.role-badge{font-size:10px;font-weight:800;padding:3px 10px;border-radius:20px;font-family:var(--font-mono);letter-spacing:.06em}
.role--admin{background:var(--crimson-dim);color:var(--crimson)}
.role--user{background:var(--gold-dim);color:var(--gold)}
.action-btn{font-size:11px;font-weight:700;padding:5px 12px;border-radius:6px;font-family:var(--font-mono)}
.action-btn:disabled{opacity:.35;cursor:not-allowed}
.action-btn--view{background:var(--surface);color:var(--text-1);border:1px solid var(--border)}
.action-btn--view:hover:not(:disabled){border-color:var(--gold);color:var(--gold)}
.action-btn--role{background:var(--gold-dim);color:var(--gold)}
.action-btn--role:hover:not(:disabled){background:var(--gold);color:var(--void)}
.action-btn--delete{background:var(--crimson-dim);color:var(--crimson)}
.action-btn--delete:hover:not(:disabled){background:var(--crimson);color:white}
.no-results{text-align:center;padding:40px;font-size:13px;color:var(--text-3);font-family:var(--font-mono)}

/* ============================================================
   OVERLAY STYLES — scoped but applied via Teleport to <body>
   Vue's scoped CSS still applies because the component owns
   these elements even though they're teleported to <body>
   ============================================================ */
.overlay-host{position:fixed;inset:0;z-index:9999}
/* ✅ NO pointer-events tricks needed — Teleport handles isolation */
.overlay{position:absolute;inset:0;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);display:flex;justify-content:flex-end}
.side-panel{width:480px;height:100vh;background:var(--abyss);border-left:1px solid var(--border-md);display:flex;flex-direction:column;overflow:hidden;animation:slideIn .25s ease}
@keyframes slideIn{from{transform:translateX(100%)}to{transform:translateX(0)}}
.panel-header{display:flex;align-items:center;gap:14px;padding:24px;border-bottom:1px solid var(--border);flex-shrink:0}
.panel-avatar{width:44px;height:44px;background:var(--gold-dim);border:1px solid var(--gold);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800;color:var(--gold);flex-shrink:0}
.panel-title-block{flex:1;min-width:0;display:flex;flex-direction:column;gap:6px}
.panel-email{font-size:14px;font-weight:700;color:var(--text-0);font-family:var(--font-mono);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.close-btn{background:none;color:var(--text-3);font-size:16px;padding:4px 8px;border-radius:6px;flex-shrink:0}
.close-btn:hover{background:var(--surface);color:var(--text-0)}
.panel-loading{display:flex;align-items:center;gap:10px;padding:40px 24px;color:var(--text-2);font-size:13px}
.panel-body{flex:1;overflow-y:auto;padding:0 24px 24px}
.panel-section{padding:20px 0;border-bottom:1px solid var(--border)}
.panel-section:last-child{border-bottom:none}
.section-label{font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--text-3);margin-bottom:14px}
.risk-row{display:flex;align-items:center;gap:14px}
.risk-num{font-size:40px;font-weight:800;line-height:1}
.risk-badge{font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
.risk-count{font-size:12px;font-family:var(--font-mono);margin-left:auto}
.edit-form{display:flex;flex-direction:column;gap:14px}
.field{display:flex;flex-direction:column;gap:6px}
.field-label{font-size:11px;font-weight:600;letter-spacing:.08em;color:var(--text-2);text-transform:uppercase}
.role-select{background:var(--surface);border:1px solid var(--border);color:var(--text-0);padding:10px 14px;border-radius:8px;font-size:13px;width:100%}
.role-select:focus{border-color:var(--gold);outline:none}
.save-btn{background:var(--gold);color:var(--void);font-size:13px;font-weight:700;padding:12px;border-radius:8px;display:flex;align-items:center;justify-content:center;gap:8px}
.save-btn:hover:not(:disabled){background:var(--gold-light);transform:translateY(-1px)}
.save-btn:disabled{opacity:.5;cursor:not-allowed}
.form-msg{padding:10px 14px;border-radius:8px;font-size:13px;font-family:var(--font-mono);margin-bottom:4px}
.form-msg--err{background:var(--crimson-dim);color:var(--crimson);border:1px solid rgba(224,82,82,.2)}
.form-msg--ok{background:rgba(76,175,130,.08);color:var(--emerald);border:1px solid rgba(76,175,130,.2)}
.breach-mini-list{display:flex;flex-direction:column;gap:4px}
.breach-mini-row{display:flex;align-items:center;gap:10px;padding:10px 12px;background:var(--obsidian);border:1px solid var(--border);border-radius:8px;cursor:pointer;transition:border-color .15s}
.breach-mini-row:hover{border-color:var(--border-md)}
.mini-dot{width:6px;height:6px;border-radius:50%;flex-shrink:0}
.mini-name{flex:1;font-size:13px;font-weight:600;color:var(--text-0)}
.mini-sev{font-size:11px;font-family:var(--font-mono);font-weight:700}
.mini-date{font-size:11px;font-family:var(--font-mono)}
.empty-hint{font-size:13px;color:var(--text-3);font-family:var(--font-mono)}
.danger-zone{border-color:rgba(224,82,82,.15)}
.breach-modal{width:520px;max-height:80vh;background:var(--abyss);border:1px solid var(--border-md);border-radius:16px;overflow:hidden;animation:modalIn .2s ease;align-self:center;margin:auto}
@keyframes modalIn{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid var(--border)}
.modal-title{font-size:18px;font-weight:800;color:var(--text-0)}
.modal-body{padding:24px;overflow-y:auto}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.detail-item{display:flex;flex-direction:column;gap:6px}
.detail-label{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-3)}
.detail-val{font-size:14px;font-weight:600;color:var(--text-0)}
.tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:4px}
.tag{font-size:11px;font-weight:600;padding:3px 10px;background:var(--gold-dim);color:var(--gold);border-radius:20px;font-family:var(--font-mono)}
.font-mono{font-family:var(--font-mono)}
</style>