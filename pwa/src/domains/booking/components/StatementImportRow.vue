<template>
  <div class="import-row" :class="{ 'import-row--expanded': expanded }" @click="toggle">
    <!-- Summary line (always visible) -->
    <div class="import-row__summary">
      <div class="import-row__info">
        <span class="import-row__guest">{{ row.guest_name ?? row.booking_number }}</span>
        <span class="import-row__dates">
          {{ formatDate(row.check_in) }} – {{ formatDate(row.check_out) }}
        </span>
      </div>
      <div class="import-row__right">
        <span v-if="row.net_minor !== null" class="vo-text-num import-row__net">
          {{ formatMoney(row.net_minor, currency) }}
        </span>
        <span v-if="badge" :class="`import-row__badge import-row__badge--${badge}`">
          {{ badgeLabel }}
        </span>
      </div>
    </div>

    <!-- Expanded detail -->
    <div v-if="expanded" class="import-row__detail" @click.stop>
      <div class="import-row__field">
        <span class="import-row__field-label">{{ t('booking.row.booking_number') }}</span>
        <span>{{ row.booking_number }}</span>
      </div>
      <div class="import-row__field">
        <span class="import-row__field-label">{{ t('booking.row.invoice') }}</span>
        <span>{{ row.invoice_number ?? '—' }}</span>
      </div>
      <div class="import-row__field">
        <span class="import-row__field-label">{{ t('booking.row.final') }}</span>
        <span class="vo-text-num">{{ formatMoney(row.final_minor, currency) }}</span>
      </div>
      <div class="import-row__field">
        <span class="import-row__field-label">{{ t('booking.row.commission') }}</span>
        <span class="vo-text-num">{{ formatMoney(row.commission_minor, currency) }}</span>
      </div>
      <div v-if="row.payment_fee_minor !== null" class="import-row__field">
        <span class="import-row__field-label">{{ t('booking.row.fee') }}</span>
        <span class="vo-text-num">{{ formatMoney(row.payment_fee_minor, currency) }}</span>
      </div>

      <!-- Changed fields -->
      <div v-if="changedFields.length" class="import-row__old-values">
        <p class="import-row__section-label">{{ t('booking.row.old_values') }}</p>
        <div v-for="f in changedFields" :key="f.key" class="import-row__field">
          <span class="import-row__field-label">{{ t(`booking.row.field.${f.labelKey}`) }}</span>
          <span>
            <span :class="{ 'vo-text-num': f.isMoney }">{{ f.oldFormatted }}</span>
            → <span :class="{ 'vo-text-num': f.isMoney }">{{ f.newFormatted }}</span>
          </span>
        </div>
      </div>

      <!-- Block reason -->
      <div v-if="row.block_reason" class="import-row__block-reason">
        {{ t('booking.row.block_reason', { reason: row.block_reason }) }}
      </div>

      <!-- Closed month note -->
      <div v-if="row.closed_month_issue" class="import-row__closed-note">
        {{ t('booking.row.closed_month_issue') }}
      </div>

      <!-- Flag UI -->
      <div v-if="row.flag" class="import-row__flag">
        <div class="import-row__field">
          <span class="import-row__field-label">{{ t('booking.row.expected_fee') }}</span>
          <span class="vo-text-num">{{ formatMoney(row.flag.expected_fee_minor!, currency) }}</span>
        </div>
        <div class="import-row__field">
          <span class="import-row__field-label">{{ t('booking.row.actual_fee') }}</span>
          <span class="vo-text-num">{{ formatMoney(row.flag.actual_fee_minor!, currency) }}</span>
        </div>

        <template v-if="row.flag.type === 'check_fee'">
          <p class="import-row__flag-note">{{ t('booking.row.flag_check_fee') }}</p>
        </template>
        <template v-else>
          <div class="import-row__flag-question">
            <p class="import-row__section-label">{{ t('booking.row.who_received') }}</p>
            <q-btn-toggle
              :model-value="localReceiver"
              unelevated
              dense
              :options="receiverOptions"
              class="import-row__receiver-toggle"
              @update:model-value="onReceiverChange"
            />
            <q-input
              :model-value="localAmount"
              :label="t('booking.row.outside_amount')"
              type="number"
              dense
              outlined
              min="0"
              :max="row.final_minor"
              class="import-row__amount-input"
              @update:model-value="onAmountChange"
            />
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { formatMoney } from '@/utils/money'
import type { StatementImportRow } from '../types/StatementImport'
import type { AnswerPayload } from '../api'

const props = defineProps<{
  row: StatementImportRow
  answer: AnswerPayload | null
  currency: string
}>()

