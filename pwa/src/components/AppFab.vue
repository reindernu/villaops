<template>
  <q-fab
    v-if="actions.length > 0"
    color="primary"
    text-color="on-primary"
    icon="sym_r_add"
    active-icon="sym_r_close"
    direction="up"
    vertical-actions-align="right"
    padding="sm"
    class="vo-fab"
  >
    <q-fab-action
      v-for="action in actions"
      :key="action.key"
      :label="t(action.labelKey)"
      :icon="action.icon"
      color="primary"
      text-color="on-primary"
      disable
    />
  </q-fab>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { Role } from '@/domains/identity/types/user'

const props = defineProps<{
  role: Role
}>()

const { t } = useI18n()

type FabAction = { key: string; labelKey: string; icon: string }

const managerActions: FabAction[] = [
  { key: 'snap', labelKey: 'fab.snap_receipt', icon: 'sym_r_photo_camera' },
  { key: 'cost', labelKey: 'fab.add_cost', icon: 'sym_r_receipt_long' },
  { key: 'booking', labelKey: 'fab.add_direct_booking', icon: 'sym_r_calendar_add_on' },
  { key: 'block', labelKey: 'fab.block_dates', icon: 'sym_r_event_busy' },
]

const staffActions: FabAction[] = [
  { key: 'snap', labelKey: 'fab.snap_receipt', icon: 'sym_r_photo_camera' },
  { key: 'cost', labelKey: 'fab.add_cost', icon: 'sym_r_receipt_long' },
]

const actions = computed((): FabAction[] => {
  if (props.role === 'manager' || props.role === 'superuser') return managerActions
  if (props.role === 'staff') return staffActions
  return []
})
</script>
