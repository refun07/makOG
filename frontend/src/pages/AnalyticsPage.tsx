import { useQuery } from '@tanstack/react-query'
import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { TableCard } from '../components/ui/TableCard'
import { useAuth } from '../context/AuthContext'
import { api } from '../lib/api'

const colors = ['#0f766e', '#f59e0b', '#2563eb', '#dc2626', '#7c3aed']

export function AnalyticsPage() {
  const { activeOrganizationId } = useAuth()
  const analyticsQuery = useQuery({
    queryKey: ['analytics-page', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/analytics')).data,
  })

  if (analyticsQuery.isLoading) return <LoadingState />

  const breakdown = analyticsQuery.data?.invoice_breakdown ?? []

  return (
    <div>
      <PageHeader title="Analytics" subtitle="Invoice status distribution and revenue trend analysis." />

      <div className="grid gap-4 md:grid-cols-2">
        <div className="rounded-2xl border border-[var(--border)] bg-white p-4">
          <h2 className="mb-3 text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Invoice Breakdown</h2>
          <div className="h-72">
            <ResponsiveContainer>
              <PieChart>
                <Pie data={breakdown} dataKey="total" nameKey="status" cx="50%" cy="50%" outerRadius={100}>
                  {breakdown.map((entry: any, index: number) => (
                    <Cell key={`${entry.status}-${index}`} fill={colors[index % colors.length]} />
                  ))}
                </Pie>
                <Tooltip />
              </PieChart>
            </ResponsiveContainer>
          </div>
        </div>

        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Total</th>
              </tr>
            </thead>
            <tbody>
              {breakdown.map((row: any) => (
                <tr key={row.status} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-medium">{row.status}</td>
                  <td className="px-4 py-3">{row.total}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      </div>
    </div>
  )
}