const emit = defineEmits<{
  'update:answer': [answer: AnswerPayload | null]
}>()

const { t } = useI18n()

const expanded = ref(props.row.flag !== null)

const localReceiver = ref<'manager' | 'owner' | 'nobody' | null>(
  props.row.saved_answer?.received_by ?? null,
)
const localAmount = ref<number | null>(
  props.row.saved_answer?.amount_minor ?? props.row.flag?.suggested_outside_amount_minor ?? null,
)

watch(
  () => props.row,
  (r) => {
    expanded.value = r.flag !== null
    localReceiver.value = r.saved_answer?.received_by ?? null
    localAmount.value =
      r.saved_answer?.amount_minor ?? r.flag?.suggested_outside_amount_minor ?? null
  },
  { deep: true },
)

function toggle(): void {
  expanded.value = !expanded.value
}

// Badge — first matching rule wins
const badge = computed((): string | null => {
  if (props.row.change_type === 'blocked') return 'blocked'
  if (props.row.flag !== null) return 'check-payment'
  if (props.row.status === 'cancelled') return 'cancelled'
  if (props.row.invoice_number === null) return 'not-invoiced'
  if (props.row.change_type === 'changed') return 'changed'
  if (props.row.change_type === 'created') return 'new'
  return null
})

const badgeLabel = computed((): string => {
  switch (badge.value) {
    case 'blocked':
      return t('booking.badge.blocked')
    case 'check-payment':
      return t('booking.badge.check_payment')
    case 'cancelled':
      return t('booking.badge.cancelled')
    case 'not-invoiced':
      return t('booking.badge.not_invoiced')
    case 'changed':
      return t('booking.badge.changed')
    case 'new':
      return t('booking.badge.new')
    default:
      return ''
  }
})

function formatDate(iso: string): string {
  return new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short' }).format(new Date(iso))
}

interface ChangedField {
  key: string
  labelKey: string
  oldFormatted: string
  newFormatted: string
  isMoney: boolean
}

const changedFields = computed((): ChangedField[] => {
  const ov = props.row.old_values
  if (!ov) return []

  const result: ChangedField[] = []

  if (ov.status !== undefined) {
    result.push({
      key: 'status',
      labelKey: 'status',
      oldFormatted: ov.status,
      newFormatted: props.row.status,
      isMoney: false,
    })
  }
  if (ov.check_in !== undefined) {
    result.push({
      key: 'check_in',
      labelKey: 'check_in',
      oldFormatted: formatDate(ov.check_in),
      newFormatted: formatDate(props.row.check_in),
      isMoney: false,
    })
  }
  if (ov.check_out !== undefined) {
    result.push({
      key: 'check_out',
      labelKey: 'check_out',
      oldFormatted: formatDate(ov.check_out),
      newFormatted: formatDate(props.row.check_out),
      isMoney: false,
    })
  }
  if (ov.guest_name !== undefined) {
    result.push({
      key: 'guest_name',
      labelKey: 'guest_name',
      oldFormatted: ov.guest_name ?? '—',
      newFormatted: props.row.guest_name ?? '—',
      isMoney: false,
    })
  }
  if (ov.invoice_number !== undefined) {
    result.push({
      key: 'invoice_number',
      labelKey: 'invoice_number',
      oldFormatted: ov.invoice_number ?? '—',
      newFormatted: props.row.invoice_number ?? '—',
      isMoney: false,
    })
  }
  if (ov.final_minor !== undefined) {
    result.push({
      key: 'final_minor',
      labelKey: 'final',
      oldFormatted: formatMoney(ov.final_minor, props.currency),
      newFormatted: formatMoney(props.row.final_minor, props.currency),
      isMoney: true,
    })
  }
  if (ov.commission_minor !== undefined) {
    result.push({
      key: 'commission_minor',
      labelKey: 'commission',
      oldFormatted: formatMoney(ov.commission_minor, props.currency),
      newFormatted: formatMoney(props.row.commission_minor, props.currency),
      isMoney: true,
    })
  }
  if (ov.payment_fee_minor !== undefined) {
    result.push({
      key: 'payment_fee_minor',
      labelKey: 'fee',
      oldFormatted:
        ov.payment_fee_minor !== null ? formatMoney(ov.payment_fee_minor, props.currency) : '—',
      newFormatted:
        props.row.payment_fee_minor !== null
          ? formatMoney(props.row.payment_fee_minor, props.currency)
          : '—',
      isMoney: true,
    })
  }

  return result
})

