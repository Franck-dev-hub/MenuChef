<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import LocaleSwitcher from '@/components/LocaleSwitcher.vue'

const { t } = useI18n()
</script>

<template>
  <header class="site-header">
    <span class="site-header__name">{{ t('common.app_name') }}</span>
    <LocaleSwitcher />
  </header>
  <RouterView />
</template>
