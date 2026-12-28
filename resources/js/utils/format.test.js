import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { normalizeTag, timeAgo } from './format'

describe('normalizeTag', () => {
  it.each([
    ['API REST', 'api-rest'],
    ['Sécurité', 'securite'],
    ['C#', 'c#'],
    ['C++', 'c++'],
    ['  Vue.js  ', 'vue.js'],
    ['<script>', 'script'],
  ])('%s → %s', (input, expected) => expect(normalizeTag(input)).toBe(expected))
})

describe('timeAgo', () => {
  beforeEach(() => vi.useFakeTimers({ now: new Date('2026-06-15T12:00:00Z') }))
  afterEach(() => vi.useRealTimers())

  it.each([
    ['2026-06-15T11:59:40Z', "à l'instant"],
    ['2026-06-15T11:15:00Z', 'il y a 45 min'],
    ['2026-06-15T07:00:00Z', 'il y a 5 h'],
    ['2026-06-12T12:00:00Z', 'il y a 3 j'],
    ['2026-03-01T12:00:00Z', 'il y a 3 mois'],
  ])('%s → %s', (date, expected) => expect(timeAgo(date)).toBe(expected))
})
