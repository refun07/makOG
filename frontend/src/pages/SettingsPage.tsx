import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import { PageHeader } from '../components/ui/PageHeader'
import { api } from '../lib/api'
import { useAuth } from '../context/AuthContext'

export function SettingsPage() {
  const queryClient = useQueryClient()
  const { isPlatformAdmin, activeOrganizationId } = useAuth()

  const settingsQuery = useQuery({
    queryKey: ['settings', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/settings')).data.data,
  })

  const [businessName, setBusinessName] = useState('')
  const [contactName, setContactName] = useState('')
  const [contactEmail, setContactEmail] = useState('')
  const [contactPhone, setContactPhone] = useState('')
  const [websiteUrl, setWebsiteUrl] = useState('')
  const [businessAddress, setBusinessAddress] = useState('')
  const [successUrl, setSuccessUrl] = useState('')
  const [failUrl, setFailUrl] = useState('')
  const [cancelUrl, setCancelUrl] = useState('')
  const [timezone, setTimezone] = useState('Asia/Dhaka')
  const [platformFeePercent, setPlatformFeePercent] = useState('0')
  const [gatewayFeePercent, setGatewayFeePercent] = useState('0')
  const [useProviderGatewayFee, setUseProviderGatewayFee] = useState(true)
  const [commissionNotes, setCommissionNotes] = useState('')

  useEffect(() => {
    if (!settingsQuery.data) return

    setBusinessName(settingsQuery.data.business_name ?? '')
    setContactName(settingsQuery.data.contact_name ?? '')
    setContactEmail(settingsQuery.data.contact_email ?? '')
    setContactPhone(settingsQuery.data.contact_phone ?? '')
    setWebsiteUrl(settingsQuery.data.website_url ?? '')
    setBusinessAddress(settingsQuery.data.business_address ?? '')
    setSuccessUrl(settingsQuery.data.success_return_url ?? '')
    setFailUrl(settingsQuery.data.fail_return_url ?? '')
    setCancelUrl(settingsQuery.data.cancel_return_url ?? '')
    setTimezone(settingsQuery.data.timezone ?? 'Asia/Dhaka')
    setPlatformFeePercent(String(settingsQuery.data.platform_fee_percent ?? '0'))
    setGatewayFeePercent(String(settingsQuery.data.gateway_fee_percent ?? '0'))
    setUseProviderGatewayFee(Boolean(settingsQuery.data.use_provider_gateway_fee ?? true))
    setCommissionNotes(settingsQuery.data.commission_notes ?? '')
  }, [settingsQuery.data])

  const updateMutation = useMutation({
    mutationFn: async () =>
      api.put('/dashboard/settings', {
        business_name: businessName || null,
        contact_name: contactName || null,
        contact_email: contactEmail || null,
        contact_phone: contactPhone || null,
        website_url: websiteUrl || null,
        business_address: businessAddress || null,
        success_return_url: successUrl || null,
        fail_return_url: failUrl || null,
        cancel_return_url: cancelUrl || null,
        timezone: timezone,
        platform_fee_percent: Number(platformFeePercent),
        gateway_fee_percent: Number(gatewayFeePercent),
        use_provider_gateway_fee: useProviderGatewayFee,
        commission_notes: commissionNotes || null,
      }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['settings', activeOrganizationId] }),
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    updateMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="Settings" subtitle="Business profile, return URLs, and commission configuration." />

      <form onSubmit={handleSubmit} className="space-y-4 rounded-2xl border border-[var(--border)] bg-white p-4">
        <div className="grid gap-3 md:grid-cols-2">
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Business name</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={businessName} onChange={(event) => setBusinessName(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Contact name</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={contactName} onChange={(event) => setContactName(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Contact email</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={contactEmail} onChange={(event) => setContactEmail(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Contact phone</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={contactPhone} onChange={(event) => setContactPhone(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Website URL</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={websiteUrl} onChange={(event) => setWebsiteUrl(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Timezone</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={timezone} onChange={(event) => setTimezone(event.target.value)} />
          </label>
        </div>

        <label className="block">
          <span className="mb-1 block text-sm text-slate-600">Business address</span>
          <textarea className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={businessAddress} onChange={(event) => setBusinessAddress(event.target.value)} />
        </label>

        <div className="grid gap-3 md:grid-cols-3">
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Success Return URL</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={successUrl} onChange={(event) => setSuccessUrl(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Fail Return URL</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={failUrl} onChange={(event) => setFailUrl(event.target.value)} />
          </label>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Cancel Return URL</span>
            <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={cancelUrl} onChange={(event) => setCancelUrl(event.target.value)} />
          </label>
        </div>

        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
          <p className="text-sm font-semibold text-slate-800">Commission settings</p>
          <div className="mt-3 grid gap-3 md:grid-cols-2">
            <label className="block">
              <span className="mb-1 block text-sm text-slate-600">Platform commission (%)</span>
              <input
                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-200"
                value={platformFeePercent}
                onChange={(event) => setPlatformFeePercent(event.target.value)}
                disabled={!isPlatformAdmin}
                type="number"
                step="0.01"
              />
            </label>
            <label className="block">
              <span className="mb-1 block text-sm text-slate-600">Gateway fee (%)</span>
              <input
                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-200"
                value={gatewayFeePercent}
                onChange={(event) => setGatewayFeePercent(event.target.value)}
                disabled={!isPlatformAdmin || useProviderGatewayFee}
                type="number"
                step="0.01"
              />
            </label>
            <label className="flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700">
              <input
                type="checkbox"
                checked={useProviderGatewayFee}
                onChange={(event) => setUseProviderGatewayFee(event.target.checked)}
                disabled={!isPlatformAdmin}
              />
              Use provider gateway fee defaults
            </label>
            <label className="block md:col-span-2">
              <span className="mb-1 block text-sm text-slate-600">Commission notes</span>
              <textarea
                className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-200"
                value={commissionNotes}
                onChange={(event) => setCommissionNotes(event.target.value)}
                disabled={!isPlatformAdmin}
              />
            </label>
          </div>
          {!isPlatformAdmin ? <p className="mt-2 text-xs text-slate-500">Commission rates are managed by platform admin during onboarding.</p> : null}
        </div>

        <button className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600" type="submit" disabled={updateMutation.isPending}>
          {updateMutation.isPending ? 'Saving...' : 'Save Settings'}
        </button>
      </form>
    </div>
  )
}
