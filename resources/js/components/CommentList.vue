<template>
  <div class="comments-section">
    <div v-if="comments.length" class="comments-list">
      <div v-for="comment in comments" :key="comment.id" class="comment">
        <span class="comment-body">{{ comment.body }}</span>
        <span class="comment-sep">–</span>
        <RouterLink :to="`/users/${comment.user?.username}`" class="comment-author">{{ comment.user?.name }}</RouterLink>
        <span class="comment-date">{{ timeAgo(comment.created_at) }}</span>
        <button v-if="auth.user?.id === comment.user?.id" class="comment-delete" @click="deleteComment(comment.id)">×</button>
      </div>
    </div>
    <div v-if="auth.isAuthenticated" class="comment-add">
      <button v-if="!showForm" class="comment-toggle" @click="showForm = true">Ajouter un commentaire</button>
      <form v-else @submit.prevent="addComment" class="comment-form">
        <input v-model="body" type="text" class="comment-input" placeholder="Commentaire (min. 5 caractères)" maxlength="600" />
        <button type="submit" class="btn-comment" :disabled="body.length < 5">Publier</button>
        <button type="button" class="btn-cancel" @click="showForm = false; body = ''">Annuler</button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../api'

const props = defineProps({
  comments: { type: Array, default: () => [] },
  type: String,
  parentId: Number,
})
const emit = defineEmits(['added'])

const auth = useAuthStore()
const showForm = ref(false)
const body = ref('')

async function addComment() {
  if (body.value.length < 5) return
  try {
    const endpoint = props.type === 'question'
      ? `/questions/${props.parentId}/comments`
      : `/answers/${props.parentId}/comments`
    const { data } = await api.post(endpoint, { body: body.value })
    emit('added', data)
    body.value = ''
    showForm.value = false
  } catch {}
}

async function deleteComment(id) {
  try {
    await api.delete(`/comments/${id}`)
    const idx = props.comments.findIndex(c => c.id === id)
    if (idx !== -1) props.comments.splice(idx, 1)
  } catch {}
}

function timeAgo(d) {
  const diff = Date.now() - new Date(d).getTime()
  const m = Math.floor(diff / 60000)
  if (m < 1) return 'à l\'instant'
  if (m < 60) return `il y a ${m}min`
  return `il y a ${Math.floor(m / 60)}h`
}
</script>
