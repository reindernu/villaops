import { defineBoot } from '#q-app'
import { getToken, getUser, getVilla } from '@/platform/storage'
import { useIdentityStore } from '@/domains/identity/store'
import { initStoredVilla } from '@/composables/useVilla'

export default defineBoot(async ({ store }) => {
  const [token, user, villa] = await Promise.all([getToken(), getUser(), getVilla()])
  const identityStore = useIdentityStore(store)
  identityStore.setFromStorage(token, user)
  initStoredVilla(villa ?? null)
})
