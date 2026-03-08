import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate } from '../lib/format'

type TransactionItem = {
  id: number
  transaction_reference: string
  status: string
  amount: string
  currency: string
  platform_fee: string
  gateway_fee: string
  net_amount: string
  callbacks_count: number
  fee_rates?: { gateway_fee_source?: string } | null
  customer?: { name: string } | null
  invoice?: { invoice_number: string; status: string } | null
  ledger_entry?: { settlement_status: string } | null
  created_at: string
}

export function TransactionsPage() {
  const [status, setStatus] = useState('')
  const [search, setSearch] = useState('')

  const transactionsQuery = useQuery({
    queryKey: ['transactions', status, search],
    queryFn: async (): Promise<{ data: TransactionItem[] }> =>
      (
        await api.get('/dashboard/transactions', {
          params: {
            status: status || undefined,
            search: search || undefined,
          },
        })
      ).data,
  })

  const transactions = transactionsQuery.data?.data ?? []

  return (
    <div>
      <PageHeader title="Transactions" subtitle="Complete payment trail with fees, callback count, and settlement status." />

      <div className="mb-4 flex flex-wrap gap-3">
        <input
          className="w-full max-w-xs rounded-xl border border-slate-300 px-3 py-2 text-sm"
          placeholder="Search reference"
          value={search}
          onChange={(event) => setSearch(event.target.value)}
        />
        <select className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={status} onChange={(event) => setStatus(event.target.value)}>
          <option value="">All statuses</option>
          <option value="succeeded">succeeded</option>
          <option value="failed">failed</option>
          <option value="canceled">canceled</option>
          <option value="pending">pending</option>
          <option value="initiated">initiated</option>
        </select>
        <a href={`${import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api'}/dashboard/exports/transactions`} className="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
          Export CSV
        </a>
      </div>

      {transactionsQuery.isLoading ? <LoadingState /> : null}
      {!transactionsQuery.isLoading && transactions.length === 0 ? <EmptyState message="No transactions yet." /> : null}

      {transactions.length > 0 ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Reference</th>
                <th className="px-4 py-3">Customer / Invoice</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Gross</th>
                <th className="px-4 py-3">Fees</th>
                <th className="px-4 py-3">Net</th>
                <th className="px-4 py-3">Callbacks</th>
                <th className="px-4 py-3">Settlement</th>
                <th className="px-4 py-3">Created</th>
              </tr>
            </thead>
            <tbody>
              {transactions.map((transaction) => (
                <tr key={transaction.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-mono text-xs">{transaction.transaction_reference}</td>
                  <td className="px-4 py-3">
                    <p>{transaction.customer?.name ?? '—'}</p>
                    <p className="text-xs text-slate-500">{transaction.invoice?.invoice_number ?? 'No invoice'}</p>
                  </td>
                  <td className="px-4 py-3"><StatusBadge status={transaction.status} /></td>
                  <td className="px-4 py-3">{transaction.currency} {transaction.amount}</td>
                  <td className="px-4 py-3 text-xs">
                    <p>Platform: {transaction.platform_fee}</p>
                    <p>Gateway: {transaction.gateway_fee}</p>
                    <p className="text-[11px] text-slate-500">Source: {transaction.fee_rates?.gateway_fee_source ?? '—'}</p>
                  </td>
                  <td className="px-4 py-3 font-semibold">{transaction.net_amount}</td>
                  <td className="px-4 py-3">{transaction.callbacks_count}</td>
                  <td className="px-4 py-3"><StatusBadge status={transaction.ledger_entry?.settlement_status ?? 'pending'} /></td>
                  <td className="px-4 py-3">{formatDate(transaction.created_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
