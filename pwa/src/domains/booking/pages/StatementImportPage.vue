<template>
  <q-page class="page-layout import-page">
    <!-- Back link -->
    <div class="import-page__back">
      <q-btn flat no-caps icon="sym_r_arrow_back" :label="t('booking.back_to_today')" to="/today" />
    </div>

    <h2 class="import-page__title">{{ t('booking.import_title') }}</h2>

    <!-- Villa selector (manageable villas only) -->
    <VillaSwitcher manageable-only outlined no-caps class="import-page__villa-select" />

    <!-- Villa loading -->
    <ScreenState v-if="villaLoading" loading />

    <!-- Step 1: pick file -->
    <template v-else-if="step === 'idle'">
      <div class="import-page__upload">
        <q-file
          v-model="pickedFile"
          accept=".csv,text/csv"
          :label="t('booking.pick_file')"
          outlined
          :disable="villa === null"
          class="import-page__file-input"
        />
        <q-btn
          unelevated
          color="primary"
          :label="t('booking.preview')"
          :disable="pickedFile === null || villa === null"
          :loading="previewMutation.isPending.value"
          @click="runPreview"
        />
      </div>

      <q-banner v-if="previewError" class="import-page__error q-mt-lg" rounded>
        <template #avatar>
          <q-icon name="sym_r_error_outline" color="negative" />
        </template>
        {{ previewError.detail || previewError.title }}
        <template #action>
          <q-btn flat :label="t('state.retry')" @click="runPreview" />
        </template>
      </q-banner>
    </template>

    <!-- Step 2: preview -->
    <template v-else-if="step === 'preview' && previewData">
      <!-- Summary chips -->
      <div class="import-page__summary">
        <q-chip
          v-if="previewData.summary.created"
          dense
          class="import-page__chip import-page__chip--new"
        >
          {{ t('booking.summary.new') }}: {{ previewData.summary.created }}
        </q-chip>
        <q-chip
          v-if="previewData.summary.changed"
          dense
          class="import-page__chip import-page__chip--changed"
        >
          {{ t('booking.summary.changed') }}: {{ previewData.summary.changed }}
        </q-chip>
        <q-chip
          v-if="previewData.summary.blocked"
          dense
          class="import-page__chip import-page__chip--blocked"
        >
          {{ t('booking.summary.blocked') }}: {{ previewData.summary.blocked }}
        </q-chip>
        <q-chip v-if="previewData.summary.same" dense class="import-page__chip">
          {{ t('booking.summary.same') }}: {{ previewData.summary.same }}
        </q-chip>
      </div>

      <!-- Filters -->
      <div class="import-page__controls">
        <q-btn-toggle
          v-model="filter"
          flat
          no-caps
          dense
          :options="[
            { label: t('booking.filter_all'), value: 'all' },
            { label: t('booking.filter_needs_attention'), value: 'needs-attention' },
          ]"
          class="import-page__filter-toggle"
        />
        <q-toggle v-model="showCancelled" :label="t('booking.show_cancelled')" dense />
      </div>

      <!-- Month groups -->
      <div v-for="group in groupedRows" :key="group.month" class="import-page__group">
        <div class="import-page__month-header">
          <span class="import-page__month-name">
            {{
              group.month === '__none__' ? t('booking.no_income_month') : formatMonth(group.month)
            }}
          </span>
          <span v-if="group.monthData" class="import-page__month-stats">
            {{ t('booking.month.bookings', { count: group.monthData.booking_count }) }}
            <span v-if="!group.monthData.closed">
              ·
              <span class="vo-text-num">{{
                formatMoney(group.monthData.net_minor, villa!.currency)
              }}</span>
            </span>
            <q-badge v-if="group.monthData.closed" color="grey" dense class="q-ml-xs">
              closed
            </q-badge>
          </span>
        </div>

        <StatementImportRow
          v-for="row in group.rows"
          :key="row.booking_number"
          :row="row"
          :answer="answers[row.booking_number] ?? null"
          :currency="villa!.currency"
          @update:answer="(a) => setAnswer(row.booking_number, a)"
        />
      </div>

      <div v-if="groupedRows.length === 0" class="import-page__empty vo-text-muted">
        {{ t('state.empty') }}
      </div>

      <!-- Actions -->
      <div class="import-page__actions q-mt-xl">
        <template v-if="hasChanges">
          <q-btn
            unelevated
            color="primary"
            :label="t('booking.confirm_import')"
            :loading="confirmMutation.isPending.value"
            @click="onConfirmClick"
          />
        </template>
        <p v-else class="import-page__nothing vo-text-muted">
          {{ t('booking.nothing_to_import') }}
        </p>
        <q-btn flat no-caps :label="t('booking.cancel')" @click="reset" />
      </div>

      <!-- Confirm error -->
      <q-banner v-if="confirmError" class="import-page__error q-mt-lg" rounded>
        <template #avatar>
          <q-icon name="sym_r_error_outline" color="negative" />
        </template>
        {{
          confirmError.status === 409
            ? t('booking.stale_token')
            : confirmError.detail || confirmError.title
        }}
        <template #action>
          <q-btn
            v-if="confirmError.status === 409"
            flat
            :label="t('booking.preview_again')"
            @click="runPreview"
          />
          <q-btn v-else flat :label="t('state.retry')" @click="onConfirmClick" />
        </template>
      </q-banner>
    </template>

    <!-- Step 3: confirmed result -->
    <template v-else-if="step === 'confirmed' && resultData">
      <h3 class="import-page__result-title">{{ t('booking.result_title') }}</h3>

      <div class="import-page__summary q-mb-xl">
        <q-chip
          v-if="resultData.summary.created"
          dense
          class="import-page__chip import-page__chip--new"
        >
          {{ t('booking.summary.new') }}: {{ resultData.summary.created }}
        </q-chip>
        <q-chip
          v-if="resultData.summary.changed"
          dense
          class="import-page__chip import-page__chip--changed"
        >
          {{ t('booking.summary.changed') }}: {{ resultData.summary.changed }}
        </q-chip>
        <q-chip
          v-if="resultData.summary.blocked"
          dense
          class="import-page__chip import-page__chip--blocked"
        >
          {{ t('booking.summary.blocked') }}: {{ resultData.summary.blocked }}
        </q-chip>
        <q-chip v-if="resultData.summary.same" dense class="import-page__chip">
          {{ t('booking.summary.same') }}: {{ resultData.summary.same }}
        </q-chip>
      </div>

      <p class="import-page__section-label">{{ t('booking.months_after') }}</p>
      <div class="import-page__result-months">
        <div
          v-for="month in resultData.months"
          :key="month.month"
          class="import-page__result-month"
        >
          <span class="import-page__month-name">{{ formatMonth(month.month) }}</span>
          <span class="import-page__month-stats">
            {{ t('booking.month.bookings', { count: month.booking_count }) }}
            · <span class="vo-text-num">{{ formatMoney(month.net_minor, villa!.currency) }}</span>
            <q-badge v-if="month.closed" color="grey" dense class="q-ml-xs">closed</q-badge>
          </span>
        </div>
      </div>

      <q-btn
        unelevated
        color="primary"
        :label="t('booking.import_another')"
        class="q-mt-xl"
        @click="reset"
      />
    </template>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, watch, watchEffect, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuasar } from 'quasar'
