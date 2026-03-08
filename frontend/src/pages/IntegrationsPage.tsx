import { useEffect, useMemo, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { CheckCircle2, Circle } from 'lucide-react'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { useAuth } from '../context/AuthContext'
import { api } from '../lib/api'
import { Link } from 'react-router-dom'

type GatewayView = {
  id: number
  gateway_name: string
  account_label: string
  mode: 'sandbox' | 'live'
  is_active: boolean
  config?: {
    supported_methods?: string[]
  }
  fees?: {
    provider_gateway_fee_percent?: number
    settlement_delay_days?: number
  }
}

type IntegrationView = {
  gateway?: GatewayView
  gateways?: GatewayView[]
  primary_gateway?: GatewayView
  model: string
  merchant_credentials_required: boolean
  merchant_fee_profile?: {
    merchant_platform_fee_percent: number
    merchant_gateway_fee_percent: number
    use_provider_gateway_fee: boolean
  }
  fees?: {
    provider_gateway_fee_percent: number
    merchant_platform_fee_percent: number
    merchant_gateway_fee_percent: number
    use_provider_gateway_fee: boolean
    effective_gateway_fee_percent: number
  }
}

export function IntegrationsPage() {
  const { activeOrganizationId } = useAuth()
  const [copied, setCopied] = useState<string | null>(null)
  const [selectedGatewayId, setSelectedGatewayId] = useState<string | null>(null)

  const integrationQuery = useQuery({
    queryKey: ['integrations', activeOrganizationId],
    queryFn: async (): Promise<IntegrationView> => (await api.get('/dashboard/integrations')).data.data,
  })
  const onboardingQuery = useQuery({
    queryKey: ['onboarding-status-integration', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/onboarding/status')).data.data,
  })
  const apiKeyQuery = useQuery({
    queryKey: ['integration-api-keys', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/api-keys', { params: { per_page: 1 } })).data,
  })
  const webhookQuery = useQuery({
    queryKey: ['integration-webhooks', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/webhooks', { params: { per_page: 1 } })).data,
  })

  const integrationData = integrationQuery.data
  const gateways = useMemo(() => {
    if (integrationData?.gateways && integrationData.gateways.length > 0) {
      return integrationData.gateways
    }

    return integrationData?.gateway ? [integrationData.gateway] : []
  }, [integrationData])

  useEffect(() => {
    if (gateways.length === 0) {
      setSelectedGatewayId(null)
      return
    }

    if (selectedGatewayId && gateways.some((gateway) => String(gateway.id) === selectedGatewayId)) {
      return
    }

    const primaryGatewayId = integrationData?.primary_gateway?.id
    const nextGateway = primaryGatewayId ? gateways.find((gateway) => gateway.id === primaryGatewayId) : gateways[0]
    setSelectedGatewayId(nextGateway ? String(nextGateway.id) : String(gateways[0].id))
  }, [gateways, selectedGatewayId, integrationData?.primary_gateway?.id])

  const selectedGateway = gateways.find((gateway) => String(gateway.id) === selectedGatewayId) ?? gateways[0]
  const onboardingStatus = onboardingQuery.data?.organization?.onboarding_status ?? 'pending'
  const apiKeyCount = Number(apiKeyQuery.data?.meta?.total ?? apiKeyQuery.data?.data?.length ?? 0)
  const webhookCount = Number(webhookQuery.data?.meta?.total ?? webhookQuery.data?.data?.length ?? 0)
  const canAcceptPayments = onboardingStatus === 'completed' && apiKeyCount > 0
  const apiBaseUrl = (import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api').replace(/\/api\/?$/, '')
  const providerGatewayFeePercent = Number(selectedGateway?.fees?.provider_gateway_fee_percent ?? integrationData?.fees?.provider_gateway_fee_percent ?? 0)
  const merchantFeeProfile = integrationData?.merchant_fee_profile ?? {
    merchant_platform_fee_percent: Number(integrationData?.fees?.merchant_platform_fee_percent ?? 0),
    merchant_gateway_fee_percent: Number(integrationData?.fees?.merchant_gateway_fee_percent ?? 0),
    use_provider_gateway_fee: Boolean(integrationData?.fees?.use_provider_gateway_fee ?? true),
  }
  const effectiveGatewayFeePercent = merchantFeeProfile.use_provider_gateway_fee
    ? providerGatewayFeePercent
    : merchantFeeProfile.merchant_gateway_fee_percent

  const activationSteps = [
    {
      id: 'kyc',
      label: 'KYC approved',
      done: onboardingStatus === 'completed',
    },
    {
      id: 'key',
      label: 'API key generated',
      done: apiKeyCount > 0,
    },
    {
      id: 'webhook',
      label: 'Webhook configured',
      done: webhookCount > 0,
    },
  ]
  const completedSteps = activationSteps.filter((step) => step.done).length

  const copy = async (key: string, value: string) => {
    try {
      await navigator.clipboard.writeText(value)
      setCopied(key)
      setTimeout(() => setCopied(null), 1200)
    } catch {
      setCopied(null)
    }
  }

  if (integrationQuery.isLoading) return <LoadingState />

  return (
    <div>
      <PageHeader title="Integrations" subtitle="Platform-owned gateway orchestration for Bangladesh payment aggregators." />

      <div className="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 p-5 text-white">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <p className="text-xs uppercase tracking-[0.2em] text-slate-300">Merchant Payment Activation</p>
            <h2 className="mt-2 text-2xl font-semibold">Ready your backend for live collections</h2>
            <p className="mt-2 max-w-2xl text-sm text-slate-300">
              After KYC approval, use your merchant secret key in API calls. Platform verifies callback/IPN internally and sends signed webhooks.
            </p>
          </div>
          <div className="rounded-xl border border-slate-700 bg-slate-900/60 px-3 py-2 text-right">
            <p className="text-xs uppercase tracking-wide text-slate-400">Readiness</p>
            <p className="mt-1 text-sm font-semibold">{completedSteps} / {activationSteps.length} complete</p>
            <div className="mt-2 flex justify-end">
              <StatusBadge status={canAcceptPayments ? 'ready' : 'pending'} />
            </div>
          </div>
        </div>

        <div className="mt-4 grid gap-3 md:grid-cols-3">
          {activationSteps.map((step) => (
            <div key={step.id} className="rounded-xl border border-slate-700 bg-slate-900/60 px-3 py-2">
              <div className="flex items-center gap-2">
                {step.done ? <CheckCircle2 size={16} className="text-emerald-300" /> : <Circle size={16} className="text-slate-400" />}
                <span className="text-sm font-medium text-slate-200">{step.label}</span>
              </div>
            </div>
          ))}
        </div>
      </div>

      <div className="rounded-2xl border border-[var(--border)] bg-white p-4">
        <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
          <h2 className="text-lg font-semibold text-slate-900">Payment Aggregators</h2>
          <span className="text-xs text-slate-500">{gateways.length} configured</span>
        </div>

        {gateways.length > 0 ? (
          <div className="mb-4 flex flex-wrap gap-2">
            {gateways.map((gateway) => {
              const active = selectedGateway?.id === gateway.id

              return (
                <button
                  key={gateway.id}
                  type="button"
                  className={`rounded-lg border px-3 py-2 text-sm font-semibold transition ${
                    active ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'
                  }`}
                  onClick={() => setSelectedGatewayId(String(gateway.id))}
                >
                  {gateway.account_label}
                </button>
              )
            })}
          </div>
        ) : (
          <p className="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            No gateway account configured yet.
          </p>
        )}

        <dl className="grid gap-3 text-sm md:grid-cols-2">
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Gateway</dt>
            <dd className="font-medium">{selectedGateway?.gateway_name ?? 'N/A'}</dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Mode</dt>
            <dd className="font-medium">{selectedGateway?.mode ?? 'N/A'}</dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Status</dt>
            <dd className="font-medium">
              <StatusBadge status={selectedGateway?.is_active ? 'active' : 'inactive'} />
            </dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Model</dt>
            <dd className="font-medium">{integrationData?.model ?? 'platform_owned_orchestration'}</dd>
          </div>
        </dl>

        <p className="mt-4 text-sm text-slate-600">
          Supported methods: {(selectedGateway?.config?.supported_methods ?? []).join(', ') || 'N/A'}
        </p>

        <div className="mt-4 grid gap-3 text-sm md:grid-cols-2">
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Provider Gateway Fee</dt>
            <dd className="font-medium">{providerGatewayFeePercent}%</dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Merchant Platform Fee</dt>
            <dd className="font-medium">{merchantFeeProfile.merchant_platform_fee_percent}%</dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Merchant Gateway Fee Source</dt>
            <dd className="font-medium">{merchantFeeProfile.use_provider_gateway_fee ? 'Provider default' : 'Merchant override'}</dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-3">
            <dt className="text-slate-500">Effective Gateway Fee</dt>
            <dd className="font-medium">{effectiveGatewayFeePercent}%</dd>
          </div>
        </div>
      </div>

      <div className="mt-5 rounded-2xl border border-slate-200 bg-white p-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="text-lg font-semibold text-slate-900">Merchant API Authorization</h2>
          <StatusBadge status={canAcceptPayments ? 'ready' : 'pending'} />
        </div>
        <p className="mt-2 text-sm text-slate-600">
          Use your merchant API key to create customers, plans, subscriptions, payment links, and check transaction status.
        </p>

        {!canAcceptPayments ? (
          <div className="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            Your account is not fully activated yet. Complete onboarding/KYC before going live.
            <Link className="ml-2 font-semibold underline" to="/onboarding">Go to onboarding</Link>
            <p className="mt-2 text-xs text-amber-800">
              Until approved, payment-creation endpoints return <code className="rounded bg-amber-100 px-1 py-0.5">403 merchant_payments_not_enabled</code>.
            </p>
          </div>
        ) : null}

        <div className="mt-4 grid gap-3 md:grid-cols-2">
          <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p className="text-xs uppercase tracking-wide text-slate-500">Primary header</p>
            <code className="mt-2 block rounded-lg bg-slate-900 px-3 py-2 text-xs text-emerald-200">Authorization: Bearer &lt;MERCHANT_SECRET_KEY&gt;</code>
            <button
              type="button"
              className="mt-2 rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
              onClick={() => copy('bearer', 'Authorization: Bearer <MERCHANT_SECRET_KEY>')}
            >
              {copied === 'bearer' ? 'Copied' : 'Copy header'}
            </button>
          </div>
          <div className="rounded-xl border border-slate-200 bg-slate-50 p-3">
            <p className="text-xs uppercase tracking-wide text-slate-500">Alternative header</p>
            <code className="mt-2 block rounded-lg bg-slate-900 px-3 py-2 text-xs text-emerald-200">X-API-Key: &lt;MERCHANT_SECRET_KEY&gt;</code>
            <button
              type="button"
              className="mt-2 rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
              onClick={() => copy('x-api-key', 'X-API-Key: <MERCHANT_SECRET_KEY>')}
            >
              {copied === 'x-api-key' ? 'Copied' : 'Copy header'}
            </button>
          </div>
        </div>

        <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
          <p className="text-xs uppercase tracking-wide text-slate-500">API Base URL</p>
          <code className="mt-2 block rounded-lg bg-slate-900 px-3 py-2 text-xs text-emerald-200">{apiBaseUrl}</code>
          <p className="mt-2 text-xs text-slate-600">
            Read readiness from <code className="rounded bg-slate-200 px-1 py-0.5">GET /api/v1/merchant/account/status</code>.
          </p>
        </div>

        <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
          <p className="text-xs uppercase tracking-wide text-slate-500">Sample call: create payment link</p>
          <code className="mt-2 block whitespace-pre-wrap rounded-lg bg-slate-900 px-3 py-2 text-xs text-emerald-200">
            {`curl -X POST ${apiBaseUrl}/api/v1/merchant/payment-links \\
  -H "Authorization: Bearer <MERCHANT_SECRET_KEY>" \\
  -H "Content-Type: application/json" \\
  -d '{"title":"Monthly Invoice","amount":1000,"currency":"BDT"}'`}
          </code>
        </div>

        <div className="mt-4 flex flex-wrap gap-2">
          <Link to="/api-keys" className="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
            Manage API Keys
          </Link>
          <Link to="/webhooks" className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
            Configure Webhooks
          </Link>
          <Link to="/payment-links" className="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
            Create Payment Link
          </Link>
        </div>
      </div>
    </div>
  )
}
