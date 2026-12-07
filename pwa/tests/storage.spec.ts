import { describe, it, expect, vi, beforeEach } from 'vitest'
import { reactive } from 'vue'
import type { User } from '@/domains/identity/types/user'
import type { Property } from '@/domains/property/types/property'

vi.mock('idb-keyval', () => ({
  get: vi.fn(),
  set: vi.fn(),
  del: vi.fn(),
}))

import { set } from 'idb-keyval'
import { setUser, setVilla } from '@/platform/storage'

const mockSet = vi.mocked(set)

beforeEach(() => {
  vi.clearAllMocks()
})

describe('storage.ts — object setters strip Vue reactivity', () => {
  it('setUser stores a plain-cloneable value', async () => {
    const user = reactive<User>({
      id: '1',
      name: 'Alice',
      email: 'alice@example.com',
      role: 'manager',
      account: { id: 'a1', name: 'Acme' },
    })
    await setUser(user)
    const stored = mockSet.mock.calls[0]![1] as User
    expect(() => structuredClone(stored)).not.toThrow()
    expect(stored).toEqual({
      id: '1',
      name: 'Alice',
      email: 'alice@example.com',
      role: 'manager',
      account: { id: 'a1', name: 'Acme' },
    })
  })

  it('setVilla stores a plain-cloneable value', async () => {
    const villa = reactive<Property>({
      id: '7',
      name: 'Villa Rosa',
      currency: 'USD',
      timezone: 'UTC',
      access: 'manage',
    })
    await setVilla(villa)
    const stored = mockSet.mock.calls[0]![1] as Property
    expect(() => structuredClone(stored)).not.toThrow()
    expect(stored).toEqual({
      id: '7',
      name: 'Villa Rosa',
      currency: 'USD',
      timezone: 'UTC',
      access: 'manage',
    })
  })
})