import { useVilla } from '@/composables/useVilla'
import { usePreviewImport, useConfirmImport } from '../queries'
import { formatMoney } from '@/utils/money'
import ScreenState from '@/components/ScreenState.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import StatementImportRow from '../components/StatementImportRow.vue'
import VillaSwitcher from '@/domains/property/components/VillaSwitcher.vue'
import type { ApiError } from '@/boot/api'
import type {
  StatementImportPreview,
  StatementImportResult,
  StatementImportRow as ImportRow,
  StatementImportMonth,
} from '../types/StatementImport'
import type { AnswerPayload } from '../api'

const { t } = useI18n()
const $q = useQuasar()
const router = useRouter()
const {
  villa,
  properties,
  isLoading: villaLoading,
  chooseVilla,
  lockVilla,
  unlockVilla,
} = useVilla()

onUnmounted(unlockVilla)

const manageableVillas = computed(
  () => properties.value?.filter((p) => p.access === 'manage') ?? [],
)

// Redirect if no manageable villas after the list loads
watch(
  properties,
  (props) => {
    if (!props) return
    if (props.filter((p) => p.access === 'manage').length === 0) {
      void router.push('/today')
    }
  },
  { immediate: true },
)

// Auto-select if exactly one manageable villa and none currently chosen
watchEffect(() => {
  if (manageableVillas.value.length === 1 && villa.value === null) {
    chooseVilla(manageableVillas.value[0]!)
  }
})

