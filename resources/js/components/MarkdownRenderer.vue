<template>
  <!-- eslint-disable-next-line vue/no-v-html -- HTML utilisateur échappé par renderMarkdown -->
  <div class="markdown-body" v-html="renderMarkdown(content)"></div>
</template>

<script setup>
import { renderMarkdown } from '../utils/markdown'
import 'highlight.js/styles/github-dark.css'

defineProps({ content: { type: String, default: '' } })
</script>
