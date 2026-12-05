import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { User } from './types/user'
import { setToken, setUser, clearSession as clearStoredSession } from '@/platform/storage'

export const useIdentityStore = defineStore('identity', () => {
  const token = ref<string | null>(null)
  const user = ref<User | null>(null)
  const loaded = ref(false)

  async function setSession(newToken: string, newUser: User): Promise<void> {
    token.value = newToken
    user.value = newUser
    await Promise.all([setToken(newToken), setUser(newUser)])
  }

  async function clearSession(): Promise<void> {
    token.value = null
    user.value = null
    await clearStoredSession()
  }

  function updateUser(newUser: User): void {
    user.value = newUser
    void setUser(newUser)
  }

  function setFromStorage(storedToken: string | undefined, storedUser: User | undefined): void {
    token.value = storedToken ?? null
    user.value = storedUser ?? null
    loaded.value = true
  }

  return { token, user, loaded, setSession, clearSession, updateUser, setFromStorage }
})
