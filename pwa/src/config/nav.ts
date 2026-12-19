import type { Router } from 'vue-router'
import type { Role } from '@/domains/identity/types/user'

export type NavItem = {
  routeName: string
  labelKey: string
  icon: string
  roles: Role[]
}

const ALL_NAV_ITEMS: NavItem[] = [
  {
    routeName: 'today',
    labelKey: 'nav.today',
    icon: 'sym_r_today',
    roles: ['superuser', 'manager', 'staff'],
  },
  {
    routeName: 'overview',
    labelKey: 'nav.overview',
    icon: 'sym_r_home',
    roles: ['owner'],
  },
  {
    routeName: 'calendar',
    labelKey: 'nav.calendar',
    icon: 'sym_r_calendar_month',
    roles: ['superuser', 'manager', 'owner'],
  },
  {
    routeName: 'costs',
    labelKey: 'nav.costs',
    icon: 'sym_r_receipt_long',
    roles: ['superuser', 'manager', 'owner'],
  },
  {
    routeName: 'money',
    labelKey: 'nav.money',
    icon: 'sym_r_payments',
    roles: ['superuser', 'manager'],
  },
  {
    routeName: 'statements',
    labelKey: 'nav.statements',
    icon: 'sym_r_description',
    roles: ['owner'],
  },
  {
    routeName: 'more',
    labelKey: 'nav.more',
    icon: 'sym_r_more_horiz',
    roles: ['superuser', 'manager'],
  },
]

export function navItemsForRole(role: Role, router: Router): NavItem[] {
  return ALL_NAV_ITEMS.filter(
    (item) => item.roles.includes(role) && router.hasRoute(item.routeName),
  )
}
