import { useQuery } from '@tanstack/vue-query'
import { getMe } from './api'

export function useMe() {
  return useQuery({
    queryKey: ['me'],
    queryFn: getMe,
  })
}
