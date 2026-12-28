<template>
  <div class="home-page">

    <!-- ── Hero ───────────────────────────────────────────── -->
    <section class="hero" v-if="!route.query.q && !route.query.tag">
      <div class="hero-content">
        <div class="hero-badge">
          <span class="hero-badge-dot"></span>
          Communauté francophone
        </div>
        <h1 class="hero-title">
          Trouvez des réponses,<br>
          <span class="hero-title-accent">partagez votre savoir.</span>
        </h1>
        <p class="hero-subtitle">
          Posez vos questions techniques et aidez d'autres développeurs à avancer.
          Rejoignez la communauté DevFlow.
        </p>
        <div class="hero-actions">
          <RouterLink v-if="auth.isAuthenticated" to="/ask" class="hero-btn-primary">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/></svg>
            Poser une question
          </RouterLink>
          <RouterLink v-else to="/register" class="hero-btn-primary">
            Rejoindre DevFlow
          </RouterLink>
          <RouterLink to="/tags" class="hero-btn-ghost">Explorer les tags →</RouterLink>
        </div>
        <div class="hero-stats">
          <div class="hero-stat">
            <span class="hero-stat-value">{{ stats.questions ?? '…' }}</span>
            <span class="hero-stat-label">Questions</span>
          </div>
          <div class="hero-stat-divider"></div>
          <div class="hero-stat">
            <span class="hero-stat-value">{{ stats.tags ?? '…' }}</span>
            <span class="hero-stat-label">Technologies</span>
          </div>
          <div class="hero-stat-divider"></div>
          <div class="hero-stat">
            <span class="hero-stat-value">{{ stats.members ?? '…' }}</span>
            <span class="hero-stat-label">Membres</span>
          </div>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <div class="hero-card-float hero-card-float--1">
          <div class="hcf-icon hcf-icon--green">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
          </div>
          <div>
            <div class="hcf-title">Réponse acceptée</div>
            <div class="hcf-sub">Vue 3 Composition API</div>
          </div>
        </div>
        <div class="hero-card-float hero-card-float--2">
          <div class="hcf-votes">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
            <span>+47</span>
          </div>
          <div class="hcf-title" style="flex:1">Laravel Eloquent N+1</div>
        </div>
        <div class="hero-card-float hero-card-float--3">
          <div class="hcf-tags">
            <span class="hcf-tag" style="--c:#f59e0b">JavaScript</span>
            <span class="hcf-tag" style="--c:#10b981">Vue.js</span>
            <span class="hcf-tag" style="--c:#ef4444">Laravel</span>
          </div>
        </div>
      </div>
    </section>

    <!-- ── Search result / tag header ──────────────────────── -->
    <div v-else class="results-header">
      <div>
        <h1 class="page-title" v-if="route.query.q">
          Résultats pour "<em>{{ route.query.q }}</em>"
        </h1>
        <h1 class="page-title" v-else-if="route.query.tag">
          Tag : <em>{{ route.query.tag }}</em>
        </h1>
        <p class="page-subtitle">{{ meta.total }} question{{ meta.total !== 1 ? 's' : '' }} trouvée{{ meta.total !== 1 ? 's' : '' }}</p>
      </div>
      <RouterLink v-if="auth.isAuthenticated" to="/ask" class="btn-ask-lg">Poser une question</RouterLink>
    </div>

    <!-- ── Main layout ──────────────────────────────────────── -->
    <div class="home-layout">

      <!-- Questions column -->
      <div class="home-main">

        <!-- Filter bar -->
        <div class="home-toolbar">
          <div class="filter-bar">
            <div class="filter-tabs">
              <button
                v-for="f in filters"
                :key="f.value"
                class="filter-tab"
                :class="{ 'filter-tab--active': activeSort === f.value }"
                @click="setSort(f.value)"
              >
                <span class="filter-tab-icon">{{ f.icon }}</span>
                {{ f.label }}
              </button>
            </div>
          </div>
          <span class="question-count-label">
            {{ meta.total }} question{{ meta.total !== 1 ? 's' : '' }}
          </span>
        </div>

        <!-- Skeleton -->
        <template v-if="loading">
          <div v-for="i in 5" :key="i" class="question-skeleton">
            <div class="skeleton-stats">
              <div class="skel skel-sm"></div>
              <div class="skel skel-sm"></div>
              <div class="skel skel-sm"></div>
            </div>
            <div class="skeleton-body">
              <div class="skel skel-title"></div>
              <div class="skel skel-text" style="margin-top:8px"></div>
              <div class="skel skel-text skel-short" style="margin-top:6px"></div>
              <div style="display:flex;gap:6px;margin-top:12px">
                <div class="skel skel-tag-name"></div>
                <div class="skel skel-tag-name"></div>
              </div>
            </div>
          </div>
        </template>

        <!-- Empty -->
        <div v-else-if="questions.length === 0" class="empty-state">
          <div class="empty-icon">
            <svg viewBox="0 0 64 64" fill="none">
              <circle cx="32" cy="32" r="30" stroke="currentColor" stroke-width="2" opacity=".3"/>
              <path d="M32 20v12M32 38v2" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
          </div>
          <h3>Aucune question trouvée</h3>
          <p v-if="route.query.q || route.query.tag">
            Aucun résultat pour cette recherche. Soyez le premier à poser cette question !
          </p>
          <p v-else>Aucune question pour l'instant. Lancez la discussion !</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:4px">
            <RouterLink v-if="auth.isAuthenticated" to="/ask" class="btn-primary">Poser une question</RouterLink>
            <RouterLink v-else to="/register" class="btn-primary">Rejoindre DevFlow</RouterLink>
            <RouterLink v-if="route.query.q || route.query.tag" to="/" class="btn-ghost">Voir toutes les questions</RouterLink>
          </div>
        </div>

        <!-- Question list -->
        <div v-else class="question-list">
          <QuestionCard v-for="q in questions" :key="q.id" :question="q" />
        </div>

        <!-- Pagination -->
        <div v-if="meta.last_page > 1" class="pagination">
          <button class="page-btn" :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
          </button>
          <template v-for="p in visiblePages" :key="p">
            <span v-if="p === '...'" class="page-ellipsis">…</span>
            <button v-else class="page-btn" :class="{ 'page-btn--active': p === meta.current_page }" @click="goToPage(p)">{{ p }}</button>
          </template>
          <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
          </button>
        </div>
      </div>

      <!-- Right rail -->
      <aside class="home-rail">

        <!-- CTA card -->
        <div class="rail-card rail-cta" v-if="!auth.isAuthenticated">
          <h3 class="rail-cta-title">Rejoignez DevFlow</h3>
          <p class="rail-cta-sub">Posez des questions, répondez et gagnez en réputation.</p>
          <RouterLink to="/register" class="btn-primary btn-full" style="margin-bottom:8px">S'inscrire gratuitement</RouterLink>
          <RouterLink to="/login" class="btn-ghost btn-full" style="text-align:center;display:flex;justify-content:center">Se connecter</RouterLink>
        </div>

        <!-- Hot questions -->
        <div class="rail-card" v-if="hotQuestions.length">
          <h3 class="rail-title">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.214.33-.403.713-.57 1.116-.334.804-.614 1.768-.84 2.734a31.365 31.365 0 00-.613 3.58 2.64 2.64 0 01-.945-1.067c-.328-.68-.398-1.534-.398-2.654A1 1 0 005.05 6.05 6.981 6.981 0 003 11a7 7 0 1011.95-4.95c-.592-.591-.98-.985-1.348-1.467-.363-.476-.724-1.063-1.207-2.03zM12.12 15.12A3 3 0 017 13s.879.5 2.5.5c0-1 .5-4 1.25-4.5.5 1 .786 1.293 1.371 1.879A2.99 2.99 0 0113 13a2.99 2.99 0 01-.879 2.121z"/></svg>
            Questions populaires
          </h3>
          <div class="rail-questions">
            <RouterLink
              v-for="q in hotQuestions"
              :key="q.id"
              :to="`/questions/${q.slug}`"
              class="rail-question"
            >
              <div class="rail-question-votes" :class="{ 'rail-q-accepted': q.accepted_answer_id }">
                {{ q.votes_count }}
              </div>
              <span class="rail-question-title">{{ q.title }}</span>
            </RouterLink>
          </div>
        </div>

        <!-- Top tags -->
        <div class="rail-card" v-if="popularTags.length">
          <h3 class="rail-title">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
            Tags populaires
          </h3>
          <div class="rail-tags">
            <RouterLink
              v-for="tag in popularTags"
              :key="tag.id"
              :to="`/?tag=${tag.slug}`"
              class="rail-tag"
              :style="{ '--tag-color': tag.color }"
            >
              <span class="rail-tag-name">{{ tag.name }}</span>
              <span class="rail-tag-count">{{ tag.questions_count }}</span>
            </RouterLink>
          </div>
          <RouterLink to="/tags" class="rail-more">Voir tous les tags →</RouterLink>
        </div>

      </aside>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import QuestionCard from '../components/QuestionCard.vue'
