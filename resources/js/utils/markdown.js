import MarkdownIt from 'markdown-it'
import hljs from 'highlight.js/lib/common'

// html: false échappe tout HTML saisi par les utilisateurs (protection XSS) ;
// markdown-it refuse aussi les liens javascript:, vbscript: et data:.
const md = new MarkdownIt({
  html: false,
  linkify: true,
  breaks: true,
  highlight: (code, lang) =>
    lang && hljs.getLanguage(lang) ? hljs.highlight(code, { language: lang }).value : '',
})

// Images distantes désactivées : elles permettraient de pister les lecteurs.
md.disable('image')

md.renderer.rules.link_open = (tokens, idx, options, env, self) => {
  tokens[idx].attrSet('target', '_blank')
  tokens[idx].attrSet('rel', 'noopener noreferrer nofollow ugc')
  return self.renderToken(tokens, idx, options)
}

export const renderMarkdown = source => md.render(source || '')
