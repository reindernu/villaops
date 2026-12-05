import type { Router } from 'vue-router'
import { useIdentityStore } from '@/domains/identity/store'

export function homeForRole(role: string | null | undefined): string {
  return role === 'owner' ? '/overview' : '/today'
}

export function registerGuards(router: Router): void {
  router.beforeEach((to) => {
    const identity = useIdentityStore()
    const hasToken = !!identity.token

    if (!hasToken) {
      if (to.path !== '/login') return '/login'
      return true
    }

    if (to.path === '/login') {
      return homeForRole(identity.user?.role)
    }

    if (to.path === '/today' || to.path === '/overview') {
      const correctHome = homeForRole(identity.user?.role)
      if (to.path !== correctHome) return correctHome
    }

    return true
  })
}
