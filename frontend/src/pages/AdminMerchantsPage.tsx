import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useMemo, useState } from 'react'
import type { FormEvent } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'

type Merchant = {
  id: number
  name: string
  business_name: string | null
  status: string
  onboarding_status: 'pending' | 'kyc_pending' | 'completed' | 'rejected'
  platform_fee_percent: string
  gateway_fee_percent: string
  use_provider_gateway_fee: boolean
  kyc_profile?: {
    verification_status: 'pending' | 'approved' | 'rejected'
    rejection_reason?: string | null
    submitted_at?: string | null
    reviewed_at?: string | null
  } | null
  contact_email: string | null
  owner: { name: string; email: string } | null
  transactions_count: number
  total_gross_collected: number
  total_net_collected: number
}

type MerchantListResponse = {
  data: Merchant[]
}

export function AdminMerchantsPage() {
  const queryClient = useQueryClient()
  const [search, setSearch] = useState('')
  const [savedApiKey, setSavedApiKey] = useState<string | null>(null)
  const [savedOwnerPassword, setSavedOwnerPassword] = useState<string | null>(null)
  const [form, setForm] = useState({
    organization_name: '',
    owner_name: '',
    owner_email: '',
    owner_password: '',
    platform_fee_percent: '2.5',
    gateway_fee_percent: '1.5',
    use_provider_gateway_fee: true,
    contact_name: '',
    contact_email: '',
    contact_phone: '',
  })
  const [editableRates, setEditableRates] = useState<Record<number, { platform: string; gateway: string; useProviderGatewayFee: boolean; kycStatus: string; kycRejectionReason: string }>>({})

  const merchantsQuery = useQuery({
    queryKey: ['admin-merchants', search],
    queryFn: async (): Promise<MerchantListResponse> =>
      (
        await api.get('/dashboard/admin/merchants', {
          params: { search: search || undefined },
        })
      ).data,
  })

  useEffect(() => {
    if (!merchantsQuery.data?.data) return

    const next: Record<number, { platform: string; gateway: string; useProviderGatewayFee: boolean; kycStatus: string; kycRejectionReason: string }> = {}
    merchantsQuery.data.data.forEach((merchant) => {
      next[merchant.id] = {
        platform: String(merchant.platform_fee_percent ?? '0'),
        gateway: String(merchant.gateway_fee_percent ?? '0'),
        useProviderGatewayFee: Boolean(merchant.use_provider_gateway_fee),
        kycStatus: merchant.kyc_profile?.verification_status ?? 'pending',
        kycRejectionReason: merchant.kyc_profile?.rejection_reason ?? '',
      }
    })
    setEditableRates(next)
  }, [merchantsQuery.data?.data])

  const createMutation = useMutation({
    mutationFn: async () =>
      api.post('/dashboard/admin/merchants', {
        organization_name: form.organization_name,
        owner_name: form.owner_name,
        owner_email: form.owner_email,
        owner_password: form.owner_password || undefined,
        contact_name: form.contact_name || form.owner_name,
        contact_email: form.contact_email || form.owner_email,
        contact_phone: form.contact_phone || null,
        platform_fee_percent: Number(form.platform_fee_percent),
        gateway_fee_percent: Number(form.gateway_fee_percent),
        use_provider_gateway_fee: form.use_provider_gateway_fee,
      }),
    onSuccess: (response) => {
      setSavedApiKey(response.data.data?.api_key?.secret ?? null)
      setSavedOwnerPassword(response.data.data?.owner?.password ?? null)
      setForm({
        organization_name: '',
        owner_name: '',
        owner_email: '',
        owner_password: '',
        platform_fee_percent: '2.5',
        gateway_fee_percent: '1.5',
        use_provider_gateway_fee: true,
        contact_name: '',
        contact_email: '',
        contact_phone: '',
      })
      queryClient.invalidateQueries({ queryKey: ['admin-merchants'] })
    },
  })

  const updateMutation = useMutation({
    mutationFn: async ({ merchantId, payload }: { merchantId: number; payload: any }) =>
      api.patch(`/dashboard/admin/merchants/${merchantId}`, payload),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-merchants'] }),
  })

  const merchants = useMemo(() => merchantsQuery.data?.data ?? [], [merchantsQuery.data?.data])

  const handleCreateMerchant = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader
        title="Admin Merchant Onboarding"
        subtitle="Create merchants, set commission rates, and monitor onboarding completion from one place."
      />

      <form onSubmit={handleCreateMerchant} className="mb-6 rounded-2xl border border-[var(--border)] bg-white p-5 shadow-sm">
        <div className="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-4">
          <div>
            <h2 className="text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Create Merchant</h2>
            <p className="mt-1 text-sm text-slate-600">Create account owner, set commissions, and generate initial API key.</p>
          </div>
        </div>

        <div className="space-y-5">
          <section className="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <h3 className="mb-3 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Business & Owner</h3>
            <div className="grid gap-3 md:grid-cols-2">
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Organization name</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.organization_name}
                  onChange={(event) => setForm((previous) => ({ ...previous, organization_name: event.target.value }))}
                  autoComplete="organization"
                  required
                />
              </label>
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Owner full name</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.owner_name}
                  onChange={(event) => setForm((previous) => ({ ...previous, owner_name: event.target.value }))}
                  autoComplete="name"
                  required
                />
              </label>
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Owner email</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.owner_email}
                  onChange={(event) => setForm((previous) => ({ ...previous, owner_email: event.target.value }))}
                  type="email"
                  autoComplete="email"
                  required
                />
              </label>
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Owner password (optional)</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.owner_password}
                  onChange={(event) => setForm((previous) => ({ ...previous, owner_password: event.target.value }))}
                  type="password"
                  autoComplete="new-password"
                  placeholder="Auto-generated if empty"
                />
              </label>
            </div>
          </section>

          <section className="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <h3 className="mb-3 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Commission Setup</h3>
            <div className="grid gap-3 md:grid-cols-2">
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Platform commission (%)</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.platform_fee_percent}
                  onChange={(event) => setForm((previous) => ({ ...previous, platform_fee_percent: event.target.value }))}
                  type="number"
                  step="0.01"
                  min="0"
                  max="100"
                  required
                />
              </label>
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Merchant gateway fee (%)</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100"
                  value={form.gateway_fee_percent}
                  onChange={(event) => setForm((previous) => ({ ...previous, gateway_fee_percent: event.target.value }))}
                  type="number"
                  step="0.01"
                  min="0"
                  max="100"
                  required
                  disabled={form.use_provider_gateway_fee}
                />
              </label>
              <label className="md:col-span-2 flex items-start gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700">
                <input
                  type="checkbox"
                  className="mt-1 h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-700"
                  checked={form.use_provider_gateway_fee}
                  onChange={(event) => setForm((previous) => ({ ...previous, use_provider_gateway_fee: event.target.checked }))}
                />
                <span>
                  Use provider gateway fee (SSLCommerz)
                  <span className="mt-1 block text-xs text-slate-500">When enabled, provider fee config overrides merchant gateway fee input.</span>
                </span>
              </label>
            </div>
          </section>

          <section className="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <h3 className="mb-3 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Support Contact</h3>
            <div className="grid gap-3 md:grid-cols-2">
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Contact name</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.contact_name}
                  onChange={(event) => setForm((previous) => ({ ...previous, contact_name: event.target.value }))}
                  autoComplete="name"
                />
              </label>
              <label className="space-y-1">
                <span className="block text-xs font-medium text-slate-600">Contact email</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.contact_email}
                  onChange={(event) => setForm((previous) => ({ ...previous, contact_email: event.target.value }))}
                  type="email"
                  autoComplete="email"
                />
              </label>
              <label className="space-y-1 md:col-span-2">
                <span className="block text-xs font-medium text-slate-600">Contact phone</span>
                <input
                  className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                  value={form.contact_phone}
                  onChange={(event) => setForm((previous) => ({ ...previous, contact_phone: event.target.value }))}
                  autoComplete="tel"
                />
              </label>
            </div>
          </section>
        </div>

        {savedApiKey ? (
          <div className="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-3 text-sm text-emerald-900">
            <p className="font-semibold">Merchant API key generated</p>
            <p className="mt-1 break-all font-mono text-xs">{savedApiKey}</p>
            {savedOwnerPassword ? <p className="mt-1 text-xs">Generated owner password: <span className="font-mono">{savedOwnerPassword}</span></p> : null}
          </div>
        ) : null}

        <div className="mt-5 flex justify-end">
          <button type="submit" disabled={createMutation.isPending} className="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-600 disabled:cursor-not-allowed disabled:opacity-60">
            {createMutation.isPending ? 'Creating...' : 'Create Merchant'}
          </button>
        </div>
      </form>

      <div className="mb-4 flex items-center gap-3">
        <input
          className="w-full max-w-sm rounded-xl border border-slate-300 px-3 py-2 text-sm"
          placeholder="Search merchants by name, slug, or email"
          value={search}
          onChange={(event) => setSearch(event.target.value)}
        />
      </div>

      {merchantsQuery.isLoading ? <LoadingState /> : null}
      {!merchantsQuery.isLoading && merchants.length === 0 ? <EmptyState message="No merchants found." /> : null}

      {merchants.length > 0 ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Merchant</th>
                <th className="px-4 py-3">Owner</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Commission</th>
                <th className="px-4 py-3">Transactions</th>
                <th className="px-4 py-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              {merchants.map((merchant) => {
                const row = editableRates[merchant.id] ?? {
                  platform: String(merchant.platform_fee_percent),
                  gateway: String(merchant.gateway_fee_percent),
                  useProviderGatewayFee: Boolean(merchant.use_provider_gateway_fee),
                  kycStatus: merchant.kyc_profile?.verification_status ?? 'pending',
                  kycRejectionReason: merchant.kyc_profile?.rejection_reason ?? '',
                }

                return (
                  <tr key={merchant.id} className="border-t border-slate-100 align-top">
                    <td className="px-4 py-3">
                      <p className="font-semibold text-slate-900">{merchant.name}</p>
                      <p className="text-xs text-slate-500">{merchant.contact_email ?? 'No contact email'}</p>
                    </td>
                    <td className="px-4 py-3">
                      <p>{merchant.owner?.name ?? '—'}</p>
                      <p className="text-xs text-slate-500">{merchant.owner?.email ?? '—'}</p>
                    </td>
                    <td className="px-4 py-3">
                      <StatusBadge status={merchant.status} />
                      <div className="mt-1">
                        <StatusBadge status={merchant.onboarding_status} />
                      </div>
                      <div className="mt-1">
                        <StatusBadge status={`kyc_${merchant.kyc_profile?.verification_status ?? 'pending'}`} />
                      </div>
                    </td>
                    <td className="px-4 py-3">
                      <div className="space-y-2">
                        <div className="flex items-center gap-2">
                          <span className="w-14 text-xs text-slate-500">Platform</span>
                          <input
                            className="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs"
                            value={row.platform}
                            onChange={(event) =>
                              setEditableRates((previous) => ({
                                ...previous,
                                [merchant.id]: { ...row, platform: event.target.value },
                              }))
                            }
                          />
                        </div>
                        <div className="flex items-center gap-2">
                          <span className="w-14 text-xs text-slate-500">Gateway</span>
                          <input
                            className="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs disabled:bg-slate-100"
                            value={row.gateway}
                            onChange={(event) =>
                              setEditableRates((previous) => ({
                                ...previous,
                                [merchant.id]: { ...row, gateway: event.target.value },
                              }))
                            }
                            disabled={row.useProviderGatewayFee}
                          />
                        </div>
                        <label className="flex items-center gap-2 text-xs text-slate-600">
                          <input
                            type="checkbox"
                            checked={row.useProviderGatewayFee}
                            onChange={(event) =>
                              setEditableRates((previous) => ({
                                ...previous,
                                [merchant.id]: { ...row, useProviderGatewayFee: event.target.checked },
                              }))
                            }
                          />
                          Use provider fee
                        </label>
                        <select
                          className="rounded-lg border border-slate-300 px-2 py-1 text-xs"
                          value={row.kycStatus}
                          onChange={(event) =>
                            setEditableRates((previous) => ({
                              ...previous,
                              [merchant.id]: { ...row, kycStatus: event.target.value },
                            }))
                          }
                        >
                          <option value="pending">pending review</option>
                          <option value="approved">approved</option>
                          <option value="rejected">rejected</option>
                        </select>
                        <textarea
                          className="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs disabled:bg-slate-100"
                          rows={2}
                          placeholder="Rejection reason (required if rejected)"
                          value={row.kycRejectionReason}
                          onChange={(event) =>
                            setEditableRates((previous) => ({
                              ...previous,
                              [merchant.id]: { ...row, kycRejectionReason: event.target.value },
                            }))
                          }
                          disabled={row.kycStatus !== 'rejected'}
                        />
                        {merchant.kyc_profile?.submitted_at ? <p className="text-[11px] text-slate-500">Submitted: {new Date(merchant.kyc_profile.submitted_at).toLocaleString()}</p> : null}
                      </div>
                    </td>
                    <td className="px-4 py-3 text-xs">
                      <p>Count: {merchant.transactions_count}</p>
                      <p>Gross: {merchant.total_gross_collected}</p>
                      <p>Net: {merchant.total_net_collected}</p>
                    </td>
                    <td className="px-4 py-3">
                      <button
                        type="button"
                        className="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        disabled={updateMutation.isPending}
                        onClick={() =>
                          updateMutation.mutate({
                            merchantId: merchant.id,
                            payload: {
                              platform_fee_percent: Number(row.platform),
                              gateway_fee_percent: Number(row.gateway),
                              use_provider_gateway_fee: row.useProviderGatewayFee,
                              kyc_verification_status: row.kycStatus,
                              kyc_rejection_reason: row.kycStatus === 'rejected' ? row.kycRejectionReason : null,
                            },
                          })
                        }
                      >
                        {updateMutation.isPending ? 'Saving...' : 'Save'}
                      </button>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
