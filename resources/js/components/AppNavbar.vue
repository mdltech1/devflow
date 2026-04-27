<template>
  <header class="navbar">
    <div class="navbar-inner">
      <!-- Logo -->
      <RouterLink to="/" class="logo">
        <div class="logo-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
            <path d="M2 17l10 5 10-5"/>
            <path d="M2 12l10 5 10-5"/>
          </svg>
        </div>
        <span class="logo-text">DevFlow</span>
      </RouterLink>

      <!-- Search -->
      <form class="search-form" @submit.prevent="search">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/>
          </svg>
          <input v-model="searchQuery" type="text" placeholder="Rechercher une question…" class="search-input" />
        </div>
      </form>

      <!-- Actions -->
      <nav class="nav-actions">
        <RouterLink to="/tags" class="nav-link hidden-mobile">Tags</RouterLink>

        <template v-if="auth.isAuthenticated">
          <RouterLink to="/ask" class="btn-ask">
            <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
            </svg>
            Poser une question
          </RouterLink>

          <div class="avatar-menu" ref="menuRef" @click="toggleMenu">
            <img :src="auth.user?.avatar_url" :alt="auth.user?.name" class="avatar" />
            <Transition name="fade">
              <div v-if="menuOpen" class="dropdown">
                <div class="dropdown-header">
                  <img :src="auth.user?.avatar_url" :alt="auth.user?.name" style="width:40px;height:40px;border-radius:8px;object-fit:cover;border:2px solid var(--border-soft)" />
                  <div>
                    <div style="font-weight:600;font-size:.875rem;color:var(--txt-primary)">{{ auth.user?.name }}</div>
                    <div style="font-size:.75rem;color:var(--txt-faint)">@{{ auth.user?.username }}</div>
                  </div>
                </div>
                <div class="dropdown-divider"></div>
                <RouterLink :to="`/users/${auth.user?.username}`" class="dropdown-item">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                  Mon profil
                </RouterLink>
                <RouterLink v-if="auth.user?.is_admin" to="/admin/reports" class="dropdown-item">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h10a1 1 0 01.8 1.6L14.25 7l2.55 2.4A1 1 0 0116 11H6a1 1 0 00-1 1v3a1 1 0 11-2 0V6z" clip-rule="evenodd"/></svg>
                  Modération
                </RouterLink>
                <button @click="handleLogout" class="dropdown-item dropdown-danger">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 3a1 1 0 011 1v12a1 1 0 01-1 1H3zm10.293 9.293a1 1 0 001.414 1.414l3-3a1 1 0 000-1.414l-3-3a1 1 0 10-1.414 1.414L14.586 9H7a1 1 0 100 2h7.586l-1.293 1.293z" clip-rule="evenodd"/></svg>
                  Déconnexion
                </button>
              </div>
            </Transition>
          </div>
        </template>

        <template v-else>
          <RouterLink to="/login" class="btn-ghost hidden-mobile">Connexion</RouterLink>
          <RouterLink to="/register" class="btn-ask">S'inscrire</RouterLink>
        </template>
      </nav>
    </div>
  </header>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()
const searchQuery = ref('')
const menuOpen = ref(false)
const menuRef = ref(null)

function search() {
  if (searchQuery.value.trim()) {
    router.push({ name: 'home', query: { q: searchQuery.value.trim() } })
    searchQuery.value = ''
  }
}

function toggleMenu(e) {
  e.stopPropagation()
  menuOpen.value = !menuOpen.value
}

async function handleLogout() {
  menuOpen.value = false
  await auth.logout()
  router.push('/')
}

function handleClickOutside(e) {
  if (menuRef.value && !menuRef.value.contains(e.target)) menuOpen.value = false
}

onMounted(() => document.addEventListener('click', handleClickOutside))
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside))
</script>
