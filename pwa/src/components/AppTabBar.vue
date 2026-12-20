<template>
  <q-footer class="vo-tab-bar">
    <nav :aria-label="t('nav.navigation_label')" class="vo-tab-bar__nav">
      <template v-for="item in items" :key="item.routeName">
        <RouterLink
          v-if="!item.disabled"
          :to="{ name: item.routeName }"
          :class="[
            'vo-tab-bar__item',
            { 'vo-tab-bar__item--active': route.name === item.routeName },
          ]"
          :aria-current="route.name === item.routeName ? 'page' : undefined"
        >
          <q-icon :name="item.icon" aria-hidden="true" class="vo-tab-bar__icon" />
          <span class="vo-tab-bar__label">{{ t(item.labelKey) }}</span>
        </RouterLink>
        <button v-else type="button" disabled class="vo-tab-bar__item vo-tab-bar__item--disabled">
          <q-icon :name="item.icon" aria-hidden="true" class="vo-tab-bar__icon" />
          <span class="vo-tab-bar__label">{{ t(item.labelKey) }}</span>
        </button>
      </template>
    </nav>
  </q-footer>
</template>

<script setup lang="ts">
import { RouterLink, useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import type { NavItem } from '@/config/nav'

defineProps<{ items: NavItem[] }>()

const route = useRoute()
const { t } = useI18n()
</script>
