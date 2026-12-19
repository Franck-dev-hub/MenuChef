import { afterEach, describe, expect, it, vi } from 'vitest'

import { applyLocale, chooseLocale, i18n, localeStorageKey, pickLocale, startLocale } from '@/i18n'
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

describe('startLocale', () => {
  afterEach(() => {
    vi.restoreAllMocks()
    localStorage.clear()
    applyLocale([])
  })

  it.each([
    ['en', ['fr-FR'], 'en'],
    ['de', ['fr-FR'], 'fr'],
    ['', ['fr-FR'], 'fr'],
    [null, ['fr-FR'], 'fr'],
    [null, ['en-US'], 'en'],
  ])('with %j stored and a %j browser, starts in %s', (stored, languages, expected) => {
    if (stored !== null) {
      localStorage.setItem(localeStorageKey, stored)
    }

    expect(startLocale(languages)).toBe(expected)
    expect(i18n.global.locale.value).toBe(expected)
  })

  it('follows the browser when the storage throws', () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new DOMException('Blocked', 'SecurityError')
    })

    expect(startLocale(['fr-FR'])).toBe('fr')
  })
})

describe('chooseLocale', () => {
  afterEach(() => {
    vi.restoreAllMocks()
    localStorage.clear()
    applyLocale([])
  })

  it('applies and stores the locale', () => {
    chooseLocale('fr')

    expect(i18n.global.locale.value).toBe('fr')
    expect(localStorage.getItem(localeStorageKey)).toBe('fr')
  })

  it('still applies the locale when the storage throws', () => {
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new DOMException('Blocked', 'SecurityError')
    })

    chooseLocale('fr')

    expect(i18n.global.locale.value).toBe('fr')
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
