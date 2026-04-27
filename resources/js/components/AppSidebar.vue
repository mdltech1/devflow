<template>
  <aside class="sidebar">
    <nav class="sidebar-nav">
      <RouterLink to="/" class="sidebar-item" :class="{ 'sidebar-item--active': isHome }" @click.prevent="goHome">
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
        </svg>
        Accueil
      </RouterLink>

      <RouterLink to="/?sort=unanswered" class="sidebar-item" :class="{ 'sidebar-item--active': isUnanswered }">
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 100-2zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
        </svg>
        Sans réponse
      </RouterLink>

      <RouterLink to="/tags" class="sidebar-item" active-class="sidebar-item--active">
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
        </svg>
        Tags
      </RouterLink>
    </nav>

    <div v-if="popularTags.length" class="sidebar-section">
      <p class="sidebar-section-title">Tags populaires</p>
      <div class="tag-list">
        <RouterLink
          v-for="tag in popularTags"
          :key="tag.id"
          :to="`/?tag=${tag.slug}`"
          class="tag-pill"
          :style="{ '--tag-color': tag.color }"
        >
          {{ tag.name }}
        </RouterLink>
      </div>
    </div>

    <!-- Stats -->
    <div class="sidebar-stats" v-if="stats.questions">
      <div class="sidebar-stat-row">
        <span class="sidebar-stat-label">Questions</span>
        <span class="sidebar-stat-val">{{ stats.questions }}</span>
      </div>
      <div class="sidebar-stat-row">
        <span class="sidebar-stat-label">Tags</span>
        <span class="sidebar-stat-val">{{ stats.tags }}</span>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api'

const popularTags = ref([])
const stats = ref({ questions: null, tags: null })
const route = useRoute()
const router = useRouter()

const isHome = computed(() => route.path === '/' && !route.query.sort && !route.query.tag && !route.query.q)
const isUnanswered = computed(() => route.query.sort === 'unanswered')

function goHome() { router.push('/') }

onMounted(async () => {
  try {
    const [tagsRes, questionsRes] = await Promise.all([
      api.get('/tags/popular'),
      api.get('/questions', { params: { per_page: 1 } }),
    ])
    popularTags.value = tagsRes.data.slice(0, 10)
    stats.value.questions = questionsRes.data.meta?.total ?? null
    stats.value.tags = tagsRes.data.length ?? null
  } catch {}
})
</script>
