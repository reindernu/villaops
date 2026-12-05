import { request } from '@/boot/api'
import type { Property } from './types/property'

export async function getProperties(): Promise<Property[]> {
  return request<Property[]>('/properties')
}
