<template>
  <div class="admin-page">
    <div class="admin-header">
      <h1 class="admin-title">Modération — Signalements</h1>
      <div class="admin-filters">
        <button
          v-for="f in filters"
          :key="f.value"
          class="admin-filter-btn"
          :class="{ 'admin-filter-btn--active': statusFilter === f.value }"
          @click="setFilter(f.value)"
        >
          {{ f.label }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="loading-page"><div class="spinner"></div></div>

    <template v-else>
      <div v-if="reports.length === 0" class="empty-state">
        <p>Aucun signalement {{ statusFilter !== 'all' ? `« ${filters.find(f => f.value === statusFilter).label} »` : '' }}.</p>
      </div>

      <div v-else class="admin-report-list">
        <div v-for="report in reports" :key="report.id" class="admin-report-card" :class="`admin-report-card--${report.status}`">
          <div class="admin-report-meta">
            <span class="admin-report-badge" :class="`admin-report-badge--${report.status}`">{{ statusLabel(report.status) }}</span>
            <span class="admin-report-type">{{ contentType(report.reportable_type) }}</span>
            <span class="admin-report-reason">{{ reasonLabel(report.reason) }}</span>
            <span class="admin-report-date">{{ formatDate(report.created_at) }}</span>
          </div>

          <div class="admin-report-body">
            <div class="admin-report-content">
              <span class="admin-report-reporter">
                Signalé par <strong>{{ report.user?.name || 'Anonyme' }}</strong>
              </span>
              <p v-if="report.details" class="admin-report-details">"{{ report.details }}"</p>
            </div>

            <div class="admin-report-preview" v-if="report.reportable">
              <RouterLink
                v-if="report.reportable_type?.includes('Question')"
                :to="`/questions/${report.reportable.slug}`"
                target="_blank"
                class="admin-report-link"
              >
                {{ report.reportable.title }}
              </RouterLink>
              <RouterLink v-else :to="`/questions/${report.reportable.question?.slug}`" target="_blank" class="admin-report-link">
                {{ report.reportable.body?.replace(/[#*`]/g, '').slice(0, 120) }}…
              </RouterLink>
            </div>
            <div v-else class="admin-report-preview"><em>Contenu supprimé</em></div>
          </div>

          <div class="admin-report-actions">
            <button
              v-if="report.status !== 'reviewed'"
              class="admin-action-btn admin-action-btn--review"
              :disabled="updating === report.id"
              @click="updateStatus(report, 'reviewed')"
            >
              <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
              Marquer comme traité
            </button>
            <button
              v-if="report.status !== 'dismissed'"
              class="admin-action-btn admin-action-btn--dismiss"
              :disabled="updating === report.id"
              @click="updateStatus(report, 'dismissed')"
            >
              <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
              Rejeter
            </button>
          </div>
        </div>
      </div>

      <div v-if="meta.last_page > 1" class="pagination" style="margin-top:24px">
        <button class="page-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
        </button>
        <span class="page-info">{{ meta.current_page }} / {{ meta.last_page }}</span>
        <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
        </button>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'

const router = useRouter()
const auth   = useAuthStore()
const notify = useNotificationsStore()

const reports      = ref([])
const loading      = ref(true)
const updating     = ref(null)
const statusFilter = ref('all')
const meta         = ref({ current_page: 1, last_page: 1 })

const filters = [
  { value: 'all',       label: 'Tous' },
  { value: 'pending',   label: 'En attente' },
  { value: 'reviewed',  label: 'Traités' },
  { value: 'dismissed', label: 'Rejetés' },
]

const reasonLabels = {
  spam:          'Spam',
  inappropriate: 'Inapproprié',
  offensive:     'Offensant',
  duplicate:     'Doublon',
  misleading:    'Trompeur',
  other:         'Autre',
}

const statusLabels = {
  pending:   'En attente',
  reviewed:  'Traité',
  dismissed: 'Rejeté',
}

function reasonLabel(r) { return reasonLabels[r] || r }
function statusLabel(s) { return statusLabels[s] || s }
function contentType(t) { return t?.includes('Question') ? 'Question' : 'Réponse' }
function formatDate(d) {
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

async function load(page = 1) {
  loading.value = true
  try {
    const params = { page }
    if (statusFilter.value !== 'all') params.status = statusFilter.value
    const { data } = await api.get('/admin/reports', { params })
    reports.value = data.data
    meta.value    = data.meta
  } catch (e) {
    if (e.response?.status === 403) {
      router.replace('/')
    }
  } finally {
    loading.value = false
  }
}

function setFilter(value) {
  statusFilter.value = value
  load(1)
}

async function updateStatus(report, status) {
  updating.value = report.id
  try {
    await api.put(`/admin/reports/${report.id}`, { status })
    report.status = status
    notify.add(status === 'reviewed' ? 'Signalement marqué comme traité.' : 'Signalement rejeté.')
  } catch {
    notify.add('Impossible de mettre à jour.', 'error')
  } finally {
    updating.value = null
  }
}

onMounted(() => {
  if (!auth.user?.is_admin) {
    router.replace('/')
    return
  }
  load()
})
</script>