type Step = 'idle' | 'preview' | 'confirmed'
const step = ref<Step>('idle')
const pickedFile = ref<File | null>(null)
const previewData = ref<StatementImportPreview | null>(null)
const resultData = ref<StatementImportResult | null>(null)
const previewError = ref<ApiError | null>(null)
const confirmError = ref<ApiError | null>(null)
const filter = ref<'all' | 'needs-attention'>('all')
const showCancelled = ref(false)
const answers = ref<Record<string, AnswerPayload>>({})

const previewMutation = usePreviewImport()
const confirmMutation = useConfirmImport()

// Reset to idle when villa changes
watch(villa, (newVilla, oldVilla) => {
  if (oldVilla !== undefined && newVilla?.id !== oldVilla?.id) {
    step.value = 'idle'
    pickedFile.value = null
    previewData.value = null
    resultData.value = null
    previewError.value = null
    confirmError.value = null
    answers.value = {}
    previewMutation.reset()
  }
})

async function runPreview(): Promise<void> {
  if (!pickedFile.value || !villa.value) return
  const villaId = villa.value.id
  previewError.value = null
  confirmError.value = null
  try {
    const data = await previewMutation.mutateAsync({
      propertyId: villaId,
      file: pickedFile.value,
    })
    if (villa.value?.id !== villaId) return
    previewData.value = data
    answers.value = {}
    step.value = 'preview'
  } catch (err) {
    if (villa.value?.id !== villaId) return
    previewError.value = err as ApiError
    step.value = 'idle'
  }
}

async function doConfirm(): Promise<void> {
  if (!pickedFile.value || !villa.value || !previewData.value) return
  const villaId = villa.value.id
  confirmError.value = null
  lockVilla()
  try {
    const data = await confirmMutation.mutateAsync({
      propertyId: villaId,
      file: pickedFile.value,
      token: previewData.value.token,
      answers: Object.values(answers.value),
    })
    if (villa.value?.id !== villaId) return
    resultData.value = data
    step.value = 'confirmed'
  } catch (err) {
    if (villa.value?.id !== villaId) return
    confirmError.value = err as ApiError
  } finally {
    unlockVilla()
  }
}

const needsConfirmDialog = computed((): boolean => {
  if (!previewData.value) return false
  return previewData.value.rows.some(
    (row) =>
      row.change_type === 'changed' &&
      (row.invoice_number !== null || row.old_values?.invoice_number != null),
  )
})

function onConfirmClick(): void {
  if (needsConfirmDialog.value) {
    $q.dialog({
      component: ConfirmDialog,
      componentProps: {
        title: t('booking.confirm_dialog_title'),
        message: t('booking.confirm_dialog_message'),
        actionLabel: t('booking.confirm_import'),
      },
    }).onOk(() => {
      void doConfirm()
    })
  } else {
    void doConfirm()
  }
}

function reset(): void {
  step.value = 'idle'
  pickedFile.value = null
  previewData.value = null
  resultData.value = null
  previewError.value = null
  confirmError.value = null
  filter.value = 'all'
  showCancelled.value = false
  answers.value = {}
  previewMutation.reset()
  confirmMutation.reset()
}

function setAnswer(bookingNumber: string, answer: AnswerPayload | null): void {
  if (answer === null) {
    delete answers.value[bookingNumber]
  } else {
    answers.value[bookingNumber] = answer
  }
}

const hasChanges = computed((): boolean => {
  if (!previewData.value) return false
  return previewData.value.summary.created > 0 || previewData.value.summary.changed > 0
})

const filteredRows = computed((): ImportRow[] => {
  if (!previewData.value) return []
  return previewData.value.rows.filter((row) => {
    if (filter.value === 'needs-attention') {
      if (row.change_type !== 'changed' && row.flag === null && row.change_type !== 'blocked') {
        return false
      }
    }
    if (!showCancelled.value && row.status === 'cancelled' && row.change_type === 'same') {
      return false
    }
    return true
  })
})

interface RowGroup {
  month: string
  monthData: StatementImportMonth | undefined
  rows: ImportRow[]
}

