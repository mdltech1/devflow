<template>
  <div class="page-ask">
    <div class="ask-header">
      <h1 class="page-title">Poser une question</h1>
      <p class="page-subtitle">Décrivez votre problème clairement pour obtenir de meilleures réponses.</p>
    </div>

    <div class="ask-layout">
      <form @submit.prevent="submit" class="ask-form">

        <!-- Title -->
        <div class="form-section">
          <div class="form-group">
            <label class="form-label">Titre</label>
            <p class="form-hint">Soyez précis. Imaginez que vous posez la question à un collègue expérimenté.</p>
            <input
              v-model="form.title"
              type="text"
              class="form-input"
              :class="{ 'form-input--error': errors.title }"
              placeholder="ex: Comment inverser une chaîne de caractères en Python ?"
              maxlength="255"
            />
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:2px">
              <span v-if="errors.title" class="form-error">{{ errors.title }}</span>
              <span class="form-counter" style="margin-left:auto">{{ form.title.length }}/255</span>
            </div>
          </div>
        </div>

        <!-- Body -->
        <div class="form-section">
          <div class="form-group">
            <label class="form-label">Description détaillée</label>
            <p class="form-hint">Incluez le contexte, ce que vous avez essayé, et le comportement attendu. Markdown supporté.</p>
            <div class="editor-wrap">
              <div class="editor-toolbar">
                <button type="button" class="toolbar-btn" @click="insert('**', '**')" title="Gras"><b>B</b></button>
                <button type="button" class="toolbar-btn" @click="insert('_', '_')" title="Italique"><i>I</i></button>
                <button type="button" class="toolbar-btn" @click="insert('`', '`')" title="Code inline"><code style="font-size:.75rem">&lt;/&gt;</code></button>
                <button type="button" class="toolbar-btn" @click="insertBlock('```javascript\n', '\n```')" title="Bloc de code">⌨</button>
                <button type="button" class="toolbar-btn" @click="insert('[', '](url)')" title="Lien">🔗</button>
                <button type="button" class="toolbar-btn" @click="insert('## ', '')" title="Titre">H</button>
                <button type="button" class="toolbar-btn" @click="insert('* ', '')" title="Liste">•</button>
              </div>
              <textarea
                ref="bodyRef"
                v-model="form.body"
                class="form-textarea"
                :class="{ 'form-textarea--error': errors.body }"
                placeholder="Décrivez votre problème en détail..."
                rows="12"
              ></textarea>
            </div>
            <span v-if="errors.body" class="form-error">{{ errors.body }}</span>
          </div>
        </div>

        <!-- Preview -->
        <div v-if="form.body.length > 10" class="form-section">
          <div class="form-group">
            <label class="form-label">Aperçu</label>
            <div class="preview-box">
              <MarkdownRenderer :content="form.body" />
            </div>
          </div>
        </div>

        <!-- Tags -->
        <div class="form-section">
          <div class="form-group">
            <label class="form-label">Tags</label>
            <p class="form-hint">Ajoutez jusqu'à 5 tags pour décrire les technologies concernées.</p>
            <div class="tag-input-pills" @click="$el.querySelector('.tag-input')?.focus()">
              <span v-for="(tag, i) in form.tags" :key="i" class="tag-pill tag-pill--removable" :style="{'--tag-color': '#6366f1'}">
                {{ tag }}
                <button type="button" @click.stop="removeTag(i)">×</button>
              </span>
              <input
                v-if="form.tags.length < 5"
                v-model="tagInput"
                class="tag-input"
                placeholder="Ajouter un tag et appuyer sur Entrée..."
                @keydown="onTagKeydown"
                list="tag-suggestions"
              />
              <datalist id="tag-suggestions">
                <option v-for="s in tagSuggestions" :key="s" :value="s" />
              </datalist>
            </div>
            <span v-if="errors.tags" class="form-error">{{ errors.tags }}</span>
          </div>
        </div>

        <!-- Submit -->
        <div style="display:flex; align-items:center; gap:12px">
          <button type="submit" class="btn-primary btn-lg" :disabled="submitting">
            <span v-if="submitting" class="spinner-sm"></span>
            Publier la question
          </button>
          <RouterLink to="/" class="btn-ghost">Annuler</RouterLink>
        </div>

        <div v-if="submitError" class="alert-error" style="margin-top:12px">{{ submitError }}</div>
      </form>

      <!-- Tips sidebar -->
      <aside class="ask-tips">
        <div class="tips-card">
          <div class="tips-card-header">
            <h3 class="tips-title">Conseils pour une bonne question</h3>
          </div>
          <div class="tips-body">
            <ul class="tips-list">
              <li>
                <span class="tip-icon">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
                </span>
                <span><strong>Résumez</strong> votre problème en une phrase claire</span>
              </li>
              <li>
                <span class="tip-icon">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/></svg>
                </span>
                <span><strong>Décrivez</strong> ce que vous avez déjà essayé</span>
              </li>
              <li>
                <span class="tip-icon">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.316 3.051a1 1 0 01.633 1.265l-4 12a1 1 0 11-1.898-.632l4-12a1 1 0 011.265-.633zM5.707 6.293a1 1 0 010 1.414L3.414 10l2.293 2.293a1 1 0 11-1.414 1.414l-3-3a1 1 0 010-1.414l3-3a1 1 0 011.414 0zm8.586 0a1 1 0 011.414 0l3 3a1 1 0 010 1.414l-3 3a1 1 0 11-1.414-1.414L16.586 10l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </span>
                <span><strong>Incluez</strong> du code si pertinent</span>
              </li>
              <li>
                <span class="tip-icon">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M17.707 9.293a1 1 0 010 1.414l-7 7a1 1 0 01-1.414 0l-7-7A.997.997 0 012 10V5a3 3 0 013-3h5c.256 0 .512.098.707.293l7 7zM5 6a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                </span>
                <span><strong>Taguez</strong> avec les bonnes technologies</span>
              </li>
              <li>
                <span class="tip-icon">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                </span>
                <span><strong>Vérifiez</strong> que la question n'existe pas déjà</span>
              </li>
            </ul>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import MarkdownRenderer from '../components/MarkdownRenderer.vue'
