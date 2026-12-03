export interface User {
  id: string
  name: string
  email: string
  role: string
  account: {
    id: string
    name: string
  }
}
