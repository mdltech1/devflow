<template>
  <div class="comments-section">
    <div v-if="comments.length" class="comments-list">
      <div v-for="comment in comments" :key="comment.id" class="comment">
        <span class="comment-body">{{ comment.body }}</span>
        <span class="comment-sep">–</span>
        <RouterLink :to="`/users/${comment.user?.username}`" class="comment-author">{{ comment.user?.name }}</RouterLink>
        <span class="comment-date">{{ timeAgo(comment.created_at) }}</span>
        <button v-if="auth.user && (auth.user.id === comment.user?.id || auth.user.is_admin)" class="comment-delete" aria-label="Supprimer le commentaire" @click="askDelete(comment.id)">×</button>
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

    <ConfirmModal
      v-model="modalOpen"
      title="Supprimer le commentaire"
      description="Voulez-vous vraiment supprimer ce commentaire ? Cette action est irréversible."
      confirm-label="Supprimer"
      :loading="modalLoading"
      @confirm="confirmDelete"
      @cancel="modalOpen = false"
    />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import ConfirmModal from './ConfirmModal.vue'
import api from '../api'
import { timeAgo } from '../utils/format'
import { useNotificationsStore } from '../stores/notifications'

const props = defineProps({
  comments: { type: Array, default: () => [] },
  type: String,
  parentId: Number,
})
const emit = defineEmits(['added'])

const auth = useAuthStore()
const notify = useNotificationsStore()
const showForm = ref(false)
const body = ref('')

const modalOpen = ref(false)
const modalLoading = ref(false)
const pendingDeleteId = ref(null)

function askDelete(id) {
  pendingDeleteId.value = id
  modalOpen.value = true
}

async function confirmDelete() {
  modalLoading.value = true
  try {
    await api.delete(`/comments/${pendingDeleteId.value}`)
    const idx = props.comments.findIndex(c => c.id === pendingDeleteId.value)
    if (idx !== -1) props.comments.splice(idx, 1)
    modalOpen.value = false
  } catch (e) {
    notify.add(e.response?.data?.message || 'Suppression impossible.', 'error')
  } finally {
    modalLoading.value = false
  }
}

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
  } catch (e) {
    notify.add(e.response?.data?.message || 'Commentaire non publié.', 'error')
  }
}
</script>
