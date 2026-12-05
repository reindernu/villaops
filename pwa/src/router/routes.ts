import type { RouteRecordRaw } from 'vue-router'
import identityRoutes from '@/domains/identity/routes'

const routes: RouteRecordRaw[] = [
  ...identityRoutes,
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    children: [
      { path: 'today', component: () => import('@/pages/TodayPage.vue') },
      { path: 'overview', component: () => import('@/pages/OverviewPage.vue') },
    ],
  },
  {
    path: '/:catchAll(.*)*',
    component: () => import('@/pages/ErrorNotFound.vue'),
  },
]

export default routes
