import { describe, expect, it } from 'vitest'
import { renderMarkdown } from './markdown'

describe('renderMarkdown', () => {
  it.each([
    '<script>alert(1)</script>',
    '<img src=x onerror=alert(1)>',
    '```html\n<img src=x onerror=alert(1)>\n```',
    '```"><img src=x onerror=alert(1)>\ncode\n```',
  ])('échappe le HTML : %s', source => {
    expect(renderMarkdown(source)).not.toMatch(/<(script|img)/)
  })

  it.each(['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x', 'vbscript:x'])(
    'refuse les liens %s',
    url => expect(renderMarkdown(`[lien](${url})`)).not.toContain('<a '),
  )

  it('isole les liens externes', () => {
    expect(renderMarkdown('[site](https://example.com)')).toContain('rel="noopener noreferrer nofollow ugc"')
  })

  it('colore le code et rend les listes', () => {
    const html = renderMarkdown('1. un\n\n```php\necho 1;\n```')
    expect(html).toContain('<ol>')
    expect(html).toContain('hljs-')
  })

  it('accepte un contenu absent', () => expect(renderMarkdown(undefined)).toBe(''))
})
