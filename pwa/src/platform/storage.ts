import { get, set, del } from 'idb-keyval'
import type { User } from '@/domains/identity/types/user'
import type { Property } from '@/domains/property/types/property'

const TOKEN_KEY = 'token'
const USER_KEY = 'last_user'
const VILLA_KEY = 'last_villa'

function plain<T>(value: T): T {
  return JSON.parse(JSON.stringify(value)) as T
}

export async function getToken(): Promise<string | undefined> {
  return get<string>(TOKEN_KEY)
}

export async function setToken(token: string): Promise<void> {
  await set(TOKEN_KEY, token)
}

export async function getUser(): Promise<User | undefined> {
  return get<User>(USER_KEY)
}

export async function setUser(user: User): Promise<void> {
  await set(USER_KEY, plain(user))
}

export async function getVilla(): Promise<Property | undefined> {
  return get<Property>(VILLA_KEY)
}

export async function setVilla(villa: Property): Promise<void> {
  await set(VILLA_KEY, plain(villa))
}

export async function clearVilla(): Promise<void> {
  await del(VILLA_KEY)
}

export async function clearSession(): Promise<void> {
  await Promise.all([del(TOKEN_KEY), del(USER_KEY), del(VILLA_KEY)])
}
