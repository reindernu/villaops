import { ref, computed, watch } from 'vue'
import type { Property } from '@/domains/property/types/property'
import { setVilla, clearVilla } from '@/platform/storage'
import { usePropertiesQuery } from '@/domains/property/queries'

const _chosenVilla = ref<Property | null>(null)
const _locked = ref(false)

export function initStoredVilla(villa: Property | null): void {
  _chosenVilla.value = villa
}

export function clearStoredVilla(): void {
  _chosenVilla.value = null
}

export function useVilla() {
  const propertiesQuery = usePropertiesQuery()

  watch(
    () => propertiesQuery.data.value,
    (props) => {
      if (!props || _chosenVilla.value === null) return
      const stillAccessible = props.some((p) => p.id === _chosenVilla.value!.id)
      if (!stillAccessible) {
        _chosenVilla.value = null
        void clearVilla()
      }
    },
  )

  const villa = computed<Property | null>(() => _chosenVilla.value)

  const isLoading = computed(() => propertiesQuery.isLoading.value && _chosenVilla.value === null)

  const locked = computed(() => _locked.value)

  function chooseVilla(v: Property | null): void {
    if (_locked.value) return
    _chosenVilla.value = v
    if (v !== null) {
      void setVilla(v)
    } else {
      void clearVilla()
    }
  }

  function lockVilla(): void {
    _locked.value = true
  }

  function unlockVilla(): void {
    _locked.value = false
  }

  return {
    villa,
    properties: propertiesQuery.data,
    isLoading,
    isError: propertiesQuery.isError,
    refetch: propertiesQuery.refetch,
    chooseVilla,
    locked,
    lockVilla,
    unlockVilla,
  }
}
