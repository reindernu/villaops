<template>
  <!-- Drawer variant: full user row button with popover -->
  <button
    v-if="drawer"
    type="button"
    class="vo-drawer__user-trigger"
    :aria-label="t('nav.account_menu')"
  >
    <span class="vo-drawer__avatar">{{ initials }}</span>
    <div class="vo-drawer__user-info">
      <span class="vo-drawer__user-name">{{ user.name }}</span>
      <span class="vo-drawer__user-role">{{ t('nav.role.' + user.role) }}</span>
    </div>
    <q-menu anchor="top left" self="bottom left">
      <q-list dense>
        <template v-for="item in menuItems" :key="item.key">
          <q-item
            v-close-popup
            clickable
            :disable="item.disabled"
            :to="item.to"
            @click="item.action?.()"
          >
            <q-item-section avatar>
              <q-icon :name="item.icon" />
            </q-item-section>
            <q-item-section>{{ t(item.labelKey) }}</q-item-section>
          </q-item>
        </template>
      </q-list>
    </q-menu>
  </button>

  <!-- Header variant (default): round avatar button -->
  <q-btn v-else flat round class="vo-header__avatar-btn" :aria-label="t('nav.account_menu')">
    <span class="vo-header__avatar">{{ initials }}</span>
    <q-menu anchor="bottom right" self="top right">
      <q-list dense>
        <template v-for="item in menuItems" :key="item.key">
          <q-item
            v-close-popup
            clickable
            :disable="item.disabled"
            :to="item.to"
            @click="item.action?.()"
          >
            <q-item-section avatar>
              <q-icon :name="item.icon" />
            </q-item-section>
            <q-item-section>{{ t(item.labelKey) }}</q-item-section>
          </q-item>
        </template>
      </q-list>
    </q-menu>
  </q-btn>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { userInitials } from '@/domains/shared/initials'
import type { User } from '@/domains/identity/types/user'

const props = defineProps<{
  user: User
  canImport?: boolean
  drawer?: boolean
}>()

const emit = defineEmits<{ logout: [] }>()

const { t } = useI18n()

const initials = computed(() => userInitials(props.user.name))

type MenuItem = {
  key: string
  labelKey: string
  icon: string
  disabled: boolean
  to?: string
  action?: () => void
}

const menuItems = computed((): MenuItem[] => {
  const role = props.user.role
  const logout: MenuItem = {
    key: 'logout',
    labelKey: 'nav.logout',
    icon: 'sym_r_logout',
    disabled: false,
    action: () => emit('logout'),
  }

  const importItem: MenuItem | null = props.canImport
    ? {
        key: 'import',
        labelKey: 'booking.import_statement',
        icon: 'sym_r_upload_file',
        disabled: false,
        to: '/finances/import',
      }
    : null

  if (role === 'manager' || role === 'superuser') {
    return [
      ...(importItem ? [importItem] : []),
      { key: 'villas', labelKey: 'menu.villas', icon: 'sym_r_villa', disabled: true },
      { key: 'staff', labelKey: 'menu.staff', icon: 'sym_r_group', disabled: true },
      { key: 'profile', labelKey: 'menu.profile', icon: 'sym_r_person', disabled: true },
      { key: 'language', labelKey: 'menu.language', icon: 'sym_r_language', disabled: true },
      { key: 'dark_mode', labelKey: 'menu.dark_mode', icon: 'sym_r_dark_mode', disabled: true },
      logout,
    ]
  }

  if (role === 'staff') {
    return [
      { key: 'profile', labelKey: 'menu.profile', icon: 'sym_r_person', disabled: true },
      { key: 'language', labelKey: 'menu.language', icon: 'sym_r_language', disabled: true },
      { key: 'dark_mode', labelKey: 'menu.dark_mode', icon: 'sym_r_dark_mode', disabled: true },
      {
        key: 'notifications',
        labelKey: 'menu.notifications',
        icon: 'sym_r_notifications',
        disabled: true,
      },
      {
        key: 'contact_manager',
        labelKey: 'menu.contact_manager',
        icon: 'sym_r_support_agent',
        disabled: true,
      },
      logout,
    ]
  }

  // owner
  return [
    { key: 'profile', labelKey: 'menu.profile', icon: 'sym_r_person', disabled: true },
    { key: 'language', labelKey: 'menu.language', icon: 'sym_r_language', disabled: true },
    { key: 'dark_mode', labelKey: 'menu.dark_mode', icon: 'sym_r_dark_mode', disabled: true },
    {
      key: 'contact_manager',
      labelKey: 'menu.contact_manager',
      icon: 'sym_r_support_agent',
      disabled: true,
    },
    logout,
  ]
})
</script>
