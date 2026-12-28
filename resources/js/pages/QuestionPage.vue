<template>
  <div>
  <ConfirmModal
    v-model="modal.open"
    :title="modal.title"
    :description="modal.description"
    :loading="modal.loading"
    @confirm="modal.onConfirm"
    @cancel="modal.open = false"
  />

  <div v-if="loading" class="loading-page"><div class="spinner"></div></div>

  <div v-else-if="question" class="page-question-layout">
  <div class="page-question">

    <!-- Question header -->
    <div class="question-header">
      <h1 class="question-page-title">{{ question.title }}</h1>
      <div class="question-meta-bar">
        <span>Posée le {{ formatDate(question.created_at) }}</span>
        <span>Active {{ timeAgo(question.updated_at) }}</span>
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
      <VoteWidget type="question" :id="question.id" :votes="question.votes_count" :initial-user-vote="question.user_vote" />
      <div class="post-content">

        <!-- View mode -->
        <template v-if="editingQuestion === null">
          <MarkdownRenderer :content="question.body" />
          <div class="post-footer">
            <div class="post-actions">
                      <button v-if="auth.isAuthenticated" class="action-link" :class="{ 'action-link--bookmarked': isBookmarked }" @click="toggleBookmark" :title="isBookmarked ? 'Retirer des favoris' : 'Sauvegarder'">
                <svg viewBox="0 0 20 20" :fill="isBookmarked ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.5" style="width:14px;height:14px"><path d="M5 4a2 2 0 012-2h6a2 2 0 012 2v14l-5-2.5L5 18V4z"/></svg>
                {{ isBookmarked ? 'Sauvegardée' : 'Sauvegarder' }}
              </button>
              <ReportButton v-if="auth.isAuthenticated && auth.user?.id !== question.user?.id" type="question" :id="question.id" />
              <button v-if="auth.user?.id === question.user?.id" class="action-link" @click="startEditQuestion">Modifier</button>
              <button v-if="canDelete(question)" class="action-link action-link--danger" @click="deleteQuestion">Supprimer</button>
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

        <!-- Edit mode (question) -->
        <div v-else class="inline-edit">
          <div class="form-group">
            <label class="form-label">Titre</label>
            <input v-model="editingQuestion.title" type="text" class="form-input" maxlength="255" />
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea v-model="editingQuestion.body" class="edit-textarea" rows="10" />
          </div>
          <!-- Tag editor -->
          <div class="form-group">
            <label class="form-label">Tags</label>
            <div class="tag-input-pills" @click="$el.querySelector('.tag-input')?.focus()">
              <span v-for="(tag, i) in editingQuestion.tags" :key="i" class="tag-pill tag-pill--removable" :style="{'--tag-color':'#6366f1'}">
                {{ tag }}
                <button type="button" @click.stop="editingQuestion.tags.splice(i,1)">×</button>
              </span>
              <input
                v-if="editingQuestion.tags.length < 5"
                v-model="editTagInput"
                class="tag-input"
                placeholder="Ajouter un tag…"
                @keydown="onEditTagKeydown"
                list="edit-tag-suggestions"
              />
              <datalist id="edit-tag-suggestions">
                <option v-for="s in tagSuggestions" :key="s" :value="s" />
              </datalist>
            </div>
          </div>
          <div class="inline-edit-actions">
            <button class="btn-primary btn-sm"
              :disabled="editingQuestion.saving || editingQuestion.body.length < 30 || editingQuestion.title.length < 15 || !editingQuestion.tags.length"
              @click="saveQuestion">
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
      <div class="answers-header">
        <h2 class="answers-title">{{ question.answers.length }} Réponse{{ question.answers.length > 1 ? 's' : '' }}</h2>
        <!-- Sort controls -->
        <div class="answer-sort">
          <button v-for="s in answerSorts" :key="s.value"
            class="answer-sort-btn" :class="{ 'answer-sort-btn--active': answerSort === s.value }"
            @click="answerSort = s.value">
            {{ s.label }}
          </button>
        </div>
      </div>

      <div v-for="answer in sortedAnswers" :key="answer.id" class="post-layout" :class="{ 'post-layout--accepted': answer.is_accepted }">
        <VoteWidget type="answer" :id="answer.id" :votes="answer.votes_count" :initial-user-vote="answer.user_vote" :accepted="answer.is_accepted" />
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
                <ReportButton v-if="auth.isAuthenticated && auth.user?.id !== answer.user?.id" type="answer" :id="answer.id" />
                <button v-if="auth.user?.id === answer.user?.id" class="action-link" @click="startEditAnswer(answer)">Modifier</button>
                <button v-if="canDelete(answer)" class="action-link action-link--danger" @click="deleteAnswer(answer)">Supprimer</button>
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

          <!-- Edit mode (answer) -->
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
        <!-- Preview toggle -->
        <div class="answer-tabs">
          <button type="button" class="answer-tab" :class="{ 'answer-tab--active': !showAnswerPreview }" @click="showAnswerPreview = false">Rédiger</button>
          <button type="button" class="answer-tab" :class="{ 'answer-tab--active': showAnswerPreview }" @click="showAnswerPreview = true" :disabled="!answerBody">Aperçu</button>
        </div>
        <textarea v-if="!showAnswerPreview" v-model="answerBody" class="answer-textarea" placeholder="Rédigez votre réponse en Markdown..." rows="10"></textarea>
        <div v-else class="preview-box" style="min-height:200px">
          <MarkdownRenderer :content="answerBody" />
        </div>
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

  <!-- Related questions sidebar -->
  <aside v-if="relatedQuestions.length" class="related-sidebar">
    <div class="related-card">
      <h3 class="related-title">Questions connexes</h3>
      <div class="related-list">
        <RouterLink
          v-for="q in relatedQuestions"
          :key="q.id"
          :to="`/questions/${q.slug}`"
          class="related-item"
        >
          <span class="related-votes" :class="{ 'related-votes--accepted': q.accepted_answer_id }">{{ q.votes_count }}</span>
          <span class="related-q-title">{{ q.title }}</span>
        </RouterLink>
      </div>
    </div>
  </aside>

  </div>
  <NotFoundPage v-else />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, reactive } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useNotificationsStore } from '../stores/notifications'
