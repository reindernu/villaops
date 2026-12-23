<template>
  <ErrorPage
    :title="t('error.not_found.code')"
    :message="t('error.not_found.message')"
    :button="{ label: t('error.not_found.go_home'), target: '/' }"
  />
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import ErrorPage from '@/components/ErrorPage.vue'

const { t } = useI18n()
</script>
