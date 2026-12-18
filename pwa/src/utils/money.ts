export function formatMoney(minor: number, currency: string): string {
  const formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency })
  const { maximumFractionDigits = 0 } = formatter.resolvedOptions()
  const divisor = Math.pow(10, maximumFractionDigits)
  return formatter.format(minor / divisor)
}