const groupedRows = computed((): RowGroup[] => {
  if (!previewData.value) return []

  const groups = new Map<string, ImportRow[]>()
  for (const row of filteredRows.value) {
    const key = row.income_month ?? '__none__'
    if (!groups.has(key)) groups.set(key, [])
    groups.get(key)!.push(row)
  }

  const monthKeys = [...groups.keys()]
    .filter((k) => k !== '__none__')
    .sort()
    .reverse()

  if (groups.has('__none__')) {
    monthKeys.push('__none__')
  }

  return monthKeys.map((month) => ({
    month,
    monthData: previewData.value?.months.find((m) => m.month === month),
    rows: groups.get(month)!,
  }))
})

function formatMonth(ym: string): string {
  const [year, month] = ym.split('-')
  return new Intl.DateTimeFormat('en-GB', { year: 'numeric', month: 'long' }).format(
    new Date(Number(year), Number(month) - 1, 1),
  )
}
</script>

<style lang="scss" scoped>
.import-page {
  padding: $spacing-lg;
}

.import-page__back {
  margin-bottom: $spacing-md;
  margin-left: -$spacing-sm;
}

.import-page__title {
  font-size: map-get(map-get($type-scale, 'title-lg'), 'size');
  font-weight: 700;
  color: var(--color-on-surface);
  margin: 0 0 $spacing-xl;
}

.import-page__villa-select {
  margin-bottom: $spacing-xl;
}

.import-page__upload {
  display: flex;
  flex-direction: column;
  gap: $spacing-md;
  max-width: $import-upload-max-w;
}

.import-page__file-input {
  width: 100%;
}

.import-page__error {
  background: var(--color-error-container);
  color: var(--color-on-error-container);
  border-radius: $rounded-md;
}

.import-page__summary {
  display: flex;
  flex-wrap: wrap;
  gap: $spacing-sm;
  margin-bottom: $spacing-lg;
}

.import-page__chip {
  background: var(--color-surface-container-highest);
  color: var(--color-on-surface);

  &--new {
    background: var(--color-status-booked-bg);
    color: var(--color-status-booked-text);
  }

  &--changed {
    background: var(--color-status-reserved-bg);
    color: var(--color-status-reserved-text);
  }

  &--blocked {
    background: var(--color-status-unassigned-bg);
    color: var(--color-status-unassigned-text);
  }
}

.import-page__controls {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: $spacing-md;
  margin-bottom: $spacing-md;
}

.import-page__filter-toggle {
  border: 1px solid var(--color-outline-variant);
  border-radius: $rounded;
}

.import-page__group {
  margin-bottom: $spacing-xl;
  border: 1px solid var(--color-outline-variant);
  border-radius: $rounded-md;
  overflow: hidden;
}

.import-page__month-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: $spacing-sm;
  padding: $spacing-sm $spacing-lg;
  background: var(--color-surface-container);
  flex-wrap: wrap;
}

.import-page__month-name {
  font-weight: 700;
  font-size: map-get(map-get($type-scale, 'body-md'), 'size');
  color: var(--color-on-surface);
}

.import-page__month-stats {
  font-size: map-get(map-get($type-scale, 'body-sm'), 'size');
  color: var(--color-on-surface-variant);
}

.import-page__empty {
  padding: $spacing-xl 0;
  text-align: center;
  font-size: map-get(map-get($type-scale, 'body-md'), 'size');
}

.import-page__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: $spacing-md;
}

.import-page__nothing {
  font-size: map-get(map-get($type-scale, 'body-md'), 'size');
  margin: 0;
}

.import-page__result-title {
  font-size: map-get(map-get($type-scale, 'title-lg'), 'size');
  font-weight: 700;
  color: var(--color-on-surface);
  margin: 0 0 $spacing-lg;
}

.import-page__section-label {
  font-size: map-get(map-get($type-scale, 'label-md'), 'size');
  font-weight: 600;
  color: var(--color-on-surface-variant);
  margin: 0 0 $spacing-sm;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.import-page__result-months {
  display: flex;
  flex-direction: column;
  gap: $spacing-sm;
}

.import-page__result-month {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: $spacing-md;
  padding: $spacing-sm $spacing-lg;
  border: 1px solid var(--color-outline-variant);
  border-radius: $rounded-md;
  flex-wrap: wrap;
}
</style>
