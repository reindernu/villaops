<template>
  <!-- Mobile header: manager / superuser — hidden on desktop -->
  <q-toolbar v-if="isManager" class="vo-header__toolbar vo-header__toolbar--mobile">
    <q-btn flat no-caps disable class="vo-header__villa-btn" :aria-label="t('nav.all_villas')">
      <span class="vo-header__villa-name">{{ t('nav.all_villas') }}</span>
      <q-icon name="sym_r_expand_more" aria-hidden="true" class="vo-header__icon-sm" />
    </q-btn>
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
    <q-btn flat round class="vo-header__avatar-btn" :aria-label="t('nav.account_menu')">
      <span class="vo-header__avatar">{{ initials }}</span>
      <q-menu anchor="bottom right" self="top right">
        <q-list dense>
          <q-item v-close-popup clickable @click="$emit('logout')">
            <q-item-section avatar>
              <q-icon name="sym_r_logout" />
            </q-item-section>
            <q-item-section>{{ t('nav.logout') }}</q-item-section>
          </q-item>
        </q-list>
      </q-menu>
    </q-btn>
  </q-toolbar>

  <!-- Header: staff — shown on mobile and desktop (no desktop mockup; mobile content used in both) -->
  <q-toolbar v-else-if="user.role === 'staff'" class="vo-header__toolbar">
    <div class="vo-header__title-group">
      <div class="vo-header__title">{{ t('page.today') }} · {{ firstName }}</div>
      <div class="vo-header__subtitle">{{ formattedDate }}</div>
    </div>
    <q-space />
    <span class="vo-header__role-pill">{{ t('nav.role.' + user.role) }}</span>
    <q-btn flat round class="vo-header__avatar-btn" :aria-label="t('nav.account_menu')">
      <span class="vo-header__avatar">{{ initials }}</span>
      <q-menu anchor="bottom right" self="top right">
        <q-list dense>
          <q-item v-close-popup clickable @click="$emit('logout')">
            <q-item-section avatar>
              <q-icon name="sym_r_logout" />
            </q-item-section>
            <q-item-section>{{ t('nav.logout') }}</q-item-section>
          </q-item>
        </q-list>
      </q-menu>
    </q-btn>
  </q-toolbar>

  <!-- Header: owner — shown on mobile and desktop (no desktop mockup; mobile content used in both) -->
  <q-toolbar v-else class="vo-header__toolbar">
    <div class="vo-header__title-group">
      <div class="vo-header__title">{{ t('nav.portfolio') }}</div>
      <div class="vo-header__subtitle">{{ formattedMonth }}</div>
    </div>
    <q-space />
    <q-btn flat no-caps disable class="vo-header__month-btn" :aria-label="t('nav.select_month')">
      <span>{{ formattedMonthShort }}</span>
      <q-icon name="sym_r_expand_more" aria-hidden="true" class="vo-header__icon-xs" />
    </q-btn>
    <q-btn flat round class="vo-header__avatar-btn" :aria-label="t('nav.account_menu')">
      <span class="vo-header__avatar">{{ initials }}</span>
      <q-menu anchor="bottom right" self="top right">
        <q-list dense>
          <q-item v-close-popup clickable @click="$emit('logout')">
            <q-item-section avatar>
              <q-icon name="sym_r_logout" />
            </q-item-section>
            <q-item-section>{{ t('nav.logout') }}</q-item-section>
          </q-item>
        </q-list>
      </q-menu>
    </q-btn>
  </q-toolbar>

  <!-- Desktop top bar: manager/superuser only; other roles use their toolbar above on desktop -->
  <q-toolbar v-if="isManager" class="vo-header__toolbar vo-header__toolbar--desktop">
    <div class="vo-header__desktop-left">
      <span class="vo-header__page-title">{{ pageTitle }}</span>
      <q-btn flat no-caps disable class="vo-header__villa-chip" :aria-label="t('nav.all_villas')">
        <span>{{ t('nav.all_villas') }}</span>
        <q-icon name="sym_r_expand_more" aria-hidden="true" class="vo-header__icon-xs" />
      </q-btn>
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
import type { User } from '@/domains/identity/types/user'
import type { NavItem } from '@/config/nav'

const props = defineProps<{
  user: User
  navItems: NavItem[]
}>()

defineEmits<{ logout: [] }>()

const { t } = useI18n()
const route = useRoute()

const isManager = computed(() => props.user.role === 'manager' || props.user.role === 'superuser')

const initials = computed(() =>
  props.user.name
    .split(' ')
    .filter((w) => w.length > 0)
    .map((w) => w[0]!.toUpperCase())
    .slice(0, 2)
    .join(''),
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
