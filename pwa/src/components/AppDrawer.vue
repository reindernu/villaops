<template>
  <q-drawer v-model="drawerOpen" side="left" :width="256" show-if-above class="vo-drawer">
    <div class="vo-drawer__content">
      <div class="vo-drawer__top">
        <div class="vo-drawer__brand">
          <img :src="logoHor" :alt="t('app.name')" class="vo-drawer__logo" />
          <span class="vo-drawer__role-label">{{ t('nav.role.' + user.role) }}</span>
        </div>
        <nav :aria-label="t('nav.navigation_label')" class="vo-drawer__nav">
          <template v-for="item in items" :key="item.routeName">
            <RouterLink
              v-if="!item.disabled"
              :to="{ name: item.routeName }"
              :class="[
                'vo-drawer__item',
                { 'vo-drawer__item--active': route.name === item.routeName },
              ]"
              :aria-current="route.name === item.routeName ? 'page' : undefined"
            >
              <q-icon :name="item.icon" aria-hidden="true" class="vo-drawer__icon" />
              <span class="vo-drawer__label">{{ t(item.labelKey) }}</span>
            </RouterLink>
            <button v-else type="button" disabled class="vo-drawer__item vo-drawer__item--disabled">
              <q-icon :name="item.icon" aria-hidden="true" class="vo-drawer__icon" />
              <span class="vo-drawer__label">{{ t(item.labelKey) }}</span>
            </button>
          </template>
        </nav>
      </div>
      <div class="vo-drawer__bottom">
        <AppUserMenu :user="user" drawer @logout="$emit('logout')" />
        <q-btn
          flat
          round
          icon="sym_r_logout"
          :aria-label="t('nav.logout')"
          class="vo-drawer__logout-btn"
          @click="$emit('logout')"
        />
      </div>
    </div>
  </q-drawer>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import type { NavItem } from '@/config/nav'
import type { User } from '@/domains/identity/types/user'
import logoHor from '@/assets/logos/logo-hor.png'
import AppUserMenu from '@/components/AppUserMenu.vue'

defineProps<{
  items: NavItem[]
  user: User
}>()

defineEmits<{ logout: [] }>()

const route = useRoute()
const { t } = useI18n()
const drawerOpen = ref(false)
</script>
