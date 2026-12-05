import { request } from '@/boot/api'
import type { LoginPayload, LoginResponse } from './types/login'
import type { User } from './types/user'

export async function login(payload: LoginPayload): Promise<LoginResponse> {
  return request<LoginResponse>('/auth/login', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export async function logout(): Promise<void> {
  return request<void>('/auth/logout', { method: 'POST' })
}

export async function getMe(): Promise<User> {
  return request<User>('/me')
}
