import type { RouteRecordRaw } from 'vue-router'
import identityRoutes from '@/domains/identity/routes'
import bookingRoutes from '@/domains/booking/routes'

const routes: RouteRecordRaw[] = [
  ...identityRoutes,
  ...bookingRoutes,
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    children: [
      { name: 'today', path: 'today', component: () => import('@/pages/TodayPage.vue') },
      { name: 'overview', path: 'overview', component: () => import('@/pages/OverviewPage.vue') },
    ],
  },
  {
    path: '/:catchAll(.*)*',
    component: () => import('@/pages/ErrorNotFound.vue'),
  },
]

export default routes
