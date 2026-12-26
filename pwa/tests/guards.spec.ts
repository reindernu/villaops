import { describe, it, expect, vi, beforeEach } from 'vitest'
import { createRouter, createMemoryHistory } from 'vue-router'

vi.mock('@/domains/identity/store', () => ({ useIdentityStore: vi.fn() }))
vi.mock('@/platform/storage', () => ({
  getToken: vi.fn(),
  getUser: vi.fn(),
  setToken: vi.fn(),
  setUser: vi.fn(),
  getVilla: vi.fn(),
  setVilla: vi.fn(),
  clearSession: vi.fn(),
}))

import { homeForRole, registerGuards } from '@/router/guards'
import { useIdentityStore } from '@/domains/identity/store'

const mockStore = vi.mocked(useIdentityStore)

function makeRouter() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/login', component: { template: '<div/>' } },
      { path: '/today', component: { template: '<div/>' } },
      { path: '/home', component: { template: '<div/>' } },
    ],
  })
  registerGuards(router)
  return router
}

describe('homeForRole', () => {
  it.each([
    ['superuser', '/today'],
    ['manager', '/today'],
    ['staff', '/today'],
    ['owner', '/home'],
    [null, '/today'],
    [undefined, '/today'],
  ])('returns correct home for role "%s"', (role, expected) => {
    expect(homeForRole(role)).toBe(expected)
  })
})

describe('route guards', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('redirects unauthenticated user to /login', async () => {
    mockStore.mockReturnValue({
      token: null,
      user: null,
    } as unknown as ReturnType<typeof useIdentityStore>)
    const router = makeRouter()
    await router.push('/today')
    expect(router.currentRoute.value.path).toBe('/login')
  })

  it('redirects logged-in user away from /login to own home', async () => {
    mockStore.mockReturnValue({
      token: 'tok',
      user: { role: 'manager' },
    } as unknown as ReturnType<typeof useIdentityStore>)
    const router = makeRouter()
    await router.push('/login')
    expect(router.currentRoute.value.path).toBe('/today')
  })

  it('redirects owner from /today to /home', async () => {
    mockStore.mockReturnValue({
      token: 'tok',
      user: { role: 'owner' },
    } as unknown as ReturnType<typeof useIdentityStore>)
    const router = makeRouter()
    await router.push('/today')
    expect(router.currentRoute.value.path).toBe('/home')
  })

  it('redirects manager from /home to /today', async () => {
    mockStore.mockReturnValue({
      token: 'tok',
      user: { role: 'manager' },
    } as unknown as ReturnType<typeof useIdentityStore>)
    const router = makeRouter()
    await router.push('/home')
    expect(router.currentRoute.value.path).toBe('/today')
  })

  it('redirects owner from /login to /home', async () => {
    mockStore.mockReturnValue({
      token: 'tok',
      user: { role: 'owner' },
    } as unknown as ReturnType<typeof useIdentityStore>)
    const router = makeRouter()
    await router.push('/login')
    expect(router.currentRoute.value.path).toBe('/home')
  })
})
