<template>
  <!-- Mobile header: manager / superuser — hidden on desktop -->
  <q-toolbar v-if="isManager" class="vo-header__toolbar vo-header__toolbar--mobile">
    <VillaSwitcher
      flat
      class="vo-header__villa-btn"
      name-class="vo-header__villa-name"
      icon-class="vo-header__icon-sm"
    />
    <q-space />
    <span class="vo-header__date">{{ formattedDate }}</span>
    <q-btn
      flat
      round
      disable
      icon="sym_r_notifications"
      :aria-label="t('nav.notifications')"
      class="vo-header__icon-btn"
    />
    <AppUserMenu :user="user" :can-import="canSeeImport" @logout="$emit('logout')" />
  </q-toolbar>

  <!-- Header: staff — shown on mobile and desktop (no desktop mockup; mobile content used in both) -->
  <q-toolbar v-else-if="user.role === 'staff'" class="vo-header__toolbar">
    <div class="vo-header__title-group">
      <div class="vo-header__title">{{ t('page.today') }} · {{ firstName }}</div>
      <div class="vo-header__subtitle">{{ formattedDate }}</div>
    </div>
    <q-space />
    <span class="vo-header__role-pill">{{ t('nav.role.' + user.role) }}</span>
    <AppUserMenu :user="user" @logout="$emit('logout')" />
  </q-toolbar>

  <!-- Header: owner — shown on mobile and desktop (no desktop mockup; mobile content used in both) -->
  <q-toolbar v-else class="vo-header__toolbar">
    <div class="vo-header__title-group">
      <div class="vo-header__title">{{ t('nav.portfolio') }}</div>
      <div class="vo-header__subtitle">{{ formattedMonth }}</div>
    </div>
    <q-space />
    <VillaSwitcher
      v-if="properties && properties.length > 1"
      flat
      class="vo-header__villa-btn"
      name-class="vo-header__villa-name"
      icon-class="vo-header__icon-sm"
    />
    <q-btn flat no-caps disable class="vo-header__month-btn" :aria-label="t('nav.select_month')">
      <span>{{ formattedMonthShort }}</span>
      <q-icon name="sym_r_expand_more" aria-hidden="true" class="vo-header__icon-xs" />
    </q-btn>
    <AppUserMenu :user="user" @logout="$emit('logout')" />
  </q-toolbar>

  <!-- Desktop top bar: manager/superuser only; other roles use their toolbar above on desktop -->
  <q-toolbar v-if="isManager" class="vo-header__toolbar vo-header__toolbar--desktop">
    <div class="vo-header__desktop-left">
      <span class="vo-header__page-title">{{ pageTitle }}</span>
      <VillaSwitcher flat class="vo-header__villa-chip" icon-class="vo-header__icon-xs" />
    </div>
    <q-space />
    <div class="vo-header__desktop-actions">
      <q-btn
        flat
        no-caps
        disable
        icon="sym_r_photo_camera"
        :label="t('nav.add_expense')"
        class="vo-header__action-btn--outlined"
      />
      <q-btn
        unelevated
        no-caps
        disable
        color="primary"
        icon="sym_r_add"
        :label="t('nav.new_booking')"
      />
    </div>
  </q-toolbar>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useVilla } from '@/composables/useVilla'
import type { User } from '@/domains/identity/types/user'
import type { NavItem } from '@/config/nav'
import VillaSwitcher from '@/domains/property/components/VillaSwitcher.vue'
import AppUserMenu from '@/components/AppUserMenu.vue'

const props = defineProps<{
  user: User
  navItems: NavItem[]
}>()

defineEmits<{ logout: [] }>()

const { t } = useI18n()
const route = useRoute()
const { properties } = useVilla()

const isManager = computed(() => props.user.role === 'manager' || props.user.role === 'superuser')

const canSeeImport = computed(
  () => isManager.value && (properties.value?.some((p) => p.access === 'manage') ?? false),
)

const firstName = computed(() => props.user.name.split(' ')[0] ?? props.user.name)

const formattedDate = computed(() =>
  new Intl.DateTimeFormat('en-GB', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
  }).format(new Date()),
)

const formattedMonth = computed(() =>
  new Intl.DateTimeFormat('en-GB', { month: 'long', year: 'numeric' }).format(new Date()),
)

const formattedMonthShort = computed(() =>
  new Intl.DateTimeFormat('en-GB', { month: 'short', year: 'numeric' }).format(new Date()),
)

const pageTitle = computed(() => {
  const activeItem = props.navItems.find((item) => item.routeName === route.name)
  return activeItem ? t(activeItem.labelKey) : ''
})
</script>
