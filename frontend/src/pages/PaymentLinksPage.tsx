import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate, formatMoney } from '../lib/format'

export function PaymentLinksPage() {
  const queryClient = useQueryClient()
  const [title, setTitle] = useState('One-time payment')
  const [amount, setAmount] = useState('1000')

  const linksQuery = useQuery({
    queryKey: ['payment-links'],
    queryFn: async () => (await api.get('/dashboard/payment-links')).data.data,
  })

  const createMutation = useMutation({
    mutationFn: async () => api.post('/dashboard/payment-links', { title, amount: Number(amount), currency: 'BDT' }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['payment-links'] })
    },
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="Payment Links" subtitle="Hosted links under our domain for one-time and renewal invoices." />

      <form onSubmit={handleSubmit} className="mb-6 grid gap-3 rounded-2xl border border-[var(--border)] bg-white p-4 md:grid-cols-3">
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={title} onChange={(event) => setTitle(event.target.value)} placeholder="Link title" required />
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={amount} onChange={(event) => setAmount(event.target.value)} placeholder="Amount" required />
        <button className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600" type="submit" disabled={createMutation.isPending}>
          {createMutation.isPending ? 'Creating...' : 'Create Link'}
        </button>
      </form>

      {linksQuery.isLoading ? <LoadingState /> : null}
      {!linksQuery.isLoading && linksQuery.data?.length === 0 ? <EmptyState message="No payment links yet." /> : null}

      {linksQuery.data?.length ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Title</th>
                <th className="px-4 py-3">Amount</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Checkout URL</th>
                <th className="px-4 py-3">Expires</th>
              </tr>
            </thead>
            <tbody>
              {linksQuery.data.map((link: any) => (
                <tr key={link.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-medium">{link.title}</td>
                  <td className="px-4 py-3">{formatMoney(Number(link.amount), link.currency)}</td>
                  <td className="px-4 py-3"><StatusBadge status={link.status} /></td>
                  <td className="px-4 py-3 text-xs"><a className="text-teal-700 underline" href={link.checkout_url} target="_blank" rel="noreferrer">Open</a></td>
                  <td className="px-4 py-3">{formatDate(link.expires_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
