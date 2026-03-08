import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { api } from '../lib/api'

type GatewayAccount = {
  id: number
  gateway_name: string
  account_label: string
  mode: 'sandbox' | 'live'
  is_active: boolean
  config?: {
    supported_methods?: string[]
  }
  fees: {
    gateway_fee_percent: number
    settlement_delay_days: number
  }
}

function normalizeGatewayKey(value: string): string {
  return value
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9_-]+/g, '_')
    .replace(/_+/g, '_')
    .replace(/^[_-]+|[_-]+$/g, '')
}

export function AdminGatewayFeesPage() {
  const queryClient = useQueryClient()
  const [formState, setFormState] = useState<Record<number, { gatewayFeePercent: string; settlementDelayDays: string; supportedMethods: string; mode: 'sandbox' | 'live'; isActive: boolean }>>({})
  const [createError, setCreateError] = useState<string | null>(null)
  const [newGateway, setNewGateway] = useState({
    gateway_name: '',
    account_label: '',
    mode: 'sandbox' as 'sandbox' | 'live',
    gateway_fee_percent: '1.5',
    settlement_delay_days: '2',
    supported_methods: 'BKASH, NAGAD, VISA, MASTERCARD',
    is_active: true,
  })

  const gatewayQuery = useQuery({
    queryKey: ['admin-gateway-accounts'],
    queryFn: async (): Promise<{ data: GatewayAccount[] }> => (await api.get('/dashboard/admin/gateway-accounts')).data,
  })

  useEffect(() => {
    if (!gatewayQuery.data?.data) return

    const next: Record<number, { gatewayFeePercent: string; settlementDelayDays: string; supportedMethods: string; mode: 'sandbox' | 'live'; isActive: boolean }> = {}

    gatewayQuery.data.data.forEach((account) => {
      next[account.id] = {
        gatewayFeePercent: String(account.fees.gateway_fee_percent ?? 0),
        settlementDelayDays: String(account.fees.settlement_delay_days ?? 2),
        supportedMethods: (account.config?.supported_methods ?? []).join(', '),
        mode: account.mode,
        isActive: account.is_active,
      }
    })

    setFormState(next)
  }, [gatewayQuery.data?.data])

  const updateMutation = useMutation({
    mutationFn: async ({ accountId, payload }: { accountId: number; payload: any }) =>
      api.patch(`/dashboard/admin/gateway-accounts/${accountId}`, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-gateway-accounts'] }),
  })
  const createMutation = useMutation({
    mutationFn: async () =>
      api.post('/dashboard/admin/gateway-accounts', {
        gateway_name: normalizeGatewayKey(newGateway.gateway_name),
        account_label: newGateway.account_label.trim(),
        mode: newGateway.mode,
        is_active: newGateway.is_active,
        config: {
          supported_methods: newGateway.supported_methods
            .split(',')
            .map((item) => item.trim().toUpperCase())
            .filter(Boolean),
          fees: {
            gateway_fee_percent: Number(newGateway.gateway_fee_percent),
            settlement_delay_days: Number(newGateway.settlement_delay_days),
          },
        },
      }),
    onSuccess: () => {
      setNewGateway({
        gateway_name: '',
        account_label: '',
        mode: 'sandbox',
        gateway_fee_percent: '1.5',
        settlement_delay_days: '2',
        supported_methods: 'BKASH, NAGAD, VISA, MASTERCARD',
        is_active: true,
      })
      setCreateError(null)
      queryClient.invalidateQueries({ queryKey: ['admin-gateway-accounts'] })
    },
    onError: (error: any) => {
      const validation = error?.response?.data?.errors
      const firstError = validation
        ? Object.values(validation).flat().find((message) => typeof message === 'string')
        : null

      setCreateError((firstError as string | null) ?? error?.response?.data?.message ?? 'Unable to add aggregator.')
    },
  })

  if (gatewayQuery.isLoading) {
    return <LoadingState />
  }

  const accounts = gatewayQuery.data?.data ?? []
  const normalizedGatewayKey = normalizeGatewayKey(newGateway.gateway_name)

  return (
    <div>
      <PageHeader
        title="Gateway Fee Configuration"
        subtitle="Add and manage provider commissions, methods, and settlement timing per aggregator."
      />

      <div className="mb-4 rounded-2xl border border-[var(--border)] bg-white p-4">
        <h2 className="mb-3 text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Add Aggregator</h2>
        <div className="grid gap-3 md:grid-cols-3">
          <input
            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
            placeholder="Gateway name (e.g. Surjo Pay)"
            value={newGateway.gateway_name}
            onChange={(event) => {
              setCreateError(null)
              setNewGateway((previous) => ({ ...previous, gateway_name: event.target.value }))
            }}
          />
          <input
            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
            placeholder="Account label"
            value={newGateway.account_label}
            onChange={(event) => {
              setCreateError(null)
              setNewGateway((previous) => ({ ...previous, account_label: event.target.value }))
            }}
          />
          <select
            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
            value={newGateway.mode}
            onChange={(event) => setNewGateway((previous) => ({ ...previous, mode: event.target.value as 'sandbox' | 'live' }))}
          >
            <option value="sandbox">sandbox</option>
            <option value="live">live</option>
          </select>
          <input
            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
            placeholder="Gateway fee %"
            type="number"
            step="0.01"
            min="0"
            max="100"
            value={newGateway.gateway_fee_percent}
            onChange={(event) => setNewGateway((previous) => ({ ...previous, gateway_fee_percent: event.target.value }))}
          />
          <input
            className="rounded-xl border border-slate-300 px-3 py-2 text-sm"
            placeholder="Settlement delay days"
            type="number"
            min="0"
            max="30"
            value={newGateway.settlement_delay_days}
            onChange={(event) => setNewGateway((previous) => ({ ...previous, settlement_delay_days: event.target.value }))}
          />
          <label className="flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-700">
            <input
              type="checkbox"
              checked={newGateway.is_active}
              onChange={(event) => setNewGateway((previous) => ({ ...previous, is_active: event.target.checked }))}
            />
            Active gateway
          </label>
          <input
            className="rounded-xl border border-slate-300 px-3 py-2 text-sm md:col-span-3"
            placeholder="Supported methods (comma separated)"
            value={newGateway.supported_methods}
            onChange={(event) => setNewGateway((previous) => ({ ...previous, supported_methods: event.target.value }))}
          />
        </div>
        {newGateway.gateway_name.trim() ? (
          <p className="mt-2 text-xs text-slate-500">
            Gateway key: <code className="rounded bg-slate-100 px-1 py-0.5 font-mono">{normalizedGatewayKey || 'invalid'}</code>
          </p>
        ) : null}
        {createError ? (
          <p className="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">{createError}</p>
        ) : null}
        <div className="mt-3 flex justify-end">
          <button
            type="button"
            className="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
            disabled={createMutation.isPending || !normalizedGatewayKey || !newGateway.account_label.trim()}
            onClick={() => {
              setCreateError(null)
              createMutation.mutate()
            }}
          >
            {createMutation.isPending ? 'Adding...' : 'Add Aggregator'}
          </button>
        </div>
      </div>

      {accounts.length === 0 ? <EmptyState message="No gateway accounts configured." /> : null}

      <div className="space-y-4">
        {accounts.map((account) => {
          const row = formState[account.id] ?? {
            gatewayFeePercent: String(account.fees.gateway_fee_percent),
            settlementDelayDays: String(account.fees.settlement_delay_days),
            supportedMethods: (account.config?.supported_methods ?? []).join(', '),
            mode: account.mode,
            isActive: account.is_active,
          }

          return (
            <div key={account.id} className="rounded-2xl border border-[var(--border)] bg-white p-4">
              <div className="mb-3 flex items-center justify-between">
                <div>
                  <h2 className="text-lg font-semibold text-slate-900">{account.account_label}</h2>
                  <p className="text-sm text-slate-500">{account.gateway_name}</p>
                </div>
                <StatusBadge status={row.isActive ? 'active' : 'inactive'} />
              </div>

              <div className="grid gap-3 md:grid-cols-4">
                <label className="block">
                  <span className="mb-1 block text-xs uppercase tracking-wide text-slate-500">Mode</span>
                  <select
                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    value={row.mode}
                    onChange={(event) =>
                      setFormState((previous) => ({
                        ...previous,
                        [account.id]: { ...row, mode: event.target.value as 'sandbox' | 'live' },
                      }))
                    }
                  >
                    <option value="sandbox">sandbox</option>
                    <option value="live">live</option>
                  </select>
                </label>

                <label className="block">
                  <span className="mb-1 block text-xs uppercase tracking-wide text-slate-500">Gateway fee (%)</span>
                  <input
                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    value={row.gatewayFeePercent}
                    onChange={(event) =>
                      setFormState((previous) => ({
                        ...previous,
                        [account.id]: { ...row, gatewayFeePercent: event.target.value },
                      }))
                    }
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                  />
                </label>

                <label className="block">
                  <span className="mb-1 block text-xs uppercase tracking-wide text-slate-500">Settlement delay (days)</span>
                  <input
                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    value={row.settlementDelayDays}
                    onChange={(event) =>
                      setFormState((previous) => ({
                        ...previous,
                        [account.id]: { ...row, settlementDelayDays: event.target.value },
                      }))
                    }
                    type="number"
                    step="1"
                    min="0"
                    max="30"
                  />
                </label>

                <label className="flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-700">
                  <input
                    type="checkbox"
                    checked={row.isActive}
                    onChange={(event) =>
                      setFormState((previous) => ({
                        ...previous,
                        [account.id]: { ...row, isActive: event.target.checked },
                      }))
                    }
                  />
                  Active gateway
                </label>
                <label className="block md:col-span-4">
                  <span className="mb-1 block text-xs uppercase tracking-wide text-slate-500">Supported methods (comma separated)</span>
                  <input
                    className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    value={row.supportedMethods}
                    onChange={(event) =>
                      setFormState((previous) => ({
                        ...previous,
                        [account.id]: { ...row, supportedMethods: event.target.value },
                      }))
                    }
                  />
                </label>
              </div>

              <div className="mt-4 flex items-center justify-between">
                <p className="text-xs text-slate-500">Supported methods: {(account.config?.supported_methods ?? []).join(', ') || 'N/A'}</p>
                <button
                  type="button"
                  className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600 disabled:cursor-not-allowed disabled:opacity-60"
                  disabled={updateMutation.isPending}
                  onClick={() =>
                    updateMutation.mutate({
                      accountId: account.id,
                      payload: {
                        mode: row.mode,
                        is_active: row.isActive,
                        config: {
                          fees: {
                            gateway_fee_percent: Number(row.gatewayFeePercent),
                            settlement_delay_days: Number(row.settlementDelayDays),
                          },
                          supported_methods: row.supportedMethods
                            .split(',')
                            .map((item) => item.trim().toUpperCase())
                            .filter(Boolean),
                        },
                      },
                    })
                  }
                >
                  {updateMutation.isPending ? 'Saving...' : 'Save Gateway Config'}
                </button>
              </div>
            </div>
          )
        })}
      </div>
    </div>
  )
}
