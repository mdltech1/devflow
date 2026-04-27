<template>
  <div class="page-tags">
    <div class="page-header">
      <div>
        <h1 class="page-title">Tags</h1>
        <p class="page-subtitle">{{ meta.total }} tags — explorez les sujets qui vous intéressent.</p>
      </div>
    </div>

    <div class="search-bar-inline">
      <div class="search-wrap">
        <svg class="search-icon" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/>
        </svg>
        <input
          v-model="search"
          type="text"
          class="search-input"
          placeholder="Filtrer les tags…"
          @input="debouncedFetch"
        />
      </div>
    </div>

    <!-- Skeleton -->
    <div v-if="loading" class="tags-grid">
      <div v-for="i in 12" :key="i" class="tag-card tag-card--skeleton">
        <div class="skel skel-tag-name"></div>
        <div class="skel skel-text" style="margin-top:8px"></div>
        <div class="skel skel-text skel-short" style="margin-top:6px"></div>
        <div class="skel skel-sm" style="width:80px;height:16px;margin-top:10px"></div>
      </div>
    </div>

    <!-- Grid -->
    <div v-else-if="tags.length" class="tags-grid">
      <RouterLink
        v-for="tag in tags"
        :key="tag.id"
        :to="`/tags/${tag.slug}`"
        class="tag-card"
      >
        <div
          class="tag-card-name"
          :style="{
            background: tag.color + '15',
            color: tag.color,
            borderColor: tag.color + '40'
          }"
        >
          {{ tag.name }}
        </div>
        <p class="tag-card-desc">
          {{ tag.description || 'Questions liées à ' + tag.name + '.' }}
        </p>
        <span class="tag-card-count">
          {{ tag.questions_count }} question{{ tag.questions_count !== 1 ? 's' : '' }}
        </span>
      </RouterLink>
    </div>

    <div v-else class="empty-state">
      <h3>Aucun tag trouvé</h3>
      <p>Essayez un autre terme de recherche.</p>
    </div>

    <!-- Pagination -->
    <div v-if="meta.last_page > 1" class="pagination">
      <button class="page-btn" :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)">
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/>
        </svg>
      </button>
      <span class="page-info">{{ meta.current_page }} / {{ meta.last_page }}</span>
      <button class="page-btn" :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)">
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
        </svg>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../api'

const tags    = ref([])
const loading = ref(true)
const search  = ref('')
const meta    = ref({ total: 0, current_page: 1, last_page: 1 })
let debounceTimer = null

async function fetchTags(page = 1) {
  loading.value = true
  try {
    const { data } = await api.get('/tags', { params: { q: search.value || undefined, page } })
    tags.value  = data.data
    meta.value  = data.meta
  } finally {
    loading.value = false
  }
}

function debouncedFetch() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => fetchTags(1), 300)
}

function goToPage(p) { fetchTags(p) }

onMounted(() => fetchTags())
</script>
