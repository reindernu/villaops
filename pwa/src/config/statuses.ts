export type StatusConfig = {
  label: string
  icon: string
  colorKey: string
}

export const statuses: Record<string, StatusConfig> = {
  requested: { label: 'status.requested', icon: 'sym_r_pending', colorKey: 'status-requested' },
  reserved: {
    label: 'status.reserved',
    icon: 'sym_r_event_available',
    colorKey: 'status-reserved',
  },
  booked: { label: 'status.booked', icon: 'sym_r_check_circle', colorKey: 'status-booked' },
  closed: { label: 'status.closed', icon: 'sym_r_lock', colorKey: 'status-closed' },
  unassigned: { label: 'status.unassigned', icon: 'sym_r_warning', colorKey: 'status-unassigned' },
}
