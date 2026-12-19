import { globalIgnores } from 'eslint/config'
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript'
import pluginVue from 'eslint-plugin-vue'
import pluginVitest from '@vitest/eslint-plugin'
import skipFormatting from 'eslint-config-prettier/flat'
import pluginVueI18n from '@intlify/eslint-plugin-vue-i18n'
import vueParser from 'vue-eslint-parser'
import * as jsoncParser from 'jsonc-eslint-parser'

export default defineConfigWithVueTs(
  {
    name: 'app/files-to-lint',
    files: ['**/*.{vue,ts,mts,tsx}'],
  },

  globalIgnores(['**/dist/**', '**/dist-ssr/**', '**/coverage/**']),

  ...pluginVue.configs['flat/recommended'],
  vueTsConfigs.recommended,

  // Rule by rule: the recommended preset would lint every JSON file, package-lock.json included.
  {
    name: 'app/vue-i18n',
    plugins: { '@intlify/vue-i18n': pluginVueI18n },
    settings: {
      'vue-i18n': {
        localeDir: './src/locales/*.json',
        messageSyntaxVersion: '^11.0.0',
      },
    },
  },
  {
    name: 'app/vue-i18n/components',
    files: ['src/**/*.vue'],
    rules: {
      '@intlify/vue-i18n/no-raw-text': [
        'error',
        {
          attributes: { '/.+/': ['placeholder', 'alt', 'title', 'aria-label'] },
          // Punctuation and symbols alone need no translation.
          ignorePattern: '^[\\p{P}\\p{S}\\s]*$',
        },
      ],
    },
  },
  {
    name: 'app/vue-i18n/code',
    files: ['src/**/*.{vue,ts}'],
    rules: {
      '@intlify/vue-i18n/no-missing-keys': 'error',
      '@intlify/vue-i18n/no-v-html': 'error',
    },
  },
  {
    name: 'app/vue-i18n/locales',
    files: ['src/locales/*.json'],
    languageOptions: {
      parser: vueParser,
      parserOptions: { parser: jsoncParser },
    },
    rules: {
      '@intlify/vue-i18n/valid-message-syntax': 'error',
      '@intlify/vue-i18n/no-html-messages': 'error',
    },
  },

  {
    ...pluginVitest.configs.recommended,
    files: ['src/**/__tests__/*'],
  },

  // Last, so formatting stays with Prettier alone.
  skipFormatting,
)
