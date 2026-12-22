<template>
  <q-page class="page-layout">
    <div v-if="canImport" class="today-page__actions">
      <q-btn
        unelevated
        color="primary"
        icon="sym_r_upload_file"
        :label="t('booking.import_statement')"
        to="/money/import"
      />
    </div>
    <ScreenState
      :loading="isLoading"
      :offline="isOffline"
      :error="!isOffline && isError"
      :empty="!isLoading && !isError && !isOffline"
      @retry="
        () => {
          void refetch()
        }
      "
    />
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useVilla } from '@/composables/useVilla'
import { useIdentityStore } from '@/domains/identity/store'
import ScreenState from '@/components/ScreenState.vue'

const { t } = useI18n()
const { villa, isLoading, isError, refetch } = useVilla()
const identityStore = useIdentityStore()

const canImport = computed(
  () => villa.value?.access === 'manage' || identityStore.user?.role === 'superuser',
)

const isOnline = ref(navigator.onLine)

function onOnline() {
  isOnline.value = true
}
function onOffline() {
  isOnline.value = false
}

onMounted(() => {
  window.addEventListener('online', onOnline)
  window.addEventListener('offline', onOffline)
})
onUnmounted(() => {
  window.removeEventListener('online', onOnline)
  window.removeEventListener('offline', onOffline)
})

const isOffline = computed(() => !isOnline.value && isError.value)
</script>

<style lang="scss" scoped>
.page-layout {
  padding: $spacing-lg;
  max-width: $shell-max-w;
  margin: 0 auto;
}

.today-page__actions {
  margin-bottom: $spacing-xl;
}
</style>
