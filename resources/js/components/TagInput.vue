<template>
  <div class="tag-input-pills" @click="inputRef?.focus()">
    <span v-for="(tag, i) in tags" :key="tag" class="tag-pill tag-pill--removable" style="--tag-color: #6366f1">
      {{ tag }}
      <button type="button" :aria-label="`Retirer ${tag}`" @click.stop="remove(i)">×</button>
    </span>
    <input
      v-if="tags.length < MAX_TAGS"
      ref="inputRef"
      v-model="draft"
      class="tag-input"
      placeholder="Ajouter un tag et appuyer sur Entrée…"
      list="tag-suggestions"
      @keydown="onKeydown"
      @blur="add"
    />
    <datalist id="tag-suggestions">
      <option v-for="s in suggestions" :key="s" :value="s" />
    </datalist>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api'
import { normalizeTag } from '../utils/format'

const MAX_TAGS = 5

const tags = defineModel({ type: Array, required: true })
const inputRef = ref(null)
const draft = ref('')
const suggestions = ref([])

function add() {
  const tag = normalizeTag(draft.value)
  if (tag && !tags.value.includes(tag)) tags.value = [...tags.value, tag]
  draft.value = ''
}

function remove(index) {
  tags.value = tags.value.filter((_, i) => i !== index)
}

function onKeydown(e) {
  if (e.key === 'Enter' || e.key === ',') {
    e.preventDefault()
    add()
  } else if (e.key === 'Backspace' && !draft.value && tags.value.length) {
    remove(tags.value.length - 1)
  }
}

onMounted(async () => {
  try {
    const { data } = await api.get('/tags', { params: { per_page: 50 } })
    suggestions.value = data.data.map(t => t.name)
  } catch { /* les suggestions sont facultatives */ }
})
</script>
