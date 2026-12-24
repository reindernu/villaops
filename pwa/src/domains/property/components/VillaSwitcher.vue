<template>
  <q-btn no-caps :disable="locked || props.disable" v-bind="$attrs">
    <span :class="nameClass">{{ label }}</span>
    <q-icon name="sym_r_expand_more" aria-hidden="true" :class="iconClass" />
    <q-menu auto-close anchor="bottom left" self="top left">
      <q-list dense>
        <q-item v-if="!manageableOnly" clickable @click="chooseVilla(null)">
          <q-item-section>{{ t('nav.all_villas') }}</q-item-section>
          <q-item-section v-if="villa === null" side>
            <q-icon name="sym_r_check" color="primary" />
          </q-item-section>
        </q-item>
        <q-item v-for="p in displayedProperties" :key="p.id" clickable @click="chooseVilla(p)">
          <q-item-section>{{ p.name }}</q-item-section>
          <q-item-section v-if="villa?.id === p.id" side>
            <q-icon name="sym_r_check" color="primary" />
          </q-item-section>
        </q-item>
      </q-list>
    </q-menu>
  </q-btn>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useVilla } from '@/composables/useVilla'
import type { Property } from '../types/property'

defineOptions({ inheritAttrs: false })

const props = defineProps<{
  manageableOnly?: boolean
  iconClass?: string
  nameClass?: string
  disable?: boolean
}>()

const { t } = useI18n()
const { villa, properties, chooseVilla, locked } = useVilla()

const displayedProperties = computed<Property[]>(() => {
  if (!properties.value) return []
  return props.manageableOnly
    ? properties.value.filter((p) => p.access === 'manage')
    : properties.value
})

const label = computed<string>(() => {
  if (villa.value !== null) return villa.value.name
  return props.manageableOnly ? t('nav.choose_villa') : t('nav.all_villas')
})
</script>
