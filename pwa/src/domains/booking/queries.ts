import { useMutation } from '@tanstack/vue-query'
import { previewImport, confirmImport } from './api'
import type { AnswerPayload } from './api'

export function usePreviewImport() {
  return useMutation({
    mutationFn: ({ propertyId, file }: { propertyId: string; file: File }) =>
      previewImport(propertyId, file),
  })
}

export function useConfirmImport() {
  return useMutation({
    mutationFn: ({
      propertyId,
      file,
      token,
      answers,
    }: {
      propertyId: string
      file: File
      token: string
      answers: AnswerPayload[]
    }) => confirmImport(propertyId, file, token, answers),
  })
}
