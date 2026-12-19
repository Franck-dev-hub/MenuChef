<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import { chooseLocale, localeNames, supportedLocales, type SupportedLocale } from '@/i18n'

const { t, locale } = useI18n()

function onChange(event: Event): void {
  chooseLocale((event.target as HTMLSelectElement).value as SupportedLocale)
}
</script>

<template>
  <div class="locale-switcher">
    <label class="locale-switcher__label" for="locale-switcher">
      {{ t('common.language.label') }}
    </label>
    <select id="locale-switcher" class="locale-switcher__select" :value="locale" @change="onChange">
      <option v-for="code in supportedLocales" :key="code" :value="code" :lang="code">
        {{ localeNames[code] }}
      </option>
    </select>
  </div>
</template>