import api from '../api'
import { normalizeTag } from '../utils/format'

const router = useRouter()
const form = ref({ title: '', body: '', tags: [] })
const errors = ref({})
const submitting = ref(false)
const submitError = ref('')
const tagInput = ref('')
const tagSuggestions = ref([])
const bodyRef = ref(null)

onMounted(async () => {
  try {
    const { data } = await api.get('/tags', { params: { per_page: 50 } })
    tagSuggestions.value = data.data.map(t => t.name)
  } catch {}
})

function addTag() {
  const t = normalizeTag(tagInput.value)
  if (t && !form.value.tags.includes(t) && form.value.tags.length < 5) form.value.tags.push(t)
  tagInput.value = ''
}
function removeTag(i) { form.value.tags.splice(i, 1) }
function onTagKeydown(e) {
  if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addTag() }
  else if (e.key === 'Backspace') onTagBackspace()
}
function onTagBackspace() { if (!tagInput.value && form.value.tags.length) form.value.tags.pop() }

function insert(before, after) {
  const el = bodyRef.value
  const start = el.selectionStart, end = el.selectionEnd
  const selected = form.value.body.slice(start, end) || 'texte'
  form.value.body = form.value.body.slice(0, start) + before + selected + after + form.value.body.slice(end)
}
function insertBlock(before, after) {
  const el = bodyRef.value
  const start = el.selectionStart
  form.value.body = form.value.body.slice(0, start) + before + 'votre code ici' + after + form.value.body.slice(start)
}

async function submit() {
  errors.value = {}; submitError.value = ''
  if (tagInput.value.trim()) addTag()
  if (form.value.title.length < 15) { errors.value.title = 'Le titre doit comporter au moins 15 caractères.'; return }
  if (form.value.body.length < 30)  { errors.value.body  = 'La description doit comporter au moins 30 caractères.'; return }
  if (!form.value.tags.length)      { errors.value.tags  = 'Ajoutez au moins un tag.'; return }
  submitting.value = true
  try {
    const { data } = await api.post('/questions', form.value)
    router.push({ name: 'question', params: { slug: data.slug } })
  } catch (e) {
    const errs = e.response?.data?.errors
    if (errs) Object.keys(errs).forEach(k => { errors.value[k.split('.')[0]] = errs[k][0] })
    else submitError.value = e.response?.data?.message || 'Une erreur est survenue.'
  } finally { submitting.value = false }
}
</script>
