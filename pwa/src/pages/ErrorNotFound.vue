<template>
  <div class="fullscreen text-center q-pa-xl flex flex-center error-not-found">
    <div>
      <div class="error-code">404</div>
      <p class="text-h6 q-mb-xl">Page not found.</p>
      <q-btn unelevated to="/" :label="'Go home'" no-caps />
    </div>
  </div>
</template>

<script setup lang="ts"></script>

<style lang="scss" scoped>
.error-not-found {
  background: var(--color-surface);
  color: var(--color-on-surface);
}

.error-code {
  font-size: 20vw;
  font-weight: 700;
  color: var(--color-outline-variant);
  line-height: 1;
}
</style>