import api from '../api'

const route  = useRoute()
const router = useRouter()
const auth   = useAuthStore()

const questions    = ref([])
const hotQuestions = ref([])
const popularTags  = ref([])
const stats = ref({})
const loading = ref(true)
const meta = ref({ total: 0, current_page: 1, last_page: 1, per_page: 15 })

const filters = [
  { label: 'Nouvelles',      value: 'newest',     icon: '✦' },
  { label: 'Actives',        value: 'active',      icon: '⚡' },
  { label: 'Plus votées',    value: 'votes',       icon: '▲' },
  { label: 'Sans réponse',   value: 'unanswered',  icon: '○' },
]

const activeSort = computed(() => route.query.sort || 'newest')

async function fetchQuestions(page = 1) {
  loading.value = true
  try {
    const params = { page, sort: activeSort.value }
    if (route.query.q)   params.q   = route.query.q
    if (route.query.tag) params.tag = route.query.tag
    const { data } = await api.get('/questions', { params })
    questions.value = data.data
    meta.value      = data.meta
  } finally {
    loading.value = false
  }
}

async function fetchRail() {
  try {
    const [hotRes, tagsRes, statsRes] = await Promise.all([
      api.get('/questions', { params: { sort: 'votes', per_page: 5 } }),
      api.get('/tags/popular'),
      api.get('/stats'),
    ])
    hotQuestions.value = hotRes.data.data.slice(0, 5)
    popularTags.value  = tagsRes.data.slice(0, 10)
    stats.value        = statsRes.data
  } catch { /* bloc secondaire : masqué si indisponible */ }
}

function setSort(val) {
  router.push({ query: { ...route.query, sort: val, page: undefined } })
}

function goToPage(p) {
  router.push({ query: { ...route.query, page: p } })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const visiblePages = computed(() => {
  const cur = meta.value.current_page, last = meta.value.last_page
  const pages = []
  for (let i = 1; i <= last; i++) {
    if (i === 1 || i === last || (i >= cur - 2 && i <= cur + 2)) pages.push(i)
    else if (pages[pages.length - 1] !== '...') pages.push('...')
  }
  return pages
})

watch(
  () => [route.query.sort, route.query.q, route.query.tag, route.query.page],
  () => fetchQuestions(route.query.page || 1),
  { immediate: false }
)

onMounted(() => {
  fetchQuestions(route.query.page || 1)
  fetchRail()
})
</script>
