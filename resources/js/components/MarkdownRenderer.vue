<template>
  <div class="markdown-body" v-html="rendered"></div>
</template>

<script setup>
import { computed } from 'vue'
import MarkdownIt from 'markdown-it'
import hljs from 'highlight.js/lib/common'
import 'highlight.js/styles/github-dark.css'

const props = defineProps({ content: String })

// html: false échappe tout HTML saisi par les utilisateurs (protection XSS) ;
// markdown-it refuse aussi les liens javascript:, vbscript: et data:.
const md = new MarkdownIt({
  html: false,
  linkify: true,
  breaks: true,
  highlight: (code, lang) =>
    lang && hljs.getLanguage(lang) ? hljs.highlight(code, { language: lang }).value : '',
})

// Images distantes désactivées (pistage des lecteurs) : affichées comme texte.
md.disable('image')

md.renderer.rules.link_open = (tokens, idx, options, env, self) => {
  tokens[idx].attrSet('target', '_blank')
  tokens[idx].attrSet('rel', 'noopener noreferrer nofollow ugc')
  return self.renderToken(tokens, idx, options)
}

const rendered = computed(() => md.render(props.content || ''))
</script>
