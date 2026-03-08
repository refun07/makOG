import { useQuery } from '@tanstack/react-query'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatCard } from '../components/ui/StatCard'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate, formatMoney } from '../lib/format'

export function BalancesPage() {
  const balanceQuery = useQuery({
    queryKey: ['balances'],
    queryFn: async () => (await api.get('/dashboard/balances')).data,
  })

  if (balanceQuery.isLoading) return <LoadingState />

  const summary = balanceQuery.data?.summary
  const settlements = balanceQuery.data?.settlements ?? []

  return (
    <div>
      <PageHeader title="Balances & Settlements" subtitle="Gross collections, fees, net balance, and settlement states." />

      <div className="grid gap-3 md:grid-cols-4">
        <StatCard label="Gross Collected" value={formatMoney(summary?.gross_collected ?? 0)} />
        <StatCard label="Platform Fee" value={formatMoney(summary?.platform_fee ?? 0)} />
        <StatCard label="Gateway Fee" value={formatMoney(summary?.gateway_fee ?? 0)} />
        <StatCard label="Net Merchant Balance" value={formatMoney(summary?.net_balance ?? 0)} />
      </div>

      <div className="mt-6">
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Settlement Ref</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Gross</th>
                <th className="px-4 py-3">Net</th>
                <th className="px-4 py-3">Settled At</th>
              </tr>
            </thead>
            <tbody>
              {settlements.map((settlement: any) => (
                <tr key={settlement.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-mono text-xs">{settlement.settlement_reference}</td>
                  <td className="px-4 py-3"><StatusBadge status={settlement.status} /></td>
                  <td className="px-4 py-3">{formatMoney(Number(settlement.gross_amount ?? 0))}</td>
                  <td className="px-4 py-3">{formatMoney(Number(settlement.net_amount ?? 0))}</td>
                  <td className="px-4 py-3">{formatDate(settlement.settled_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      </div>
    </div>
  )
}
