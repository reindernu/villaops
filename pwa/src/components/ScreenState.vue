<template>
  <div>
    <div v-if="loading" class="screen-state__skeletons" aria-busy="true">
      <q-skeleton v-for="i in 5" :key="i" type="rect" height="52px" class="q-mb-sm" />
    </div>
    <q-banner v-else-if="offline" class="screen-state__offline q-mb-lg">
      <template #avatar>
        <q-icon name="sym_r_cloud_off" color="warning" />
      </template>
      {{ t('state.offline') }}
      <template #action>
        <q-btn flat :label="t('state.retry')" @click="$emit('retry')" />
      </template>
    </q-banner>
    <div v-else-if="error" class="screen-state__error q-mb-lg">
      <q-banner class="bg-negative-bg text-negative q-mb-sm">
        <template #avatar>
          <q-icon name="sym_r_error_outline" color="negative" />
        </template>
        {{ t('state.error') }}
      </q-banner>
      <q-btn unelevated class="full-width" :label="t('state.retry')" @click="$emit('retry')" />
    </div>
    <div v-else-if="empty" class="screen-state__empty text-center q-pa-2xl">
      <p class="vo-text-muted">{{ t('state.empty') }}</p>
    </div>
    <slot v-else />
  </div>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'

defineProps<{
  loading?: boolean
  offline?: boolean
  error?: boolean
  empty?: boolean
}>()

defineEmits<{
  retry: []
}>()

const { t } = useI18n()
</script>

<style lang="scss" scoped>
.screen-state__offline {
  background: var(--color-status-requested-bg);
  color: var(--color-status-requested-text);
  border-radius: $rounded-md;
}

.screen-state__empty {
  color: var(--color-on-surface-variant);

  p {
    margin-bottom: $spacing-lg;
  }
}
</style>
