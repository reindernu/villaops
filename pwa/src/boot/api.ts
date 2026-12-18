import { defineBoot } from '#q-app'
import { VueQueryPlugin, QueryClient } from '@tanstack/vue-query'
import type { Router } from 'vue-router'
import { getToken } from '@/platform/storage'

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: { retry: false, staleTime: 5 * 60 * 1000 },
  },
})

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    public readonly type: string,
    public readonly title: string,
    public readonly detail: string,
    public readonly errors?: Record<string, string[]>,
  ) {
    super(title)
  }
}

interface RequestOptions extends Omit<RequestInit, 'headers'> {
  headers?: Record<string, string>
}

let _router: Router | null = null

export async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const token = await getToken()

  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...options.headers,
  }
  if (token !== undefined) {
    headers['Authorization'] = `Bearer ${token}`
  }
  if (options.body !== undefined && !(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json'
  }

  // eslint-disable-next-line no-restricted-syntax -- boot/api is the only permitted fetch boundary
  const response = await fetch(`/api/v1${path}`, {
    ...options,
    signal: options.signal ?? AbortSignal.timeout(10_000),
    headers,
  })

  if (response.status === 401) {
    const { useIdentityStore } = await import('@/domains/identity/store')
    const { clearStoredVilla } = await import('@/composables/useVilla')
    const identityStore = useIdentityStore()
    await identityStore.clearSession()
    clearStoredVilla()
    queryClient.clear()
    void _router?.push('/login')
    throw new ApiError(401, 'unauthorized', 'Unauthorized', 'Session expired.')
  }

  if (response.status === 204) {
    return undefined as T
  }

  if (!response.ok) {
    const body = (await response.json()) as {
      type?: string
      title?: string
      detail?: string
      errors?: Record<string, string[]>
    }
    throw new ApiError(
      response.status,
      body.type ?? '',
      body.title ?? 'Error',
      body.detail ?? '',
      body.errors,
    )
  }

  const json = (await response.json()) as { data: T }
  return json.data
}

export default defineBoot(({ app, router }) => {
  _router = router
  app.use(VueQueryPlugin, { queryClient })
})
