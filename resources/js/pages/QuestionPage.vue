<template>
  <!-- Confirm delete modal -->
  <ConfirmModal
    v-model="modal.open"
    :title="modal.title"
    :description="modal.description"
    :loading="modal.loading"
    @confirm="modal.onConfirm"
    @cancel="modal.open = false"
  />

  <div v-if="loading" class="loading-page">
    <div class="spinner"></div>
  </div>

  <div v-else-if="question" class="page-question">
    <!-- Question header -->
    <div class="question-header">
      <h1 class="question-page-title">{{ question.title }}</h1>
      <div class="question-meta-bar">
        <span>Posée le {{ formatDate(question.created_at) }}</span>
        <span>Modifiée {{ timeAgo(question.updated_at) }}</span>
        <span>{{ question.views }} vue{{ question.views !== 1 ? 's' : '' }}</span>
        <RouterLink v-if="auth.isAuthenticated" to="/ask" class="btn-ask-sm ml-auto">Poser une question</RouterLink>
      </div>
      <div class="question-tags">
        <RouterLink v-for="tag in question.tags" :key="tag.id" :to="`/?tag=${tag.slug}`" class="tag-pill" :style="{ '--tag-color': tag.color }">
          {{ tag.name }}
        </RouterLink>
      </div>
    </div>

    <!-- Question body -->
    <div class="post-layout">
      <VoteWidget type="question" :id="question.id" :votes="question.votes_count" />
      <div class="post-content">

        <!-- View mode -->
        <template v-if="editingQuestion === null">
          <MarkdownRenderer :content="question.body" />
          <div class="post-footer">
            <div class="post-actions">
              <button v-if="auth.user?.id === question.user?.id" class="action-link" @click="startEditQuestion">Modifier</button>
              <button v-if="auth.user?.id === question.user?.id" class="action-link action-link--danger" @click="deleteQuestion">Supprimer</button>
            </div>
            <div class="post-author-card">
              <span class="author-label">posée</span>
              <img :src="question.user?.avatar_url" class="author-avatar-lg" />
              <div>
                <RouterLink :to="`/users/${question.user?.username}`" class="author-name-lg">{{ question.user?.name }}</RouterLink>
                <span class="author-rep-lg">{{ question.user?.reputation }} pts</span>
              </div>
            </div>
          </div>
        </template>

        <!-- Edit mode -->
        <div v-else class="inline-edit">
          <div class="form-group">
            <label class="form-label">Titre</label>
            <input v-model="editingQuestion.title" type="text" class="form-input" maxlength="255" />
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea v-model="editingQuestion.body" class="edit-textarea" rows="12" />
          </div>
          <div class="inline-edit-actions">
            <button class="btn-primary btn-sm" :disabled="editingQuestion.saving || editingQuestion.body.length < 30 || editingQuestion.title.length < 15" @click="saveQuestion">
              <span v-if="editingQuestion.saving" class="spinner-sm"></span>
              Enregistrer
            </button>
            <button class="btn-ghost btn-sm" @click="editingQuestion = null">Annuler</button>
          </div>
        </div>

        <CommentList :comments="question.comments" type="question" :parent-id="question.id" @added="q => question.comments.push(q)" />
      </div>
    </div>

    <!-- Answers -->
    <div v-if="question.answers?.length" class="answers-section">
      <h2 class="answers-title">{{ question.answers.length }} Réponse{{ question.answers.length > 1 ? 's' : '' }}</h2>
      <div v-for="answer in question.answers" :key="answer.id" class="post-layout" :class="{ 'post-layout--accepted': answer.is_accepted }">
        <VoteWidget type="answer" :id="answer.id" :votes="answer.votes_count" :accepted="answer.is_accepted" />
        <div class="post-content">
          <div v-if="answer.is_accepted" class="accepted-banner">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            Réponse acceptée
          </div>

          <!-- View mode -->
          <template v-if="editingAnswerId !== answer.id">
            <MarkdownRenderer :content="answer.body" />
            <div class="post-footer">
              <div class="post-actions">
                <button v-if="auth.user?.id === question.user?.id && !question.accepted_answer_id" class="action-link action-link--accept" @click="acceptAnswer(answer)">✓ Accepter</button>
                <button v-if="auth.user?.id === answer.user?.id" class="action-link" @click="startEditAnswer(answer)">Modifier</button>
                <button v-if="auth.user?.id === answer.user?.id" class="action-link action-link--danger" @click="deleteAnswer(answer)">Supprimer</button>
              </div>
              <div class="post-author-card">
                <span class="author-label">répondu</span>
                <img :src="answer.user?.avatar_url" class="author-avatar-lg" />
                <div>
                  <RouterLink :to="`/users/${answer.user?.username}`" class="author-name-lg">{{ answer.user?.name }}</RouterLink>
                  <span class="author-rep-lg">{{ answer.user?.reputation }} pts</span>
                </div>
              </div>
            </div>
          </template>

          <!-- Edit mode -->
          <div v-else class="inline-edit">
            <textarea v-model="editingAnswerBody" class="edit-textarea" rows="10" />
            <div class="inline-edit-actions">
              <button class="btn-primary btn-sm" :disabled="editingAnswerSaving || editingAnswerBody.length < 30" @click="saveAnswer(answer)">
                <span v-if="editingAnswerSaving" class="spinner-sm"></span>
                Enregistrer
              </button>
              <button class="btn-ghost btn-sm" @click="editingAnswerId = null">Annuler</button>
            </div>
          </div>

          <CommentList :comments="answer.comments" type="answer" :parent-id="answer.id" @added="c => answer.comments.push(c)" />
        </div>
      </div>
    </div>

    <!-- Answer form -->
    <div v-if="auth.isAuthenticated" class="answer-form-section">
      <h2 class="answers-title">Votre réponse</h2>
      <form @submit.prevent="submitAnswer" class="answer-form">
        <textarea v-model="answerBody" class="answer-textarea" placeholder="Rédigez votre réponse en Markdown..." rows="10"></textarea>
        <div class="answer-form-footer">
          <span class="answer-char-count" :class="{ 'answer-char-count--ok': answerBody.length >= 30 }">
            {{ answerBody.length }}/30 caractères minimum
          </span>
          <button type="submit" class="btn-primary" :disabled="submitting || answerBody.length < 30">
            <span v-if="submitting" class="spinner-sm"></span>
            Publier votre réponse
          </button>
        </div>
      </form>
    </div>
    <div v-else class="answer-login-prompt">
      <p>
        <RouterLink to="/login" class="link">Connectez-vous</RouterLink> ou
        <RouterLink to="/register" class="link">inscrivez-vous</RouterLink> pour répondre à cette question.
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'
import VoteWidget from '../components/VoteWidget.vue'
import MarkdownRenderer from '../components/MarkdownRenderer.vue'
import CommentList from '../components/CommentList.vue'
import ConfirmModal from '../components/ConfirmModal.vue'
import api from '../api'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const notify = useNotificationsStore()

