<template>
  <div v-if="loading" class="loading-page"><div class="spinner"></div></div>
  <div v-else-if="user" class="page-user">

    <!-- Hero -->
    <div class="user-hero">
      <div class="user-hero-banner"></div>
      <div class="user-hero-body">
        <img :src="user.avatar_url" class="user-avatar-xl" :alt="user.name" />
        <div class="user-hero-inner">
          <div class="user-info">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
              <h1 class="user-name">{{ user.name }}</h1>
              <button v-if="isOwnProfile" class="btn-edit-profile" @click="openEdit">
                <svg viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
                Modifier le profil
              </button>
            </div>
            <p class="user-username">@{{ user.username }}</p>
            <p v-if="user.bio" class="user-bio">{{ user.bio }}</p>
            <div class="user-meta-list">
              <span v-if="user.location" class="user-meta-item">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                {{ user.location }}
              </span>
              <a v-if="user.website" :href="user.website" target="_blank" rel="noopener" class="user-meta-item user-meta-link">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.586 4.586a2 2 0 112.828 2.828l-3 3a2 2 0 01-2.828 0 1 1 0 00-1.414 1.414 4 4 0 005.656 0l3-3a4 4 0 00-5.656-5.656l-1.5 1.5a1 1 0 101.414 1.414l1.5-1.5zm-5 5a2 2 0 012.828 0 1 1 0 101.414-1.414 4 4 0 00-5.656 0l-3 3a4 4 0 105.656 5.656l1.5-1.5a1 1 0 10-1.414-1.414l-1.5 1.5a2 2 0 11-2.828-2.828l3-3z" clip-rule="evenodd"/></svg>
                {{ user.website }}
              </a>
              <span class="user-meta-item">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>
                Membre depuis {{ joinedDate }}
              </span>
            </div>
          </div>
          <div class="user-stats-grid">
            <div class="user-stat"><span class="user-stat-value">{{ user.reputation }}</span><span class="user-stat-label">Réputation</span></div>
            <div class="user-stat"><span class="user-stat-value">{{ user.questions_count }}</span><span class="user-stat-label">Questions</span></div>
            <div class="user-stat"><span class="user-stat-value">{{ user.answers_count }}</span><span class="user-stat-label">Réponses</span></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="user-tabs">
      <button v-for="tab in tabs" :key="tab.id" class="user-tab" :class="{ 'user-tab--active': activeTab === tab.id }" @click="activeTab = tab.id">
        {{ tab.label }}
        <span v-if="tab.id === 'questions'" style="margin-left:4px;opacity:.6;font-size:.75rem">({{ user.questions_count }})</span>
        <span v-if="tab.id === 'answers'" style="margin-left:4px;opacity:.6;font-size:.75rem">({{ user.answers_count }})</span>
      </button>
    </div>

    <!-- Questions tab -->
    <div v-if="activeTab === 'questions'">
      <div v-if="questions.length === 0" class="empty-state empty-state--sm"><p>Aucune question posée pour l'instant.</p></div>
      <div v-else class="question-list">
        <article v-for="q in questions" :key="q.id" class="question-card">
          <div class="question-card-stats">
            <div class="stat"><span class="stat-value">{{ q.votes_count }}</span><span class="stat-label">votes</span></div>
            <div class="stat" :class="{ 'stat--accepted': q.accepted_answer_id, 'stat--answered': q.answers_count > 0 && !q.accepted_answer_id }">
              <span class="stat-value">{{ q.answers_count }}</span><span class="stat-label">rép.</span>
            </div>
          </div>
          <div class="question-card-body">
            <RouterLink :to="`/questions/${q.slug}`" class="question-title">{{ q.title }}</RouterLink>
            <div class="tags" style="margin-top:8px">
              <span v-for="tag in q.tags" :key="tag.id" class="tag-pill" :style="{ '--tag-color': tag.color }">{{ tag.name }}</span>
            </div>
          </div>
        </article>
      </div>
    </div>

    <!-- Answers tab -->
    <div v-if="activeTab === 'answers'">
      <div v-if="answers.length === 0" class="empty-state empty-state--sm"><p>Aucune réponse postée pour l'instant.</p></div>
      <div v-else class="answers-list">
        <article v-for="a in answers" :key="a.id" class="answer-preview-card" :class="{ 'answer-preview-card--accepted': a.is_accepted }">
          <div class="answer-preview-votes">{{ a.votes_count }}</div>
          <div style="flex:1;min-width:0">
            <RouterLink :to="`/questions/${a.question?.slug}`" class="answer-preview-q">{{ a.question?.title }}</RouterLink>
            <p class="answer-preview-excerpt">{{ a.body?.replace(/[#*`]/g, '').slice(0, 140) }}…</p>
          </div>
        </article>
      </div>
    </div>

    <!-- Edit profile modal -->
    <Teleport to="body">
      <Transition name="modal">
        <div v-if="showEdit" class="modal-backdrop" @click.self="showEdit = false">
          <div class="modal-box modal-box--wide">
            <div class="modal-edit-header">
              <h2 class="modal-edit-title">Modifier le profil</h2>
              <button class="modal-close-btn" @click="showEdit = false">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
              </button>
            </div>

            <form @submit.prevent="saveProfile" class="modal-edit-form">
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Nom complet</label>
                  <input v-model="editForm.name" type="text" class="form-input" :class="{ 'form-input--error': editErrors.name }" maxlength="255" />
                  <span v-if="editErrors.name" class="form-error">{{ editErrors.name }}</span>
                </div>
                <div class="form-group">
                  <label class="form-label">Nom d'utilisateur</label>
                  <input v-model="editForm.username" type="text" class="form-input" :class="{ 'form-input--error': editErrors.username }" maxlength="50" />
                  <span v-if="editErrors.username" class="form-error">{{ editErrors.username }}</span>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Bio</label>
                <textarea v-model="editForm.bio" class="form-textarea" rows="3" maxlength="500" placeholder="Parlez-nous de vous..."></textarea>
                <span class="form-counter" style="text-align:right">{{ (editForm.bio || '').length }}/500</span>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Localisation</label>
                  <input v-model="editForm.location" type="text" class="form-input" maxlength="100" placeholder="Paris, France" />
                </div>
                <div class="form-group">
                  <label class="form-label">Site web</label>
                  <input v-model="editForm.website" type="url" class="form-input" :class="{ 'form-input--error': editErrors.website }" placeholder="https://monsite.com" />
                  <span v-if="editErrors.website" class="form-error">{{ editErrors.website }}</span>
                </div>
              </div>

              <div v-if="editErrors.global" class="alert-error">{{ editErrors.global }}</div>

              <div class="modal-actions" style="margin-top:8px">
                <button type="button" class="modal-btn modal-btn--cancel" @click="showEdit = false">Annuler</button>
                <button type="submit" class="modal-btn modal-btn--info" :disabled="editSaving">
                  <span v-if="editSaving" class="spinner-sm"></span>
                  <span v-else>Enregistrer</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, reactive } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'
import api from '../api'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const notify = useNotificationsStore()

const user = ref(null)
const questions = ref([])
const answers = ref([])
const loading = ref(true)
const activeTab = ref('questions')

const tabs = [
  { id: 'questions', label: 'Questions' },
  { id: 'answers',   label: 'Réponses'  },
]

const isOwnProfile = computed(() => auth.user?.username === route.params.username)

const joinedDate = computed(() => {
  if (!user.value) return ''
  return new Date(user.value.created_at).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' })
})

// Edit profile
const showEdit = ref(false)
const editSaving = ref(false)
const editErrors = reactive({})
const editForm = reactive({ name: '', username: '', bio: '', location: '', website: '' })

function openEdit() {
  Object.assign(editForm, {
    name: user.value.name || '',
    username: user.value.username || '',
    bio: user.value.bio || '',
    location: user.value.location || '',
    website: user.value.website || '',
  })
  Object.keys(editErrors).forEach(k => delete editErrors[k])
  showEdit.value = true
}

async function saveProfile() {
  Object.keys(editErrors).forEach(k => delete editErrors[k])
  editSaving.value = true
  try {
    const { data } = await api.put('/me', {
      name:     editForm.name,
      username: editForm.username,
      bio:      editForm.bio || null,
      location: editForm.location || null,
      website:  editForm.website || null,
    })
    user.value = { ...user.value, ...data }
    auth.user = { ...auth.user, ...data }
    showEdit.value = false
    notify.add('Profil mis à jour avec succès.')
    if (data.username !== route.params.username) {
      router.replace(`/users/${data.username}`)
    }
  } catch (e) {
    const errs = e.response?.data?.errors
    if (errs) Object.keys(errs).forEach(k => { editErrors[k] = errs[k][0] })
    else editErrors.global = e.response?.data?.message || 'Une erreur est survenue.'
  } finally {
    editSaving.value = false
  }
}

async function fetchUser() {
  loading.value = true
  try {
    const [userRes, qRes, aRes] = await Promise.all([
      api.get(`/users/${route.params.username}`),
      api.get(`/users/${route.params.username}/questions`),
      api.get(`/users/${route.params.username}/answers`),
    ])
    user.value = userRes.data
    questions.value = qRes.data.data
    answers.value = aRes.data.data
  } finally { loading.value = false }
}

onMounted(fetchUser)
watch(() => route.params.username, fetchUser)
</script>
