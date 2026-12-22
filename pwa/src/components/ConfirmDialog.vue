<template>
  <q-dialog ref="dialogRef" @hide="onDialogHide">
    <q-card class="confirm-dialog">
      <q-card-section class="confirm-dialog__content">
        <p class="confirm-dialog__title">{{ title }}</p>
        <p class="confirm-dialog__message">{{ message }}</p>
      </q-card-section>
      <div class="confirm-dialog__actions">
        <q-btn
          unelevated
          class="confirm-dialog__btn confirm-dialog__btn--cancel"
          :label="t('confirm.cancel')"
          @click="onDialogCancel"
        />
        <q-btn
          unelevated
          :color="destructive ? 'negative' : 'primary'"
          class="confirm-dialog__btn"
          :label="actionLabel"
          @click="onDialogOK"
        />
      </div>
    </q-card>
  </q-dialog>
</template>

<script setup lang="ts">
import { useDialogPluginComponent } from 'quasar'
import { useI18n } from 'vue-i18n'

interface Props {
  title: string
  message: string
  actionLabel: string
  destructive?: boolean
}

withDefaults(defineProps<Props>(), {
  destructive: false,
})

const { t } = useI18n()
defineEmits([...useDialogPluginComponent.emits])
const { dialogRef, onDialogHide, onDialogOK, onDialogCancel } = useDialogPluginComponent()
</script>

<style lang="scss" scoped>
.confirm-dialog {
  width: 100%;
  max-width: $dialog-max-w;
  border-radius: $rounded-lg;
  overflow: hidden;
}

.confirm-dialog__content {
  display: flex;
  flex-direction: column;
  gap: $spacing-sm;
}

.confirm-dialog__title {
  font-size: map-get(map-get($type-scale, 'title-lg'), 'size');
  font-weight: 700;
  color: var(--color-on-surface);
  margin: 0;
}

.confirm-dialog__message {
  font-size: map-get(map-get($type-scale, 'body-md'), 'size');
  line-height: map-get(map-get($type-scale, 'body-md'), 'line-height');
  color: var(--color-on-surface-variant);
  margin: 0;
}

.confirm-dialog__actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: $spacing-sm;
  padding: $spacing-lg;
  padding-top: 0;
}

.confirm-dialog__btn {
  min-height: $spacing-tap-min;
  border-radius: $rounded;

  &--cancel {
    background-color: var(--color-surface-container-low);
    color: var(--color-on-surface);
  }
}
</style>
