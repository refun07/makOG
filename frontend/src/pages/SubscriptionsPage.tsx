import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useMemo, useState } from 'react'
import type { FormEvent } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate } from '../lib/format'

export function SubscriptionsPage() {
  const queryClient = useQueryClient()
  const [customerId, setCustomerId] = useState('')
  const [planId, setPlanId] = useState('')

  const customersQuery = useQuery({
    queryKey: ['customers-for-subscription'],
    queryFn: async () => (await api.get('/dashboard/customers')).data.data,
  })

  const plansQuery = useQuery({
    queryKey: ['plans-for-subscription'],
    queryFn: async () => (await api.get('/dashboard/plans')).data.data,
  })

  const subscriptionsQuery = useQuery({
    queryKey: ['subscriptions'],
    queryFn: async () => (await api.get('/dashboard/subscriptions')).data.data,
  })

  const createMutation = useMutation({
    mutationFn: async () =>
      api.post('/dashboard/subscriptions', {
        customer_id: Number(customerId),
        plan_id: Number(planId),
        create_invoice_now: true,
        due_in_days: 0,
      }),
    onSuccess: () => {
      setCustomerId('')
      setPlanId('')
      queryClient.invalidateQueries({ queryKey: ['subscriptions'] })
      queryClient.invalidateQueries({ queryKey: ['invoices'] })
      queryClient.invalidateQueries({ queryKey: ['payment-links'] })
    },
  })

  const canSubmit = useMemo(() => Boolean(customerId && planId), [customerId, planId])

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!canSubmit) return
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="Subscriptions" subtitle="Track lifecycle states: trialing, active, past_due, unpaid, canceled, expired." />

      <form onSubmit={handleSubmit} className="mb-6 grid gap-3 rounded-2xl border border-[var(--border)] bg-white p-4 md:grid-cols-3">
        <select className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={customerId} onChange={(event) => setCustomerId(event.target.value)} required>
          <option value="">Select customer</option>
          {customersQuery.data?.map((customer: any) => (
            <option value={customer.id} key={customer.id}>
              {customer.name}
            </option>
          ))}
        </select>
        <select className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={planId} onChange={(event) => setPlanId(event.target.value)} required>
          <option value="">Select plan</option>
          {plansQuery.data?.map((plan: any) => (
            <option value={plan.id} key={plan.id}>
              {plan.name}
            </option>
          ))}
        </select>
        <button type="submit" disabled={!canSubmit || createMutation.isPending} className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600 disabled:opacity-50">
          {createMutation.isPending ? 'Creating...' : 'Create Subscription'}
        </button>
      </form>

      {subscriptionsQuery.isLoading ? <LoadingState /> : null}
      {!subscriptionsQuery.isLoading && subscriptionsQuery.data?.length === 0 ? <EmptyState message="No subscriptions yet." /> : null}

      {subscriptionsQuery.data?.length ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">ID</th>
                <th className="px-4 py-3">Customer</th>
                <th className="px-4 py-3">Plan</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Current Period End</th>
              </tr>
            </thead>
            <tbody>
              {subscriptionsQuery.data.map((subscription: any) => (
                <tr key={subscription.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-mono text-xs">{subscription.id}</td>
                  <td className="px-4 py-3">{subscription.customer?.name ?? '—'}</td>
                  <td className="px-4 py-3">{subscription.plan?.name ?? '—'}</td>
                  <td className="px-4 py-3"><StatusBadge status={subscription.status} /></td>
                  <td className="px-4 py-3">{formatDate(subscription.current_period_end)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
