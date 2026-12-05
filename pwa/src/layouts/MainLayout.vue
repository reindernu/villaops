<template>
  <q-layout view="hHh lpR fFf">
    <q-header class="app-header">
      <q-toolbar class="app-toolbar">
        <q-toolbar-title class="app-toolbar__title">
          {{ villa?.name ?? t('app.name') }}
        </q-toolbar-title>
        <q-btn
          flat
          icon="sym_r_logout"
          :aria-label="t('nav.logout')"
          class="app-toolbar__logout"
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

<style lang="scss" scoped>
.app-header {
  background: var(--color-surface);
  box-shadow: none;
  border-bottom: 1px solid var(--color-outline-variant);
}

.app-toolbar {
  padding: 0 $spacing-lg;
  min-height: $spacing-tap-min;
}

.app-toolbar__title {
  font-size: 18px;
  font-weight: 700;
  color: var(--color-on-surface);
}

.app-toolbar__logout {
  color: var(--color-on-surface-variant);
}

// Desktop: centred surface box, sticky header inside it.
// Quasar always renders q-header as position:fixed, so we override to sticky
// and cancel the resulting padding-top that QPageContainer injects via inline style.
@media (width >= 1024px) {
  .q-layout {
    max-width: 1024px;
    margin: 0 auto;
    min-height: 100vh;
    background: var(--color-surface);
    box-shadow: 0 0 48px rgb(0 0 0 / 16%);
  }

  .app-header {
    position: sticky !important;
    top: 0;
    background: var(--color-surface-container-lowest);
  }

  :deep(.q-page-container) {
    padding-top: 0 !important;
  }
}
</style>
