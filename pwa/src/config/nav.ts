import type { Router } from 'vue-router'
import type { Role } from '@/domains/identity/types/user'

export type NavItem = {
  routeName: string
  labelKey: string
  icon: string
  roles: Role[]
  disabled?: boolean
}

const ALL_NAV_ITEMS: NavItem[] = [
  {
    routeName: 'today',
    labelKey: 'nav.today',
    icon: 'sym_r_today',
    roles: ['superuser', 'manager', 'staff'],
  },
  {
    routeName: 'home',
    labelKey: 'nav.home',
    icon: 'sym_r_home',
    roles: ['owner'],
  },
  {
    routeName: 'inbox',
    labelKey: 'nav.inbox',
    icon: 'sym_r_inbox',
    roles: ['superuser', 'manager'],
  },
  {
    routeName: 'calendar',
    labelKey: 'nav.calendar',
    icon: 'sym_r_calendar_month',
    roles: ['superuser', 'manager', 'staff', 'owner'],
  },
  {
    routeName: 'finances',
    labelKey: 'nav.finances',
    icon: 'sym_r_account_balance_wallet',
    roles: ['superuser', 'manager', 'owner'],
  },
  {
    routeName: 'tasks',
    labelKey: 'nav.tasks',
    icon: 'sym_r_checklist',
    roles: ['superuser', 'manager'],
  },
]

export function navItemsForRole(role: Role, router: Router): NavItem[] {
  return ALL_NAV_ITEMS.filter((item) => item.roles.includes(role)).map((item) => ({
    ...item,
    disabled: !router.hasRoute(item.routeName),
  }))
}
