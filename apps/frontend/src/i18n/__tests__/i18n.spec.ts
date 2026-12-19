import { afterEach, describe, expect, it } from 'vitest'

import { applyLocale, i18n, pickLocale } from '@/i18n'
import en from '@/locales/en.json'
import fr from '@/locales/fr.json'

function flattenKeys(messages: object, prefix = ''): string[] {
  return Object.entries(messages).flatMap(([key, value]) => {
    const path = prefix ? `${prefix}.${key}` : key

    return typeof value === 'object' && value !== null ? flattenKeys(value, path) : [path]
  })
}

describe('pickLocale', () => {
  it.each([
    [['en-US'], 'en'],
    [['fr-FR'], 'fr'],
    [['de', 'en'], 'en'],
    [['de', 'fr'], 'fr'],
    [['de'], 'en'],
    [[], 'en'],
  ])('picks the locale of %j: %s', (languages, expected) => {
    expect(pickLocale(languages)).toBe(expected)
  })
})

describe('applyLocale', () => {
  afterEach(() => {
    applyLocale([])
  })

  it('sets the locale of the messages and the lang of the page', () => {
    applyLocale(['fr-FR'])

    expect(i18n.global.locale.value).toBe('fr')
    expect(document.documentElement.lang).toBe('fr')
  })
})

describe('locale files', () => {
  const keys = { fr: flattenKeys(fr), en: flattenKeys(en) }

  it.each([
    ['fr', 'en'],
    ['en', 'fr'],
  ] as const)('every key of %s.json is in %s.json', (source, target) => {
    const missing = keys[source]
      .filter((key) => !keys[target].includes(key))
      .map((key) => `${key} is missing from ${target}.json`)

    expect(missing).toEqual([])
  })
})
