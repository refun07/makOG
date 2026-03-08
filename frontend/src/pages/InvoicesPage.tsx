import { useQuery } from '@tanstack/react-query'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate, formatMoney } from '../lib/format'

export function InvoicesPage() {
  const invoicesQuery = useQuery({
    queryKey: ['invoices'],
    queryFn: async () => (await api.get('/dashboard/invoices')).data.data,
  })

  return (
    <div>
      <PageHeader title="Invoices" subtitle="Historical invoice snapshots and due tracking." />

      <div className="mb-4 flex gap-3">
        <a href={`${import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api'}/dashboard/exports/invoices`} className="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
          Export CSV
        </a>
      </div>

      {invoicesQuery.isLoading ? <LoadingState /> : null}
      {!invoicesQuery.isLoading && invoicesQuery.data?.length === 0 ? <EmptyState message="No invoices yet." /> : null}

      {invoicesQuery.data?.length ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Invoice #</th>
                <th className="px-4 py-3">Customer</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Total</th>
                <th className="px-4 py-3">Due</th>
              </tr>
            </thead>
            <tbody>
              {invoicesQuery.data.map((invoice: any) => (
                <tr key={invoice.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-medium">{invoice.invoice_number}</td>
                  <td className="px-4 py-3">{invoice.customer?.name ?? '—'}</td>
                  <td className="px-4 py-3"><StatusBadge status={invoice.status} /></td>
                  <td className="px-4 py-3">{formatMoney(Number(invoice.total), invoice.currency)}</td>
                  <td className="px-4 py-3">{formatDate(invoice.due_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
