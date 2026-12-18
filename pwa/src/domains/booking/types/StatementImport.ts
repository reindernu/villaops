export type ImportChangeType = 'created' | 'changed' | 'same' | 'blocked'
export type OutsideReceiver = 'manager' | 'owner' | 'nobody'

export interface StatementImportMonth {
  month: string
  booking_count: number
  net_minor: number
  closed: boolean
}

export interface StatementImportFlag {
  type: string | null
  expected_fee_minor: number | null
  actual_fee_minor: number | null
  suggested_outside_amount_minor: number | null
}

export interface StatementImportSavedAnswer {
  received_by: OutsideReceiver
  amount_minor: number | null
}

export interface StatementImportOldValues {
  status?: string
  check_in?: string
  check_out?: string
  guest_name?: string | null
  invoice_number?: string | null
  final_minor?: number
  commission_minor?: number
  payment_fee_minor?: number | null
}

export interface StatementImportRow {
  booking_number: string
  guest_name: string | null
  check_in: string
  check_out: string
  status: string
  invoice_number: string | null
  final_minor: number
  commission_minor: number
  payment_fee_minor: number | null
  net_minor: number | null
  income_month: string | null
  counts: boolean
  change_type: ImportChangeType
  block_reason: string | null
  old_values: StatementImportOldValues | null
  closed_month_issue: boolean
  flag: StatementImportFlag | null
  saved_answer: StatementImportSavedAnswer | null
}

export interface StatementImportSummary {
  created: number
  changed: number
  same: number
  blocked: number
}

export interface StatementImportPreview {
  token: string
  summary: StatementImportSummary
  months: StatementImportMonth[]
  rows: StatementImportRow[]
}

export interface StatementImportResult {
  summary: StatementImportSummary
  months: StatementImportMonth[]
}