import VoteWidget from '../components/VoteWidget.vue'
import MarkdownRenderer from '../components/MarkdownRenderer.vue'
import CommentList from '../components/CommentList.vue'
import ConfirmModal from '../components/ConfirmModal.vue'
import ReportButton from '../components/ReportButton.vue'
import NotFoundPage from './NotFoundPage.vue'
import api from '../api'
import { timeAgo, normalizeTag } from '../utils/format'

const route  = useRoute()
const router = useRouter()
const auth   = useAuthStore()
const notify = useNotificationsStore()

const question          = ref(null)
const loading           = ref(true)
const answerBody        = ref('')
const submitting        = ref(false)
const showAnswerPreview = ref(false)
const tagSuggestions    = ref([])
const relatedQuestions  = ref([])
const isBookmarked      = ref(false)

async function toggleBookmark() {
  try {
    const { data } = await api.post(`/questions/${question.value.id}/bookmark`)
    isBookmarked.value = data.bookmarked
    notify.add(data.bookmarked ? 'Question sauvegardée.' : 'Question retirée des favoris.')
  } catch { notify.add('Erreur.', 'error') }
}

// Answer sort
const answerSort  = ref('votes')
const answerSorts = [
  { value: 'votes',   label: 'Plus votées' },
  { value: 'newest',  label: 'Plus récentes' },
  { value: 'oldest',  label: 'Plus anciennes' },
]
const sortedAnswers = computed(() => {
  if (!question.value?.answers) return []
  const arr = [...question.value.answers]
  if (answerSort.value === 'votes')   return arr.sort((a, b) => b.is_accepted - a.is_accepted || b.votes_count - a.votes_count)
  if (answerSort.value === 'newest')  return arr.sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
  if (answerSort.value === 'oldest')  return arr.sort((a, b) => new Date(a.created_at) - new Date(b.created_at))
  return arr
})

