export function formatMoney(value: number, currency = 'BDT') {
  return new Intl.NumberFormat('en-BD', { style: 'currency', currency }).format(value)
}

export function formatDate(value: string | null | undefined) {
  if (!value) return '—'
  return new Date(value).toLocaleString('en-BD')
}
