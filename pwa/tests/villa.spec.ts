import { describe, it, expect, vi, beforeEach } from 'vitest'
import { ref, nextTick } from 'vue'
import type { Ref } from 'vue'
import type { Property } from '@/domains/property/types/property'

vi.mock('idb-keyval', () => ({
  get: vi.fn(),
  set: vi.fn(),
  del: vi.fn(),
}))

vi.mock('@/domains/property/queries', () => ({
  usePropertiesQuery: vi.fn(),
}))

import { del, set } from 'idb-keyval'
import { useVilla, initStoredVilla, clearStoredVilla } from '@/composables/useVilla'
import { usePropertiesQuery } from '@/domains/property/queries'

const mockDel = vi.mocked(del)
const mockSet = vi.mocked(set)
const mockUsePropertiesQuery = vi.mocked(usePropertiesQuery)

function makeVilla(overrides: Partial<Property> = {}): Property {
  return {
    id: '1',
    name: 'Villa A',
    currency: 'IDR',
    timezone: 'Asia/Makassar',
    access: 'manage',
    ...overrides,
  }
}

function makeQuery(data: Ref<Property[] | undefined> = ref(undefined)) {
  return {
    data,
    isLoading: ref(false),
    isError: ref(false),
    refetch: vi.fn(),
  } as unknown as ReturnType<typeof usePropertiesQuery>
}

beforeEach(() => {
  vi.clearAllMocks()
  clearStoredVilla()
})

describe('useVilla', () => {
  it('defaults to null ("All villas")', () => {
    mockUsePropertiesQuery.mockReturnValue(makeQuery())
    const { villa } = useVilla()
    expect(villa.value).toBeNull()
  })

  it('chooseVilla persists to IndexedDB', () => {
    mockUsePropertiesQuery.mockReturnValue(makeQuery())
    const { chooseVilla } = useVilla()
    const v = makeVilla()
    chooseVilla(v)
    expect(mockSet).toHaveBeenCalledWith('last_villa', v)
  })

  it('clearStoredVilla resets to null', () => {
    mockUsePropertiesQuery.mockReturnValue(makeQuery())
    const { villa, chooseVilla } = useVilla()
    chooseVilla(makeVilla())
    expect(villa.value?.id).toBe('1')
    clearStoredVilla()
    expect(villa.value).toBeNull()
  })

  it('choosing null deletes villa from IndexedDB', () => {
    mockUsePropertiesQuery.mockReturnValue(makeQuery())
    const { chooseVilla } = useVilla()
    chooseVilla(makeVilla())
    chooseVilla(null)
    expect(mockDel).toHaveBeenCalledWith('last_villa')
  })

  it('inaccessible stored villa falls back to null when list loads', async () => {
    const data = ref<Property[] | undefined>(undefined)
    mockUsePropertiesQuery.mockReturnValue(makeQuery(data))

    initStoredVilla(makeVilla({ id: '99', name: 'Old Villa' }))
    const { villa } = useVilla()

    expect(villa.value?.id).toBe('99')

    data.value = [makeVilla({ id: '1', name: 'New Villa' })]
    await nextTick()

    expect(villa.value).toBeNull()
    expect(mockDel).toHaveBeenCalledWith('last_villa')
  })

  it('accessible stored villa is kept when list loads', async () => {
    const data = ref<Property[] | undefined>(undefined)
    mockUsePropertiesQuery.mockReturnValue(makeQuery(data))

    initStoredVilla(makeVilla({ id: '1' }))
    const { villa } = useVilla()

    data.value = [makeVilla({ id: '1' }), makeVilla({ id: '2', name: 'Villa B' })]
    await nextTick()

    expect(villa.value?.id).toBe('1')
    expect(mockDel).not.toHaveBeenCalled()
  })
})
