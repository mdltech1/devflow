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
            <h1 class="user-name">{{ user.name }}</h1>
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
            <div class="user-stat">
              <span class="user-stat-value">{{ user.reputation }}</span>
              <span class="user-stat-label">Réputation</span>
            </div>
            <div class="user-stat">
              <span class="user-stat-value">{{ user.questions_count }}</span>
              <span class="user-stat-label">Questions</span>
            </div>
            <div class="user-stat">
              <span class="user-stat-value">{{ user.answers_count }}</span>
              <span class="user-stat-label">Réponses</span>
            </div>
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
      <div v-if="questions.length === 0" class="empty-state empty-state--sm">
        <p>Aucune question posée pour l'instant.</p>
      </div>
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
      <div v-if="answers.length === 0" class="empty-state empty-state--sm">
        <p>Aucune réponse postée pour l'instant.</p>
      </div>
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
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../api'

const route = useRoute()
const user = ref(null)
const questions = ref([])
const answers = ref([])
const loading = ref(true)
const activeTab = ref('questions')

const tabs = [
  { id: 'questions', label: 'Questions' },
  { id: 'answers',   label: 'Réponses'  },
]

const joinedDate = computed(() => {
  if (!user.value) return ''
  return new Date(user.value.created_at).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' })
})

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
