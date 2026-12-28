<template>
  <div v-if="loading" class="loading-page"><div class="spinner"></div></div>
  <div v-else-if="user" class="page-user">

    <!-- Hero -->
    <div class="user-hero">
      <div class="user-hero-banner"></div>
      <div class="user-hero-body">
        <div class="user-avatar-wrapper">
          <img :src="user.avatar_url" class="user-avatar-xl" :alt="user.name" />
          <label v-if="isOwnProfile" class="avatar-upload-btn" title="Changer la photo">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M4 5a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-1.586a1 1 0 01-.707-.293l-1.121-1.121A2 2 0 0011.172 3H8.828a2 2 0 00-1.414.586L6.293 4.707A1 1 0 015.586 5H4zm6 9a3 3 0 100-6 3 3 0 000 6z"/></svg>
            <input type="file" accept="image/*" class="sr-only" @change="uploadAvatar" />
          </label>
          <div v-if="avatarUploading" class="avatar-upload-overlay"><div class="spinner"></div></div>
        </div>
        <div class="user-hero-inner">
          <div class="user-info">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
              <h1 class="user-name">{{ user.name }}</h1>
              <button v-if="isOwnProfile" class="btn-edit-profile" @click="showEdit = true">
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

          <!-- Badges -->
          <div v-if="userBadges.length > 0" class="user-badges-hero">
            <span
              v-for="badge in userBadges"
              :key="badge.id"
              class="user-badge-pill"
              :class="`user-badge-pill--${badge.tier}`"
              :title="badge.description"
            >
              <span class="user-badge-icon">{{ badge.icon }}</span>
              {{ badge.name }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="user-tabs">
      <button v-for="tab in visibleTabs" :key="tab.id" class="user-tab" :class="{ 'user-tab--active': activeTab === tab.id }" @click="switchTab(tab.id)">
        {{ tab.label }}
        <span v-if="tab.id === 'questions'" style="margin-left:4px;opacity:.6;font-size:.75rem">({{ user.questions_count }})</span>
        <span v-if="tab.id === 'answers'" style="margin-left:4px;opacity:.6;font-size:.75rem">({{ user.answers_count }})</span>
      </button>
    </div>

    <!-- Questions tab -->
    <div v-if="activeTab === 'questions'">
      <div v-if="tabLoading" class="loading-page" style="min-height:120px"><div class="spinner"></div></div>
      <template v-else>
        <div v-if="questions.length === 0" class="empty-state empty-state--sm"><p>Aucune question posée pour l'instant.</p></div>
        <div v-else class="question-list">
          <QuestionCard v-for="q in questions" :key="q.id" :question="q" />
        </div>
      <PaginationNav :meta="qMeta" style="margin-top:20px" @change="loadQuestions" />
      </template>
    </div>

    <!-- Answers tab -->
    <div v-if="activeTab === 'answers'">
      <div v-if="tabLoading" class="loading-page" style="min-height:120px"><div class="spinner"></div></div>
      <template v-else>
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
      <PaginationNav :meta="aMeta" style="margin-top:20px" @change="loadAnswers" />
      </template>
    </div>

    <!-- Bookmarks tab -->
    <div v-if="activeTab === 'bookmarks'">
      <div v-if="tabLoading" class="loading-page" style="min-height:120px"><div class="spinner"></div></div>
      <template v-else>
        <div v-if="bookmarks.length === 0" class="empty-state empty-state--sm"><p>Aucune question sauvegardée.</p></div>
        <div v-else class="question-list">
          <QuestionCard v-for="q in bookmarks" :key="q.id" :question="q" />
        </div>
      <PaginationNav :meta="bMeta" style="margin-top:20px" @change="loadBookmarks" />
      </template>
    </div>

    <ProfileEditModal v-if="showEdit" :user="user" @close="showEdit = false" @saved="onProfileSaved" />

  </div>
  <NotFoundPage v-else />
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'
import NotFoundPage from './NotFoundPage.vue'
import ProfileEditModal from '../components/ProfileEditModal.vue'
import QuestionCard from '../components/QuestionCard.vue'
import { errorMessage } from '../utils/errors'
import PaginationNav from '../components/PaginationNav.vue'
import api from '../api'

const route  = useRoute()
const router = useRouter()
const auth   = useAuthStore()
const notify = useNotificationsStore()

const user           = ref(null)
const userBadges     = ref([])
const questions      = ref([])
const answers        = ref([])
const bookmarks      = ref([])
const loading        = ref(true)
const tabLoading     = ref(false)
const activeTab      = ref('questions')
const avatarUploading = ref(false)

const qMeta = ref({ current_page: 1, last_page: 1 })
const aMeta = ref({ current_page: 1, last_page: 1 })
const bMeta = ref({ current_page: 1, last_page: 1 })

const isOwnProfile = computed(() => auth.user?.username === route.params.username)

const tabs = [
  { id: 'questions', label: 'Questions' },
  { id: 'answers',   label: 'Réponses'  },
  { id: 'bookmarks', label: 'Sauvegardées', ownOnly: true },
]
const visibleTabs = computed(() => tabs.filter(t => !t.ownOnly || isOwnProfile.value))

const joinedDate = computed(() =>
  user.value ? new Date(user.value.created_at).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' }) : ''
)

async function loadTab(url, page, items, meta) {
  tabLoading.value = true
  try {
    const { data } = await api.get(url, { params: { page } })
    items.value = data.data
    meta.value = data.meta
  } catch (e) {
    notify.add(errorMessage(e), 'error')
  } finally {
    tabLoading.value = false
  }
}

const loadQuestions = (page = 1) => loadTab(`/users/${route.params.username}/questions`, page, questions, qMeta)
const loadAnswers = (page = 1) => loadTab(`/users/${route.params.username}/answers`, page, answers, aMeta)
const loadBookmarks = (page = 1) => loadTab('/me/bookmarks', page, bookmarks, bMeta)

async function switchTab(id) {
  activeTab.value = id
  if (id === 'questions' && questions.value.length === 0) await loadQuestions()
  if (id === 'answers'   && answers.value.length === 0)   await loadAnswers()
  if (id === 'bookmarks' && bookmarks.value.length === 0) await loadBookmarks()
}

const showEdit = ref(false)

function onProfileSaved(data) {
  user.value = { ...user.value, ...data }
  auth.updateUser(data)
  showEdit.value = false
  if (data.username !== route.params.username) router.replace(`/users/${data.username}`)
}

async function uploadAvatar(e) {
  const file = e.target.files?.[0]
  if (!file) return
  avatarUploading.value = true
  const form = new FormData()
  form.append('avatar', file)
  try {
    const { data } = await api.post('/me/avatar', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    user.value = { ...user.value, avatar_url: data.avatar_url }
    auth.updateUser(data)
    notify.add('Photo de profil mise à jour.')
  } catch (e) {
    notify.add(errorMessage(e, 'Impossible de téléverser l\'image.'), 'error')
  } finally {
    avatarUploading.value = false
    e.target.value = ''
  }
}

async function fetchUser() {
  loading.value = true
  try {
    const { data } = await api.get(`/users/${route.params.username}`)
    user.value = data
    await Promise.all([
      loadQuestions(),
      api.get(`/users/${data.username}/badges`).then(r => { userBadges.value = r.data }),
    ])
  } catch { /* profil absent : page 404 */ }
  finally { loading.value = false }
}

onMounted(fetchUser)
</script>
