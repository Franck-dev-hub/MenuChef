import { createI18n } from 'vue-i18n'

import en from '@/locales/en.json'
import fr from '@/locales/fr.json'

export const supportedLocales = ['fr', 'en'] as const

export type SupportedLocale = (typeof supportedLocales)[number]

// Each language is named in its own language, whatever the page's, so the names are not translations.
export const localeNames: Record<SupportedLocale, string> = {
  fr: 'Français',
  en: 'English',
}

const defaultLocale: SupportedLocale = 'en'

// Only main.ts applies the browser's language, so the tests do not depend on jsdom's.
export const i18n = createI18n({
  legacy: false,
  locale: defaultLocale,
  fallbackLocale: defaultLocale,
  messages: { fr, en },
})

export function pickLocale(languages: readonly string[]): SupportedLocale {
  for (const language of languages) {
    const base = language.split('-')[0]?.toLowerCase()
    const locale = supportedLocales.find((supported) => supported === base)
    if (locale) {
      return locale
    }
  }

  return defaultLocale
}

export function applyLocale(languages: readonly string[]): SupportedLocale {
  const locale = pickLocale(languages)
  i18n.global.locale.value = locale
  // Screen readers read the page in the language of its lang attribute.
  document.documentElement.lang = locale

  return locale
}

export const localeStorageKey = 'menuchef.locale'

// Storage access throws when the browser blocks it, as in strict private browsing.
export function readStoredLocale(): SupportedLocale | undefined {
  try {
    const stored = localStorage.getItem(localeStorageKey)

    return supportedLocales.find((supported) => supported === stored)
  } catch {
    return undefined
  }
}

export function startLocale(languages: readonly string[]): SupportedLocale {
  const stored = readStoredLocale()

  return applyLocale(stored ? [stored, ...languages] : languages)
}

export function chooseLocale(locale: SupportedLocale): void {
  applyLocale([locale])
  try {
    localStorage.setItem(localeStorageKey, locale)
  } catch {
    // Without storage, the choice lasts for this visit only.
  }
}
