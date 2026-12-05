export type Role = 'superuser' | 'manager' | 'staff' | 'owner'

export interface User {
  id: string
  name: string
  email: string
  role: Role
  account: {
    id: string
    name: string
  }
}
