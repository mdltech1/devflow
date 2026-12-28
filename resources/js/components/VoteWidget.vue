<template>
  <div class="vote-widget" :class="{ 'vote-widget--guest': !auth.isAuthenticated }">
    <button
      class="vote-btn vote-btn--up"
      :class="{ 'vote-btn--active': userVote === 1, 'vote-btn--loading': loading }"
      @click="vote(1)"
      :title="auth.isAuthenticated ? 'Upvote' : 'Connectez-vous pour voter'"
    >
      <svg v-if="loading && pendingVote === 1" class="vote-spinner" viewBox="0 0 24 24" fill="none">
        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5" stroke-dasharray="40" stroke-dashoffset="15" stroke-linecap="round"/>
      </svg>
      <svg v-else viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
    </button>

    <span class="vote-count" :class="{ 'vote-count--positive': localVotes > 0, 'vote-count--negative': localVotes < 0 }">
      {{ localVotes }}
    </span>

    <button
      class="vote-btn vote-btn--down"
      :class="{ 'vote-btn--active': userVote === -1, 'vote-btn--loading': loading }"
      @click="vote(-1)"
      :title="auth.isAuthenticated ? 'Downvote' : 'Connectez-vous pour voter'"
    >
      <svg v-if="loading && pendingVote === -1" class="vote-spinner" viewBox="0 0 24 24" fill="none">
        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5" stroke-dasharray="40" stroke-dashoffset="15" stroke-linecap="round"/>
      </svg>
      <svg v-else viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
    </button>

    <div v-if="accepted" class="accepted-badge" title="Réponse acceptée">
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
    </div>

    <!-- Guest tooltip -->
    <Transition name="fade-quick">
      <div v-if="showGuestHint" class="vote-guest-hint">
        <RouterLink to="/login" class="link">Connectez-vous</RouterLink> pour voter
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'
import api from '../api'
import { errorMessage } from '../utils/errors'

const props = defineProps({
  type:            { type: String,  required: true },
  id:              { type: Number,  required: true },
  votes:           { type: Number,  default: 0 },
  initialUserVote: { type: Number,  default: null },
  accepted:        { type: Boolean, default: false },
})

const auth    = useAuthStore()
const notify  = useNotificationsStore()

const localVotes    = ref(props.votes)
const userVote      = ref(props.initialUserVote)
const loading       = ref(false)
const pendingVote   = ref(null)
const showGuestHint = ref(false)
let guestTimer = null

async function vote(value) {
  if (!auth.isAuthenticated) {
    showGuestHint.value = true
    clearTimeout(guestTimer)
    guestTimer = setTimeout(() => { showGuestHint.value = false }, 2500)
    return
  }
  if (loading.value) return
  loading.value  = true
  pendingVote.value = value
  try {
    const endpoint = props.type === 'question'
      ? `/questions/${props.id}/vote`
      : `/answers/${props.id}/vote`
    const { data } = await api.post(endpoint, { value })
    localVotes.value = data.votes_count
    userVote.value   = data.user_vote
  } catch (e) {
    notify.add(errorMessage(e, 'Erreur lors du vote.'), 'error')
  } finally {
    loading.value     = false
    pendingVote.value = null
  }
}
</script>
