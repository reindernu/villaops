<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <div class="auth-card-wrapper">
        <div class="auth-card">
          <router-view />
        </div>
      </div>
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts"></script>

<style lang="scss" scoped>
// Desktop: centred card on the dark-green body.
// min-height overrides cancel Quasar's layout-JS inline min-height on q-page
// and LoginPage's own 100vh rule so the card is auto-height.
@media (width >= 1024px) {
  .auth-card-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: $spacing-2xl;
  }

  .auth-card {
    width: 100%;
    max-width: 390px;
    background: var(--color-surface);
    border-radius: $rounded-lg;
    box-shadow: 0 8px 48px rgb(0 0 0 / 16%);
    overflow: hidden;
  }

  :deep(.login-page) {
    min-height: auto !important;
    background: transparent;
  }

  :deep(.login-main) {
    min-height: auto !important;
  }
}
</style>
