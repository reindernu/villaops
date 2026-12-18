import { request } from '@/boot/api'
import type { StatementImportPreview, StatementImportResult } from './types/StatementImport'

export interface AnswerPayload {
  booking_number: string
  received_by: 'manager' | 'owner' | 'nobody'
  amount: number | null
}

export async function previewImport(
  propertyId: string,
  file: File,
): Promise<StatementImportPreview> {
  const body = new FormData()
  body.append('file', file)
  return request<StatementImportPreview>(`/properties/${propertyId}/statement-imports/preview`, {
    method: 'POST',
    body,
  })
}

export async function confirmImport(
  propertyId: string,
  file: File,
  token: string,
  answers: AnswerPayload[],
): Promise<StatementImportResult> {
  const body = new FormData()
  body.append('file', file)
  body.append('token', token)
  answers.forEach((a, i) => {
    body.append(`answers[${i}][booking_number]`, a.booking_number)
    body.append(`answers[${i}][received_by]`, a.received_by)
    if (a.amount !== null) {
      body.append(`answers[${i}][amount]`, String(a.amount))
    }
  })
  return request<StatementImportResult>(`/properties/${propertyId}/statement-imports`, {
    method: 'POST',
    body,
  })
}
