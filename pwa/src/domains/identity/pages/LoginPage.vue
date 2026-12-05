<template>
  <q-page class="login-page">
    <main class="login-main">
      <header class="login-header">
        <div class="login-brand" aria-hidden="true">
          <span>VO</span>
        </div>
        <div class="login-brand-text">
          <h1 class="login-title">{{ t('app.name') }}</h1>
          <p class="login-tagline">{{ t('auth.tagline') }}</p>
        </div>
      </header>

      <q-banner
        v-if="errorType === 'offline'"
        class="login-banner login-banner--offline q-mb-lg"
        rounded
      >
        <template #avatar>
          <q-icon name="sym_r_cloud_off" />
        </template>
        {{ t('auth.error.offline') }}
        <template #action>
          <q-btn flat dense :label="t('state.retry')" @click="clearError" />
        </template>
      </q-banner>

      <q-banner
        v-else-if="errorType === 'credentials'"
        class="login-banner login-banner--error q-mb-lg"
        rounded
      >
        <template #avatar>
          <q-icon name="sym_r_error" />
        </template>
        {{ t('auth.error.invalid_credentials') }}
      </q-banner>

      <q-banner
        v-else-if="errorType === 'too_many'"
        class="login-banner login-banner--error q-mb-lg"
        rounded
      >
        <template #avatar>
          <q-icon name="sym_r_error" />
        </template>
        {{ errorDetail || t('auth.error.too_many_attempts') }}
      </q-banner>

      <q-banner
        v-else-if="errorType === 'server'"
        class="login-banner login-banner--error q-mb-lg"
        rounded
      >
        <template #avatar>
          <q-icon name="sym_r_error" />
        </template>
        {{ t('auth.error.server') }}
      </q-banner>

      <q-banner
        v-else-if="errorType === 'required'"
        class="login-banner login-banner--error q-mb-lg"
        rounded
      >
        <template #avatar>
          <q-icon name="sym_r_error" />
        </template>
        {{ t('auth.error.required') }}
      </q-banner>

      <form
        class="login-form"
        aria-label="Sign in"
        @submit.prevent="
          () => {
            void submit()
          }
        "
      >
        <div class="login-field">
          <label for="login-email" class="login-label">{{ t('auth.email') }}</label>
          <q-input
            id="login-email"
            v-model="email"
            type="email"
            filled
            dense
            :placeholder="t('auth.email_placeholder')"
            autocomplete="email"
            :disable="isLoading || isOffline"
            :error="errorType === 'credentials'"
            hide-bottom-space
            class="login-input"
          />
        </div>

        <div class="login-field">
          <label for="login-password" class="login-label">{{ t('auth.password') }}</label>
          <q-input
            id="login-password"
            v-model="password"
            :type="showPassword ? 'text' : 'password'"
            filled
            dense
            :placeholder="t('auth.password_placeholder')"
            autocomplete="current-password"
            :disable="isLoading || isOffline"
            :error="errorType === 'credentials'"
            hide-bottom-space
            class="login-input"
          >
            <template #append>
              <q-btn
                flat
                dense
                round
                :icon="showPassword ? 'sym_r_visibility_off' : 'sym_r_visibility'"
                :aria-label="showPassword ? t('auth.hide_password') : t('auth.show_password')"
                :aria-pressed="showPassword"
                :disable="isLoading || isOffline"
                @click="showPassword = !showPassword"
              />
            </template>
          </q-input>
        </div>

        <q-btn
          type="submit"
          unelevated
          color="primary"
          :label="isLoading ? t('auth.signing_in') : t('auth.sign_in')"
          :loading="isLoading"
          :disable="isLoading || isOffline"
          class="login-submit full-width"
        >
          <template #loading>
            <q-spinner-ios class="q-mr-sm" />
            {{ t('auth.signing_in') }}
          </template>
        </q-btn>
      </form>
    </main>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { login } from '@/domains/identity/api'
import { ApiError } from '@/boot/api'
import { useIdentityStore } from '@/domains/identity/store'
import { homeForRole } from '@/router/guards'

const { t } = useI18n()
const router = useRouter()
const identityStore = useIdentityStore()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const isLoading = ref(false)
const errorType = ref<'required' | 'credentials' | 'too_many' | 'offline' | 'server' | null>(null)
const errorDetail = ref<string | null>(null)

const isOffline = computed(() => errorType.value === 'offline')

function clearError() {
  errorType.value = null
  errorDetail.value = null
}

async function submit(): Promise<void> {
  clearError()

  if (!email.value.trim() || !password.value) {
    errorType.value = 'required'
    return
  }

  isLoading.value = true

  try {
    const result = await login({
      email: email.value.trim(),
      password: password.value,
      device_name: navigator.userAgent.slice(0, 120),
    })
    await identityStore.setSession(result.token, result.user)
    void router.push(homeForRole(result.user.role))
  } catch (err) {
    if (err instanceof ApiError) {
      if (err.status === 422) {
        errorType.value = 'credentials'
      } else if (err.status === 429) {
        errorType.value = 'too_many'
        errorDetail.value = err.detail || null
      } else {
        errorType.value = 'server'
      }
    } else {
      errorType.value = 'offline'
    }
  } finally {
    isLoading.value = false
  }
}
</script>

<style lang="scss" scoped>
.login-page {
  background: var(--color-surface);
  min-height: 100vh;
}

.login-main {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: $spacing-2xl;
  padding: $spacing-2xl $spacing-lg;
  max-width: 390px;
  margin: 0 auto;
  min-height: 100vh;
}

.login-header {
  display: flex;
  flex-direction: column;
  gap: $spacing-md;
}

.login-brand {
  width: $spacing-tap-min;
  height: $spacing-tap-min;
  border-radius: $rounded;
  background: var(--color-primary);
  color: var(--color-on-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  font-weight: 700;
  line-height: 1;
}

.login-brand-text {
  display: flex;
  flex-direction: column;
  gap: $spacing-xs;
}

.login-title {
  font-size: 24px;
  font-weight: 700;
  line-height: 30px;
  letter-spacing: -0.2px;
  color: var(--color-on-surface);
  margin: 0;
}

.login-tagline {
  font-size: 14px;
  font-weight: 400;
  line-height: 20px;
  color: var(--color-on-surface-variant);
  margin: 0;
}

.login-banner {
  border-radius: $rounded-md;

  &--offline {
    background: var(--color-status-requested-bg);
    color: var(--color-status-requested-text);
  }

  &--error {
    background: var(--color-error-container);
    color: var(--color-on-error-container);
  }
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: $spacing-lg;
}

.login-field {
  display: flex;
  flex-direction: column;
  gap: $spacing-xs;
}

.login-label {
  font-size: 14px;
  font-weight: 600;
  line-height: 20px;
  letter-spacing: 0.1px;
  color: var(--color-on-surface);
}

.login-input {
  :deep(.q-field__control) {
    border-radius: $rounded;
    background: var(--color-surface-container-low);
    min-height: 48px;
  }
}

.login-submit {
  min-height: 48px;
  border-radius: $rounded;
  font-size: 14px;
  font-weight: 600;
  letter-spacing: 0.1px;
}
</style>
