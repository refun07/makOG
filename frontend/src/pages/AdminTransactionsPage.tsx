import { useQuery } from '@tanstack/react-query'
import { Fragment, useMemo, useState } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatCard } from '../components/ui/StatCard'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate, formatMoney } from '../lib/format'

type TransactionItem = {
  id: number
  transaction_reference: string
  gateway_reference: string | null
  status: string
  gateway_name: string
  idempotency_key: string | null
  amount: string
  currency: string
  platform_fee: string
  gateway_fee: string
  net_amount: string
  created_at: string
  finalized_at: string | null
  paid_at: string | null
  failed_at: string | null
  callbacks_count: number
  ipn_count?: number
  fee_rates?: {
    platform_fee_percent?: number | null
    gateway_fee_percent?: number | null
    gateway_fee_source?: string | null
  } | null
  latest_callback?: {
    callback_type?: string | null
    external_event_id?: string | null
    is_verified?: boolean | null
    processing_status?: string | null
    error_message?: string | null
    processed_at?: string | null
    created_at?: string | null
  } | null
  latest_ipn_log?: {
    verification_status?: string | null
    received_at?: string | null
    processed_at?: string | null
  } | null
  organization?: { id: number; name: string; slug?: string } | null
  customer?: { name: string; email: string | null; phone?: string | null } | null
  invoice?: { id: number; invoice_number: string; status: string; due_at?: string | null } | null
  subscription?: { id: number; status: string; current_period_end?: string | null } | null
  payment_link?: { id: number; token: string; type: string; status: string } | null
  checkout_session?: { id: number; status: string; gateway_session_id?: string | null } | null
  ledger_entry?: { settlement_status: string; available_on?: string | null; settled_at?: string | null } | null
}

type MerchantItem = {
  id: number
  name: string
}

