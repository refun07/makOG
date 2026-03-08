import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatMoney } from '../lib/format'

export function PlansPage() {
  const queryClient = useQueryClient()
  const [name, setName] = useState('Starter')
  const [code, setCode] = useState('STARTER')
  const [price, setPrice] = useState('499')
  const [trialDays, setTrialDays] = useState('7')

  const plansQuery = useQuery({
    queryKey: ['plans'],
    queryFn: async () => {
      const response = await api.get('/dashboard/plans')
      return response.data.data
    },
  })

  const createMutation = useMutation({
    mutationFn: async () =>
      api.post('/dashboard/plans', {
        name,
        code,
        price: Number(price),
        trial_days: Number(trialDays),
        grace_period_days: 3,
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['plans'] })
    },
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="Plans" subtitle="Manage monthly BDT pricing plans and trial settings." />

      <form onSubmit={handleSubmit} className="mb-6 grid gap-3 rounded-2xl border border-[var(--border)] bg-white p-4 md:grid-cols-5">
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={name} onChange={(event) => setName(event.target.value)} placeholder="Plan name" required />
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={code} onChange={(event) => setCode(event.target.value)} placeholder="Code" required />
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={price} onChange={(event) => setPrice(event.target.value)} placeholder="Amount BDT" required />
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={trialDays} onChange={(event) => setTrialDays(event.target.value)} placeholder="Trial days" />
        <button className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600" type="submit" disabled={createMutation.isPending}>
          {createMutation.isPending ? 'Saving...' : 'Create Plan'}
        </button>
      </form>

      {plansQuery.isLoading ? <LoadingState /> : null}
      {!plansQuery.isLoading && plansQuery.data?.length === 0 ? <EmptyState message="No plans yet." /> : null}

      {plansQuery.data?.length ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Plan</th>
                <th className="px-4 py-3">Code</th>
                <th className="px-4 py-3">Price</th>
                <th className="px-4 py-3">Trial</th>
              </tr>
            </thead>
            <tbody>
              {plansQuery.data.map((plan: any) => (
                <tr key={plan.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-medium">{plan.name}</td>
                  <td className="px-4 py-3">{plan.code}</td>
                  <td className="px-4 py-3">{formatMoney(Number(plan.prices?.[0]?.amount ?? 0), plan.prices?.[0]?.currency ?? 'BDT')}</td>
                  <td className="px-4 py-3">{plan.trial_days} days</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
