import { describe, it, expect } from 'vitest'
import { createRouter, createMemoryHistory } from 'vue-router'
import { navItemsForRole } from '@/config/nav'
import type { Role } from '@/domains/identity/types/user'

function makeRouter(existingRouteNames: string[] = []) {
  const routes = existingRouteNames.map((name) => ({
    path: `/${name}`,
    name,
    component: { template: '<div/>' },
  }))
  return createRouter({ history: createMemoryHistory(), routes })
}

function routeNames(role: Role, existing: string[] = []): string[] {
  return navItemsForRole(role, makeRouter(existing)).map((i) => i.routeName)
}

function disabledNames(role: Role, existing: string[] = []): string[] {
  return navItemsForRole(role, makeRouter(existing))
    .filter((i) => i.disabled)
    .map((i) => i.routeName)
}

describe('navItemsForRole — manager', () => {
  it('returns today, inbox, calendar, finances, tasks in order', () => {
    expect(routeNames('manager')).toEqual(['today', 'inbox', 'calendar', 'finances', 'tasks'])
  })

  it('marks all entries except today disabled when only today route exists', () => {
    expect(disabledNames('manager', ['today'])).toEqual(['inbox', 'calendar', 'finances', 'tasks'])
  })

  it('enables a route once it exists', () => {
    const items = navItemsForRole('manager', makeRouter(['today', 'finances']))
    const finItem = items.find((i) => i.routeName === 'finances')!
    expect(finItem.disabled).toBe(false)
  })
})

describe('navItemsForRole — superuser', () => {
  it('returns same entries as manager', () => {
    expect(routeNames('superuser')).toEqual(['today', 'inbox', 'calendar', 'finances', 'tasks'])
  })
})

describe('navItemsForRole — staff', () => {
  it('returns today and calendar in order', () => {
    expect(routeNames('staff')).toEqual(['today', 'calendar'])
  })

  it('marks calendar disabled when route does not exist', () => {
    expect(disabledNames('staff', ['today'])).toEqual(['calendar'])
  })

  it('does not include finances', () => {
    expect(routeNames('staff')).not.toContain('finances')
  })
})

describe('navItemsForRole — owner', () => {
  it('returns home, calendar, finances in order', () => {
    expect(routeNames('owner')).toEqual(['home', 'calendar', 'finances'])
  })

  it('marks calendar disabled when route does not exist', () => {
    expect(disabledNames('owner', ['home', 'finances'])).toEqual(['calendar'])
  })

  it('does not include today or inbox or tasks', () => {
    const names = routeNames('owner')
    expect(names).not.toContain('today')
    expect(names).not.toContain('inbox')
    expect(names).not.toContain('tasks')
  })
})
