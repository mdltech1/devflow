<template>
  <div class="post-layout" :class="{ 'post-layout--accepted': answer.is_accepted }">
    <VoteWidget :id="answer.id" type="answer" :votes="answer.votes_count" :initial-user-vote="answer.user_vote" :accepted="answer.is_accepted" />
    <div class="post-content">
      <div v-if="answer.is_accepted" class="accepted-banner">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
        Réponse acceptée
      </div>

      <template v-if="!editing">
        <MarkdownRenderer :content="answer.body" />
        <div class="post-footer">
          <div class="post-actions">
            <button v-if="canAccept" class="action-link action-link--accept" @click="$emit('accept')">✓ Accepter</button>
            <ReportButton v-if="auth.isAuthenticated && !auth.owns(answer)" :id="answer.id" type="answer" />
            <button v-if="auth.owns(answer)" class="action-link" @click="startEdit">Modifier</button>
            <button v-if="auth.canDelete(answer)" class="action-link action-link--danger" @click="$emit('delete')">Supprimer</button>
          </div>
          <div class="post-author-card">
            <span class="author-label">répondu</span>
            <img :src="answer.user?.avatar_url" :alt="answer.user?.name" class="author-avatar-lg" />
            <div>
              <RouterLink :to="`/users/${answer.user?.username}`" class="author-name-lg">{{ answer.user?.name }}</RouterLink>
              <span class="author-rep-lg">{{ answer.user?.reputation }} pts</span>
            </div>
          </div>
        </div>
      </template>

      <div v-else class="inline-edit">
        <textarea v-model="draft" class="edit-textarea" rows="10" />
        <div class="inline-edit-actions">
          <button class="btn-primary btn-sm" :disabled="saving || draft.length < 30" @click="save">
            <span v-if="saving" class="spinner-sm"></span>
            Enregistrer
          </button>
          <button class="btn-ghost btn-sm" @click="editing = false">Annuler</button>
        </div>
      </div>

      <CommentList v-model="answer.comments" type="answer" :parent-id="answer.id" />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import api from '../api'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'
import { errorMessage } from '../utils/errors'
import CommentList from './CommentList.vue'
import MarkdownRenderer from './MarkdownRenderer.vue'
import ReportButton from './ReportButton.vue'
import VoteWidget from './VoteWidget.vue'

const answer = defineModel('answer', { type: Object, required: true })
defineProps({ canAccept: { type: Boolean, default: false } })
defineEmits(['accept', 'delete'])

const auth = useAuthStore()
const notify = useNotificationsStore()

const editing = ref(false)
const saving = ref(false)
const draft = ref('')

function startEdit() {
  draft.value = answer.value.body
  editing.value = true
}

async function save() {
  saving.value = true
  try {
    const { data } = await api.put(`/answers/${answer.value.id}`, { body: draft.value })
    answer.value.body = data.body
    answer.value.updated_at = data.updated_at
    editing.value = false
    notify.add('Réponse modifiée avec succès.')
  } catch (e) {
    notify.add(errorMessage(e, 'Erreur lors de la modification.'), 'error')
  } finally {
    saving.value = false
  }
}
</script>