const toNumber = (value: string | number | null | undefined) => {
  if (value === null || value === undefined) return 0
  if (typeof value === 'number') return Number.isFinite(value) ? value : 0
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

export function AdminTransactionsPage() {
  const [status, setStatus] = useState('')
  const [search, setSearch] = useState('')
  const [organizationId, setOrganizationId] = useState('')
  const [fromDate, setFromDate] = useState('')
  const [toDate, setToDate] = useState('')
  const [expandedTransactionId, setExpandedTransactionId] = useState<number | null>(null)

  const merchantsQuery = useQuery({
    queryKey: ['admin-merchants-compact'],
    queryFn: async (): Promise<{ data: MerchantItem[] }> =>
      (await api.get('/dashboard/admin/merchants', { params: { per_page: 100 } })).data,
  })

  const transactionsQuery = useQuery({
    queryKey: ['admin-transactions', status, search, organizationId, fromDate, toDate],
    queryFn: async (): Promise<{ data: TransactionItem[]; meta?: { total?: number } }> =>
      (
        await api.get('/dashboard/admin/transactions', {
          params: {
            status: status || undefined,
            search: search || undefined,
            organization_id: organizationId || undefined,
            from: fromDate || undefined,
            to: toDate || undefined,
          },
        })
      ).data,
  })

  const transactions = useMemo(() => transactionsQuery.data?.data ?? [], [transactionsQuery.data?.data])

  const summary = useMemo(() => {
    const totals = transactions.reduce(
      (acc, transaction) => {
        const gross = toNumber(transaction.amount)
        const net = toNumber(transaction.net_amount)

        acc.gross += gross
        acc.net += net
        acc.platformFees += toNumber(transaction.platform_fee)
        acc.gatewayFees += toNumber(transaction.gateway_fee)

        if (transaction.status === 'succeeded') {
          acc.succeededCount += 1
        }
        if (transaction.status === 'failed') {
          acc.failedCount += 1
        }
        if ((transaction.ledger_entry?.settlement_status ?? 'pending') === 'pending') {
          acc.pendingSettlementCount += 1
        }

        return acc
      },
      {
        gross: 0,
        net: 0,
        platformFees: 0,
        gatewayFees: 0,
        succeededCount: 0,
        failedCount: 0,
        pendingSettlementCount: 0,
      },
    )

    return totals
  }, [transactions])

  return (
    <div>
      <PageHeader
        title="Admin Transactions"
        subtitle="Cross-merchant ledger view with payment lifecycle, callback/IPN diagnostics, and settlement traceability."
      />

      <p className="mb-2 text-xs font-medium uppercase tracking-[0.12em] text-slate-500">Filtered Totals</p>
      <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Rows" value={transactions.length} />
        <StatCard label="Succeeded" value={summary.succeededCount} />
        <StatCard label="Failed" value={summary.failedCount} />
        <StatCard label="Gross" value={formatMoney(summary.gross)} />
        <StatCard label="Platform Fee" value={formatMoney(summary.platformFees)} />
        <StatCard label="Transaction Fee" value={formatMoney(summary.gatewayFees)} />
        <StatCard label="Net" value={formatMoney(summary.net)} />
        <StatCard label="Pending Settlements" value={summary.pendingSettlementCount} />
      </div>

      <div className="mb-4 grid gap-3 md:grid-cols-5">
        <input
          className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
          placeholder="Search by transaction/gateway reference"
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
        <select className="rounded-xl border border-slate-300 px-3 py-2 text-sm" value={organizationId} onChange={(event) => setOrganizationId(event.target.value)}>
          <option value="">All merchants</option>
          {merchantsQuery.data?.data.map((merchant) => (
            <option key={merchant.id} value={merchant.id}>
              {merchant.name}
            </option>
          ))}
        </select>
        <input
          className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
          type="date"
          value={fromDate}
          onChange={(event) => setFromDate(event.target.value)}
        />
        <input
          className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
          type="date"
          value={toDate}
          onChange={(event) => setToDate(event.target.value)}
        />
      </div>

      {transactionsQuery.isLoading ? <LoadingState /> : null}
      {!transactionsQuery.isLoading && transactions.length === 0 ? <EmptyState message="No transactions found for this filter." /> : null}

      {transactions.length > 0 ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Reference</th>
                <th className="px-4 py-3">Merchant</th>
                <th className="px-4 py-3">Customer / Invoice</th>
                <th className="px-4 py-3">Payment</th>
                <th className="px-4 py-3">Fees</th>
                <th className="px-4 py-3">Callback + IPN</th>
                <th className="px-4 py-3">Settlement</th>
                <th className="px-4 py-3">Timeline</th>
                <th className="px-4 py-3 text-right">Details</th>
              </tr>
            </thead>
            <tbody>
              {transactions.map((transaction) => {
                const isExpanded = expandedTransactionId === transaction.id
                const settlementStatus = transaction.ledger_entry?.settlement_status ?? 'pending'

                return (
                  <Fragment key={transaction.id}>
                    <tr className="border-t border-slate-100 align-top">
                      <td className="px-4 py-3">
                        <p className="font-mono text-xs text-slate-900">{transaction.transaction_reference}</p>
                        <p className="mt-1 text-[11px] text-slate-500">{transaction.gateway_name}</p>
                        <p className="text-[11px] text-slate-500">{transaction.gateway_reference || 'No gateway reference'}</p>
                      </td>
                      <td className="px-4 py-3">
                        <p className="font-medium text-slate-900">{transaction.organization?.name ?? '—'}</p>
                        <p className="text-xs text-slate-500">{transaction.organization?.slug ?? 'No slug'}</p>
                      </td>
                      <td className="px-4 py-3">
                        <p className="font-medium text-slate-900">{transaction.customer?.name ?? '—'}</p>
                        <p className="text-xs text-slate-500">{transaction.customer?.email ?? 'No email'}</p>
                        <p className="text-xs text-slate-500">{transaction.invoice?.invoice_number ?? 'No invoice'}</p>
                      </td>
                      <td className="px-4 py-3">
                        <StatusBadge status={transaction.status} />
                        <p className="mt-2 font-semibold text-slate-900">{formatMoney(toNumber(transaction.amount), transaction.currency)}</p>
                        <p className="text-xs text-slate-500">Net: {formatMoney(toNumber(transaction.net_amount), transaction.currency)}</p>
                      </td>
                      <td className="px-4 py-3 text-xs text-slate-700">
                        <p>Platform: {formatMoney(toNumber(transaction.platform_fee), transaction.currency)}</p>
                        <p>Gateway: {formatMoney(toNumber(transaction.gateway_fee), transaction.currency)}</p>
                        <p className="mt-1 text-[11px] text-slate-500">Source: {transaction.fee_rates?.gateway_fee_source ?? '—'}</p>
                        <p className="text-[11px] text-slate-500">Rates: P {transaction.fee_rates?.platform_fee_percent ?? '—'}% / G {transaction.fee_rates?.gateway_fee_percent ?? '—'}%</p>
                      </td>
                      <td className="px-4 py-3 text-xs text-slate-700">
                        <p>Callbacks: {transaction.callbacks_count ?? 0}</p>
                        <p>IPN logs: {transaction.ipn_count ?? 0}</p>
                        <p className="mt-1 text-[11px] text-slate-500">
                          Last callback: {transaction.latest_callback?.callback_type ?? '—'} ({transaction.latest_callback?.processing_status ?? 'n/a'})
                        </p>
                        <p className="text-[11px] text-slate-500">
                          Last IPN: {transaction.latest_ipn_log?.verification_status ?? '—'}
                        </p>
                      </td>
                      <td className="px-4 py-3">
                        <StatusBadge status={settlementStatus} />
                        <p className="mt-1 text-xs text-slate-500">Available: {formatDate(transaction.ledger_entry?.available_on)}</p>
                        <p className="text-xs text-slate-500">Settled: {formatDate(transaction.ledger_entry?.settled_at)}</p>
                      </td>
                      <td className="px-4 py-3 text-xs text-slate-700">
                        <p>Created: {formatDate(transaction.created_at)}</p>
                        <p>Finalized: {formatDate(transaction.finalized_at)}</p>
                        <p>Paid: {formatDate(transaction.paid_at)}</p>
                        <p>Failed: {formatDate(transaction.failed_at)}</p>
                      </td>
                      <td className="px-4 py-3 text-right">
                        <button
                          type="button"
                          className="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                          onClick={() => setExpandedTransactionId(isExpanded ? null : transaction.id)}
                        >
                          {isExpanded ? 'Hide' : 'View'}
                        </button>
                      </td>
                    </tr>
                    {isExpanded ? (
                      <tr className="border-t border-slate-100 bg-slate-50/60">
                        <td colSpan={9} className="px-4 py-4">
                          <div className="grid gap-3 md:grid-cols-3">
                            <div className="rounded-xl border border-slate-200 bg-white p-3">
                              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Checkout Context</p>
                              <p className="mt-2 text-xs text-slate-700">Invoice: {transaction.invoice?.id ?? '—'} ({transaction.invoice?.status ?? 'n/a'})</p>
                              <p className="text-xs text-slate-700">Subscription: {transaction.subscription?.id ?? '—'} ({transaction.subscription?.status ?? 'n/a'})</p>
                              <p className="text-xs text-slate-700">Payment Link: {transaction.payment_link?.id ?? '—'} ({transaction.payment_link?.status ?? 'n/a'})</p>
                              <p className="text-xs text-slate-700">Checkout Session: {transaction.checkout_session?.id ?? '—'} ({transaction.checkout_session?.status ?? 'n/a'})</p>
                            </div>
                            <div className="rounded-xl border border-slate-200 bg-white p-3">
                              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Callback Diagnostics</p>
                              <p className="mt-2 text-xs text-slate-700">External event: {transaction.latest_callback?.external_event_id ?? '—'}</p>
                              <p className="text-xs text-slate-700">Verified: {transaction.latest_callback?.is_verified ? 'yes' : 'no'}</p>
                              <p className="text-xs text-slate-700">Processed: {formatDate(transaction.latest_callback?.processed_at)}</p>
                              <p className="text-xs text-slate-700">Callback error: {transaction.latest_callback?.error_message ?? 'none'}</p>
                              <p className="mt-2 text-xs text-slate-700">IPN received: {formatDate(transaction.latest_ipn_log?.received_at)}</p>
                              <p className="text-xs text-slate-700">IPN processed: {formatDate(transaction.latest_ipn_log?.processed_at)}</p>
                            </div>
                            <div className="rounded-xl border border-slate-200 bg-white p-3">
                              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Traceability</p>
                              <p className="mt-2 break-all font-mono text-[11px] text-slate-700">Idempotency: {transaction.idempotency_key ?? '—'}</p>
                              <p className="break-all font-mono text-[11px] text-slate-700">Gateway ref: {transaction.gateway_reference ?? '—'}</p>
                              <p className="break-all font-mono text-[11px] text-slate-700">Tx ref: {transaction.transaction_reference}</p>
                              <p className="mt-2 text-xs text-slate-700">Invoice due: {formatDate(transaction.invoice?.due_at)}</p>
                              <p className="text-xs text-slate-700">Current period end: {formatDate(transaction.subscription?.current_period_end)}</p>
                            </div>
                          </div>
                        </td>
                      </tr>
                    ) : null}
                  </Fragment>
                )
              })}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
