<template>
  <q-layout view="hHh lpR fFf" class="vo-shell">
    <q-header class="vo-shell__header">
      <q-toolbar class="vo-shell__toolbar">
        <q-toolbar-title class="vo-shell__title">
          {{ villa?.name ?? t('app.name') }}
        </q-toolbar-title>
        <q-btn
          flat
          icon="sym_r_logout"
          :aria-label="t('nav.logout')"
          class="vo-shell__logout"
          @click="openLogoutDialog"
        />
      </q-toolbar>
    </q-header>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts">
import { watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuasar } from 'quasar'
import { useIdentityStore } from '@/domains/identity/store'
import { useMe } from '@/domains/identity/queries'
import { logout as logoutApi } from '@/domains/identity/api'
import { queryClient } from '@/boot/api'
import { useVilla, clearStoredVilla } from '@/composables/useVilla'
import { homeForRole } from '@/router/guards'
import ConfirmDialog from '@/components/ConfirmDialog.vue'

const { t } = useI18n()
const $q = useQuasar()
const router = useRouter()
const route = useRoute()
const identityStore = useIdentityStore()
const { villa } = useVilla()

const { data: freshUser } = useMe()

watch(freshUser, (newUser) => {
  if (!newUser) return
  identityStore.updateUser(newUser)
  const correctHome = homeForRole(newUser.role)
  if (route.path !== correctHome && (route.path === '/today' || route.path === '/overview')) {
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
