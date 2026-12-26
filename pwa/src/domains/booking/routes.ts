import type { RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
  {
    path: '/finances',
    component: () => import('@/layouts/MainLayout.vue'),
    children: [
      {
        name: 'finances-import',
        path: 'import',
        component: () => import('@/domains/booking/pages/StatementImportPage.vue'),
      },
    ],
  },
]

export default routes