const question = ref(null)
const loading = ref(true)
const answerBody = ref('')
const submitting = ref(false)

// Inline edit — question
const editingQuestion = ref(null)

function startEditQuestion() {
  editingQuestion.value = { title: question.value.title, body: question.value.body, saving: false }
}

async function saveQuestion() {
  editingQuestion.value.saving = true
  try {
    const { data } = await api.put(`/questions/${question.value.id}`, {
      title: editingQuestion.value.title,
      body:  editingQuestion.value.body,
    })
    question.value.title = data.title
    question.value.body  = data.body
    question.value.updated_at = data.updated_at
    editingQuestion.value = null
    notify.add('Question modifiée avec succès.')
  } catch {
    editingQuestion.value.saving = false
    notify.add('Erreur lors de la modification.', 'error')
  }
}

// Inline edit — answer
const editingAnswerId = ref(null)
const editingAnswerBody = ref('')
const editingAnswerSaving = ref(false)

function startEditAnswer(answer) {
  editingAnswerId.value = answer.id
  editingAnswerBody.value = answer.body
  editingAnswerSaving.value = false
}

async function saveAnswer(answer) {
  editingAnswerSaving.value = true
  try {
    const { data } = await api.put(`/answers/${answer.id}`, { body: editingAnswerBody.value })
    answer.body = data.body
    answer.updated_at = data.updated_at
    editingAnswerId.value = null
    notify.add('Réponse modifiée avec succès.')
  } catch {
    editingAnswerSaving.value = false
    notify.add('Erreur lors de la modification.', 'error')
  }
}

// Delete modal
const modal = reactive({
  open: false, title: '', description: '', loading: false, onConfirm: () => {},
})

function openModal({ title, description, onConfirm }) {
  Object.assign(modal, { title, description, loading: false, onConfirm, open: true })
}

function deleteAnswer(answer) {
  openModal({
    title: 'Supprimer la réponse',
    description: 'Êtes-vous sûr de vouloir supprimer cette réponse ? Cette action est définitive.',
    onConfirm: async () => {
      modal.loading = true
      try {
        await api.delete(`/answers/${answer.id}`)
        question.value.answers = question.value.answers.filter(a => a.id !== answer.id)
        question.value.answers_count--
        modal.open = false
        notify.add('Réponse supprimée.')
      } catch { modal.loading = false }
    },
  })
}

function deleteQuestion() {
  openModal({
    title: 'Supprimer la question',
    description: 'Êtes-vous sûr de vouloir supprimer cette question ? Toutes les réponses associées seront également supprimées.',
    onConfirm: async () => {
      modal.loading = true
      try {
        await api.delete(`/questions/${question.value.id}`)
        notify.add('Question supprimée.')
        router.push('/')
      } catch { modal.loading = false }
    },
  })
}

onMounted(async () => {
  try {
    const { data } = await api.get(`/questions/${route.params.slug}`)
    question.value = data
  } catch { router.push('/') }
  finally { loading.value = false }
})

async function submitAnswer() {
  if (submitting.value) return
  submitting.value = true
  try {
    const { data } = await api.post(`/questions/${question.value.id}/answers`, { body: answerBody.value })
    data.comments = []
    question.value.answers.push(data)
    question.value.answers_count++
    answerBody.value = ''
    notify.add('Réponse publiée avec succès.')
  } catch (e) {
    notify.add(e.response?.data?.message || 'Erreur lors de la publication.', 'error')
  } finally { submitting.value = false }
}

async function acceptAnswer(answer) {
  try {
    await api.post(`/answers/${answer.id}/accept`)
    question.value.accepted_answer_id = answer.id
    question.value.answers.forEach(a => { a.is_accepted = a.id === answer.id })
    notify.add('Réponse acceptée.')
  } catch {}
}

function formatDate(d) {
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })
}

function timeAgo(d) {
  const diff = Date.now() - new Date(d).getTime()
  const m = Math.floor(diff / 60000)
  if (m < 1) return 'à l\'instant'
  if (m < 60) return `il y a ${m}min`
  const h = Math.floor(m / 60)
  if (h < 24) return `il y a ${h}h`
  return `il y a ${Math.floor(h / 24)}j`
}
</script>
