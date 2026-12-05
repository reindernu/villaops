import { useQuery } from '@tanstack/vue-query'
import { getProperties } from './api'

export function usePropertiesQuery() {
  return useQuery({
    queryKey: ['properties'],
    queryFn: getProperties,
  })
}