// Inline edit — question
const editingQuestion = ref(null)
const editTagInput    = ref('')

function onEditTagKeydown(e) {
  if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addEditTag() }
  else if (e.key === 'Backspace') onEditTagBackspace()
}

function onEditTagBackspace() {
  if (!editTagInput.value && editingQuestion.value?.tags.length)
    editingQuestion.value.tags.pop()
}

function addEditTag() {
  const t = normalizeTag(editTagInput.value)
  if (t && !editingQuestion.value.tags.includes(t) && editingQuestion.value.tags.length < 5)
    editingQuestion.value.tags.push(t)
  editTagInput.value = ''
}

function startEditQuestion() {
  editingQuestion.value = {
    title:  question.value.title,
    body:   question.value.body,
    tags:   question.value.tags.map(t => t.name),
    saving: false,
  }
  editTagInput.value = ''
}

async function saveQuestion() {
  if (editTagInput.value.trim()) addEditTag()
  editingQuestion.value.saving = true
  try {
    const { data } = await api.put(`/questions/${question.value.id}`, {
      title: editingQuestion.value.title,
      body:  editingQuestion.value.body,
      tags:  editingQuestion.value.tags,
    })
    question.value.title      = data.title
    question.value.body       = data.body
    question.value.tags       = data.tags
    question.value.updated_at = data.updated_at
    editingQuestion.value = null
    notify.add('Question modifiée avec succès.')
  } catch {
    editingQuestion.value.saving = false
    notify.add('Erreur lors de la modification.', 'error')
  }
}

// Inline edit — answer
const editingAnswerId     = ref(null)
const editingAnswerBody   = ref('')
const editingAnswerSaving = ref(false)

function startEditAnswer(answer) {
  editingAnswerId.value     = answer.id
  editingAnswerBody.value   = answer.body
  editingAnswerSaving.value = false
}

async function saveAnswer(answer) {
  editingAnswerSaving.value = true
  try {
    const { data } = await api.put(`/answers/${answer.id}`, { body: editingAnswerBody.value })
    answer.body       = data.body
    answer.updated_at = data.updated_at
    editingAnswerId.value = null
    notify.add('Réponse modifiée avec succès.')
  } catch {
    editingAnswerSaving.value = false
    notify.add('Erreur lors de la modification.', 'error')
  }
}

const canDelete = post => !!auth.user && (auth.user.id === post.user?.id || auth.user.is_admin)

// Delete modal
const modal = reactive({ open: false, title: '', description: '', loading: false, onConfirm: () => {} })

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
      } catch (e) {
        modal.loading = false
        notify.add(e.response?.data?.message || 'Suppression impossible.', 'error')
      }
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
      } catch (e) {
        modal.loading = false
        notify.add(e.response?.data?.message || 'Suppression impossible.', 'error')
      }
    },
  })
}

onMounted(async () => {
  try {
    const [qRes, tagsRes] = await Promise.all([
      api.get(`/questions/${route.params.slug}`),
      api.get('/tags', { params: { per_page: 50 } }),
    ])
    question.value       = qRes.data
    tagSuggestions.value = tagsRes.data.data.map(t => t.name)

    // Load related questions and bookmark state in background
    api.get(`/questions/${question.value.id}/related`)
      .then(r => { relatedQuestions.value = r.data })
      .catch(() => {})

    if (auth.isAuthenticated) {
      isBookmarked.value = question.value.is_bookmarked
    }
  } catch (e) {
    if (e.response?.status !== 404) notify.add('Impossible de charger la question.', 'error')
  }
  finally  { loading.value = false }
})

async function submitAnswer() {
  if (submitting.value) return
  submitting.value = true
  try {
    const { data } = await api.post(`/questions/${question.value.id}/answers`, { body: answerBody.value })
    data.comments = []
    question.value.answers.push(data)
    question.value.answers_count++
    answerBody.value       = ''
    showAnswerPreview.value = false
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
  } catch (e) {
    notify.add(e.response?.data?.message || 'Erreur.', 'error')
  }
}

function formatDate(d) {
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>
