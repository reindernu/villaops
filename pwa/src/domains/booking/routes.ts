import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
  {
    path: '/money',
    component: () => import('@/layouts/MainLayout.vue'),
    children: [
      {
        path: 'import',
        component: () => import('@/domains/booking/pages/StatementImportPage.vue'),
      },
    ],
  },
]

export default routes
