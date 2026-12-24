<template>
  <q-page class="page-layout">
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
import { useVilla } from '@/composables/useVilla'
import ScreenState from '@/components/ScreenState.vue'

const { isLoading, isError, refetch } = useVilla()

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
</style>
