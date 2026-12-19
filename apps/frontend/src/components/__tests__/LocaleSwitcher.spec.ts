import { afterEach, describe, expect, it } from 'vitest'

import { mount } from '@vue/test-utils'
import LocaleSwitcher from '@/components/LocaleSwitcher.vue'
import { applyLocale, i18n, localeStorageKey } from '@/i18n'

describe('LocaleSwitcher', () => {
  afterEach(() => {
    localStorage.clear()
    applyLocale([])
  })

  it.each(['fr', 'en'] as const)('applies and stores %s', async (locale) => {
    applyLocale([locale === 'fr' ? 'en' : 'fr'])
    const wrapper = mount(LocaleSwitcher)

    await wrapper.find('select').setValue(locale)

    expect(i18n.global.locale.value).toBe(locale)
    expect(document.documentElement.lang).toBe(locale)
    expect(localStorage.getItem(localeStorageKey)).toBe(locale)
    expect((wrapper.find('select').element as HTMLSelectElement).value).toBe(locale)
  })

  it.each(['fr', 'en'] as const)('names each language in its own language, in %s', (locale) => {
    applyLocale([locale])
    const wrapper = mount(LocaleSwitcher)

    expect(wrapper.findAll('option').map((option) => option.text())).toEqual([
      'Français',
      'English',
    ])
  })
})
