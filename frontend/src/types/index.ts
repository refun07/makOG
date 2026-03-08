export type DashboardMetric = {
  mrr: number
  active_subscriptions: number
  failed_payments: number
  due_invoices: number
  collected_revenue: number
  churned_subscriptions: number
}

export type PaginatedResponse<T> = {
  data: T[]
  links?: Array<{ url: string | null; label: string; active: boolean }>
  meta?: {
    current_page: number
    per_page: number
    total: number
  }
}
