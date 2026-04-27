<template>
  <div class="vote-widget">
    <button
      class="vote-btn vote-btn--up"
      :class="{ 'vote-btn--active': userVote === 1 }"
      :disabled="!auth.isAuthenticated || loading"
      @click="vote(1)"
      title="Upvote"
    >
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
    </button>
    <span class="vote-count" :class="{ 'vote-count--positive': localVotes > 0, 'vote-count--negative': localVotes < 0 }">
      {{ localVotes }}
    </span>
    <button
      class="vote-btn vote-btn--down"
      :class="{ 'vote-btn--active': userVote === -1 }"
      :disabled="!auth.isAuthenticated || loading"
      @click="vote(-1)"
      title="Downvote"
    >
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
    </button>
    <div v-if="accepted" class="accepted-badge" title="Réponse acceptée">
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../api'

const props = defineProps({
  type: { type: String, required: true }, // 'question' | 'answer'
  id: { type: Number, required: true },
  votes: { type: Number, default: 0 },
  initialUserVote: { type: Number, default: null },
  accepted: { type: Boolean, default: false },
})

const auth = useAuthStore()
const localVotes = ref(props.votes)
const userVote = ref(props.initialUserVote)
const loading = ref(false)

async function vote(value) {
  if (loading.value) return
  loading.value = true
  try {
    const endpoint = props.type === 'question'
      ? `/questions/${props.id}/vote`
      : `/answers/${props.id}/vote`
    const { data } = await api.post(endpoint, { value })
    localVotes.value = data.votes_count
    userVote.value = data.user_vote
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}
</script>
