<template>
  <div class="error-page fullscreen flex flex-center">
    <div class="error-page__content text-center">
      <img :src="logoVert" :alt="t('app.name')" class="error-page__logo" aria-hidden="true" />
      <div class="error-page__code">{{ title }}</div>
      <p class="text-h6">{{ message }}</p>
      <q-btn unelevated :to="button.target" :label="button.label" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import logoVert from '@/assets/logos/logo-vert.png'

defineProps<{
  title: string
  message: string
  button: { label: string; target: string }
}>()

const { t } = useI18n()
</script>

<style lang="scss" scoped>
.error-page {
  background: var(--color-surface);
  color: var(--color-on-surface);
}

.error-page__content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: $spacing-2xl;
  padding: $spacing-2xl $spacing-lg;
}

.error-page__logo {
  width: $error-logo-w;
  height: auto;
  display: block;
  align-self: center;
}

.error-page__code {
  font-size: 20vw;
  font-weight: 700;
  color: var(--color-outline-variant);
  line-height: 1;
}
</style>
