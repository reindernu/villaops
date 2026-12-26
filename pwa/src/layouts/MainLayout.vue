<template>
  <q-layout view="lHh lpR fFf" class="vo-shell">
    <q-header class="vo-header">
      <AppHeader
        v-if="currentUser"
        :user="currentUser"
        :nav-items="navItems"
        @logout="openLogoutDialog"
      />
    </q-header>

    <AppDrawer
      v-if="currentUser && navItems.length >= 2"
      :items="navItems"
      :user="currentUser"
      @logout="openLogoutDialog"
    />

    <q-page-container>
      <router-view />
    </q-page-container>

    <AppTabBar v-if="navItems.length >= 2" :items="navItems" />

    <q-page-sticky
      v-if="currentUser && hasFab"
      position="bottom-right"
      :offset="[16, 16]"
      class="lt-md"
    >
      <AppFab :role="currentUser.role" />
    </q-page-sticky>
  </q-layout>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuasar } from 'quasar'
import { useIdentityStore } from '@/domains/identity/store'
import { useMe } from '@/domains/identity/queries'
import { logout as logoutApi } from '@/domains/identity/api'
import { queryClient } from '@/boot/api'
import { clearStoredVilla } from '@/composables/useVilla'
import { homeForRole } from '@/router/guards'
import { navItemsForRole } from '@/config/nav'
import type { User } from '@/domains/identity/types/user'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import AppHeader from '@/components/AppHeader.vue'
import AppTabBar from '@/components/AppTabBar.vue'
import AppDrawer from '@/components/AppDrawer.vue'
import AppFab from '@/components/AppFab.vue'

const { t } = useI18n()
const $q = useQuasar()
const router = useRouter()
const route = useRoute()
const identityStore = useIdentityStore()

const { data: freshUser } = useMe()

const currentUser = computed((): User | null => freshUser.value ?? identityStore.user)

const navItems = computed(() => {
  const user = currentUser.value
  if (!user) return []
  return navItemsForRole(user.role, router)
})

const hasFab = computed(() => {
  const role = currentUser.value?.role
  return role === 'manager' || role === 'superuser' || role === 'staff'
})

watch(freshUser, (newUser) => {
  if (!newUser) return
  identityStore.updateUser(newUser)
  const correctHome = homeForRole(newUser.role)
  if (route.path !== correctHome && (route.path === '/today' || route.path === '/home')) {
    void router.push(correctHome)
  }
})

function openLogoutDialog(): void {
  $q.dialog({
    component: ConfirmDialog,
    componentProps: {
      title: t('nav.logout_title'),
      message: t('nav.logout_message'),
      actionLabel: t('nav.logout'),
      destructive: true,
    },
  }).onOk(() => {
    void doLogout()
  })
}

async function doLogout(): Promise<void> {
  try {
    await logoutApi()
  } catch {
    // clear locally even when offline, timeout, or server error
  }
  await identityStore.clearSession()
  clearStoredVilla()
  queryClient.clear()
  void router.push('/login')
}
</script>
