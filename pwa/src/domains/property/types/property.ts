export type PropertyAccess = 'manage' | 'work' | 'view'

export interface Property {
  id: string
  name: string
  currency: string
  timezone: string
  access: PropertyAccess
}
