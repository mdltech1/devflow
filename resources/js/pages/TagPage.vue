<template>
  <div v-if="loading" class="loading-page"><div class="spinner"></div></div>

  <div v-else-if="tag" class="page-tag">
    <div class="tag-detail-header">
      <div class="tag-detail-pill" :style="{ background: tag.color + '18', color: tag.color, borderColor: tag.color + '45' }">
        {{ tag.name }}
      </div>
      <div class="tag-detail-meta">
        <span class="tag-detail-count">{{ tag.questions_count }} question{{ tag.questions_count !== 1 ? 's' : '' }}</span>
        <RouterLink to="/ask" v-if="auth.isAuthenticated" class="btn-ask btn-ask--sm">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/></svg>
          Poser une question
        </RouterLink>
      </div>
    </div>
    <p v-if="tag.description" class="tag-detail-desc">{{ tag.description }}</p>

    <!-- Sort -->
    <div class="sort-bar">
      <span class="sort-label">Trier par</span>
      <div class="sort-btns">
        <button v-for="s in sorts" :key="s.value" class="sort-btn" :class="{ 'sort-btn--active': sort === s.value }" @click="setSort(s.value)">
          {{ s.label }}
        </button>
      </div>
    </div>

    <!-- Questions -->
    <div v-if="questionsLoading" class="loading-page" style="min-height:200px"><div class="spinner"></div></div>
    <template v-else>
      <div v-if="questions.length === 0" class="empty-state">
        <h3>Aucune question pour ce tag</h3>
        <p>Soyez le premier à poser une question sur <strong>{{ tag.name }}</strong>.</p>
      </div>
      <div v-else class="question-list">
        <QuestionCard v-for="q in questions" :key="q.id" :question="q" />
      </div>

      <div v-if="meta.last_page > 1" class="pagination" style="margin-top:24px">
        <button class="page-btn" :disabled="meta.current_page <= 1" @click="loadQuestions(meta.current_page - 1)">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
        </button>
        <span class="page-info">{{ meta.current_page }} / {{ meta.last_page }}</span>
        <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="loadQuestions(meta.current_page + 1)">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
        </button>
      </div>
    </template>
  </div>
  <NotFoundPage v-else />
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import NotFoundPage from './NotFoundPage.vue'
import api from '../api'
import { useAuthStore } from '../stores/auth'
import QuestionCard from '../components/QuestionCard.vue'

const route = useRoute()
const auth  = useAuthStore()

const tag             = ref(null)
const questions       = ref([])
const loading         = ref(true)
const questionsLoading = ref(false)
const sort            = ref('newest')
const meta            = ref({ current_page: 1, last_page: 1 })

const sorts = [
  { value: 'newest', label: 'Récentes' },
  { value: 'votes',  label: 'Votes'    },
  { value: 'active', label: 'Actives'  },
]

async function loadTag() {
  loading.value = true
  try {
    const { data } = await api.get(`/tags/${route.params.slug}`)
    tag.value = data
    await loadQuestions()
  } catch { /* tag absent : page 404 */
  } finally {
    loading.value = false
  }
}

async function loadQuestions(page = 1) {
  questionsLoading.value = true
  try {
    const { data } = await api.get('/questions', {
      params: { tag: route.params.slug, sort: sort.value, page },
    })
    questions.value = data.data
    meta.value      = data.meta
  } finally {
    questionsLoading.value = false
  }
}

function setSort(value) {
  sort.value = value
  loadQuestions(1)
}

onMounted(loadTag)
</script>