const receiverOptions = computed(() => [
  { label: t('booking.receiver.manager'), value: 'manager' },
  { label: t('booking.receiver.owner'), value: 'owner' },
  { label: t('booking.receiver.nobody'), value: 'nobody' },
])

function emitAnswer(): void {
  if (localReceiver.value === null) {
    emit('update:answer', null)
    return
  }
  emit('update:answer', {
    booking_number: props.row.booking_number,
    received_by: localReceiver.value,
    amount: localAmount.value,
  })
}

function onReceiverChange(value: 'manager' | 'owner' | 'nobody'): void {
  localReceiver.value = value
  emitAnswer()
}

function onAmountChange(value: string | number | null): void {
  localAmount.value = value !== null && value !== '' ? Number(value) : null
  emitAnswer()
}
</script>

<style lang="scss" scoped>
.import-row {
  border-bottom: 1px solid var(--color-outline-variant);
  cursor: pointer;

  &:last-child {
    border-bottom: none;
  }

  &:hover {
    background: var(--color-surface-container-low);
  }
}

.import-row__summary {
  display: flex;
  align-items: flex-start;
  gap: $spacing-sm;
  padding: $spacing-md $spacing-lg;
}

.import-row__info {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: $spacing-xs;
}

.import-row__guest {
  font-weight: 600;
  font-size: map-get(map-get($type-scale, 'body-md'), 'size');
  color: var(--color-on-surface);
  overflow-wrap: break-word;
}

.import-row__dates {
  font-size: map-get(map-get($type-scale, 'label-md'), 'size');
  color: var(--color-on-surface-variant);
}

.import-row__right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: $spacing-xs;
  flex-shrink: 0;
}

.import-row__net {
  font-size: map-get(map-get($type-scale, 'body-md'), 'size');
  font-weight: 600;
  color: var(--color-on-surface);
}

.import-row__badge {
  font-size: map-get(map-get($type-scale, 'label-md'), 'size');
  font-weight: 600;
  padding: $spacing-xs $spacing-sm;
  border-radius: $rounded-sm;
  white-space: nowrap;

  &--blocked {
    background: var(--color-status-unassigned-bg);
    color: var(--color-status-unassigned-text);
  }

  &--check-payment {
    background: var(--color-status-requested-bg);
    color: var(--color-status-requested-text);
  }

  &--cancelled {
    background: var(--color-status-closed-bg);
    color: var(--color-status-closed-text);
  }

  &--not-invoiced {
    background: var(--color-status-requested-bg);
    color: var(--color-status-requested-text);
  }

  &--changed {
    background: var(--color-status-reserved-bg);
    color: var(--color-status-reserved-text);
  }

  &--new {
    background: var(--color-status-booked-bg);
    color: var(--color-status-booked-text);
  }
}

.import-row__detail {
  padding: $spacing-sm $spacing-lg $spacing-md;
  display: flex;
  flex-direction: column;
  gap: $spacing-sm;
  background: var(--color-surface-container-low);
  border-top: 1px solid var(--color-outline-variant);
}

.import-row__field {
  display: flex;
  gap: $spacing-sm;
  font-size: map-get(map-get($type-scale, 'body-sm'), 'size');
}

.import-row__field-label {
  color: var(--color-on-surface-variant);
  flex-shrink: 0;
  min-width: $field-label-min-w;
}

.import-row__section-label {
  font-size: map-get(map-get($type-scale, 'label-md'), 'size');
  font-weight: 600;
  color: var(--color-on-surface-variant);
  margin: 0 0 $spacing-xs;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.import-row__old-values {
  border-top: 1px solid var(--color-outline-variant);
  padding-top: $spacing-sm;
}

.import-row__block-reason {
  font-size: map-get(map-get($type-scale, 'body-sm'), 'size');
  color: var(--color-status-unassigned-text);
}

.import-row__closed-note {
  font-size: map-get(map-get($type-scale, 'body-sm'), 'size');
  color: var(--color-status-requested-text);
}

.import-row__flag {
  border-top: 1px solid var(--color-outline-variant);
  padding-top: $spacing-sm;
  display: flex;
  flex-direction: column;
  gap: $spacing-sm;
}

.import-row__flag-note {
  font-size: map-get(map-get($type-scale, 'body-sm'), 'size');
  color: var(--color-status-requested-text);
  margin: 0;
}

.import-row__flag-question {
  display: flex;
  flex-direction: column;
  gap: $spacing-sm;
}

.import-row__receiver-toggle {
  align-self: flex-start;
  flex-wrap: wrap;
}

.import-row__amount-input {
  max-width: $amount-input-max-w;
}
</style>
