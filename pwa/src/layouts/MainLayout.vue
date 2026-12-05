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
          @click="showLogoutDialog = true"
        />
      </q-toolbar>
    </q-header>

    <q-page-container>
      <router-view />
    </q-page-container>

    <q-dialog v-model="showLogoutDialog">
      <q-card class="logout-dialog">
        <q-card-section>
          <p class="text-body-lg">{{ t('nav.logout_confirm') }}</p>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat :label="t('nav.logout_cancel')" @click="showLogoutDialog = false" />
          <q-btn
            unelevated
            color="negative"
            :label="t('nav.logout_confirm_btn')"
            :loading="loggingOut"
            @click="
              () => {
                void doLogout()
              }
            "
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-layout>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useIdentityStore } from '@/domains/identity/store'
import { useMe } from '@/domains/identity/queries'
import { logout as logoutApi } from '@/domains/identity/api'
import { queryClient } from '@/boot/api'
import { useVilla, clearStoredVilla } from '@/composables/useVilla'
import { homeForRole } from '@/router/guards'

const { t } = useI18n()
const router = useRouter()
const route = useRoute()
const identityStore = useIdentityStore()
const { villa } = useVilla()

const showLogoutDialog = ref(false)
const loggingOut = ref(false)

const { data: freshUser } = useMe()

watch(freshUser, (newUser) => {
  if (!newUser) return
  identityStore.updateUser(newUser)
  const correctHome = homeForRole(newUser.role)
  if (route.path !== correctHome && (route.path === '/today' || route.path === '/overview')) {
    void router.push(correctHome)
  }
})

async function doLogout(): Promise<void> {
  loggingOut.value = true
  try {
    await logoutApi()
  } catch {
    // clear locally even when offline, timeout, or server error
  }
  await identityStore.clearSession()
  clearStoredVilla()
  queryClient.clear()
  showLogoutDialog.value = false
  loggingOut.value = false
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

.logout-dialog {
  min-width: 280px;
  border-radius: $rounded-lg;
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
