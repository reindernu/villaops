import { ref, computed } from 'vue'
import type { Property } from '@/domains/property/types/property'
import { setVilla } from '@/platform/storage'
import { usePropertiesQuery } from '@/domains/property/queries'

const _storedVilla = ref<Property | null>(null)

export function initStoredVilla(villa: Property | null): void {
  _storedVilla.value = villa
}

export function clearStoredVilla(): void {
  _storedVilla.value = null
}

export function useVilla() {
  const propertiesQuery = usePropertiesQuery()

  const villa = computed<Property | null>(() => {
    const first = propertiesQuery.data.value?.at(0) ?? null
    if (first) {
      _storedVilla.value = first
      void setVilla(first)
    }
    return first ?? _storedVilla.value
  })

  const isLoading = computed(() => propertiesQuery.isLoading.value && _storedVilla.value === null)

  return {
    villa,
    isLoading,
    isError: propertiesQuery.isError,
    refetch: propertiesQuery.refetch,
  }
}
