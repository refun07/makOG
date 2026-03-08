import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { ArrowUpRight, CheckCircle2, Circle } from 'lucide-react'
import { PageHeader } from '../components/ui/PageHeader'
import { StatCard } from '../components/ui/StatCard'
import { LoadingState } from '../components/ui/LoadingState'
import { StatusBadge } from '../components/ui/StatusBadge'
import { useAuth } from '../context/AuthContext'
import { useAnalytics, useDashboardOverview } from '../hooks/useDashboard'
import { api } from '../lib/api'
import { formatMoney } from '../lib/format'

export function OverviewPage() {
  const { activeOrganizationId } = useAuth()
  const overviewQuery = useDashboardOverview()
  const analyticsQuery = useAnalytics()
  const onboardingQuery = useQuery({
    queryKey: ['onboarding-status', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/onboarding/status')).data.data,
  })
  const apiKeyQuery = useQuery({
    queryKey: ['activation-api-keys', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/api-keys', { params: { per_page: 1 } })).data,
  })
  const webhookQuery = useQuery({
    queryKey: ['activation-webhooks', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/webhooks', { params: { per_page: 1 } })).data,
  })
  const paymentLinksQuery = useQuery({
    queryKey: ['activation-payment-links', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/payment-links', { params: { per_page: 1 } })).data,
  })

  if (overviewQuery.isLoading) return <LoadingState />

  const data = overviewQuery.data

  if (!data) {
    return <p className="text-sm text-slate-500">No dashboard data yet.</p>
  }

  const onboardingStatus = onboardingQuery.data?.organization?.onboarding_status ?? 'pending'
  const kycStatus = onboardingQuery.data?.kyc_profile?.verification_status ?? (onboardingStatus === 'completed' ? 'approved' : 'pending')
  const apiKeyCount = Number(apiKeyQuery.data?.meta?.total ?? apiKeyQuery.data?.data?.length ?? 0)
  const webhookCount = Number(webhookQuery.data?.meta?.total ?? webhookQuery.data?.data?.length ?? 0)
  const paymentLinkCount = Number(paymentLinksQuery.data?.meta?.total ?? paymentLinksQuery.data?.data?.length ?? 0)
  const goLiveSteps = [
    {
      id: 'kyc',
      title: 'Business onboarding + KYC approved',
      description: 'Submit documents and wait for platform review.',
      done: onboardingStatus === 'completed' && kycStatus === 'approved',
      to: '/onboarding',
      action: 'Review onboarding',
    },
    {
      id: 'keys',
      title: 'Generate merchant API key',
      description: 'This key authenticates all merchant API requests.',
      done: apiKeyCount > 0,
      to: '/api-keys',
      action: 'Manage keys',
    },
    {
      id: 'webhooks',
      title: 'Configure webhook endpoint',
      description: 'Receive signed payment and invoice events from the platform.',
      done: webhookCount > 0,
      to: '/webhooks',
      action: 'Configure webhooks',
    },
    {
      id: 'first-payment',
      title: 'Create first payment link',
      description: 'Run a test payment and verify callback + webhook logs.',
      done: paymentLinkCount > 0,
      to: '/payment-links',
      action: 'Create payment link',
    },
  ]
  const completedSteps = goLiveSteps.filter((step) => step.done).length
  const isGoLiveReady = completedSteps === goLiveSteps.length

  return (
    <div>
      <PageHeader title="Overview Dashboard" subtitle="MRR, payment performance, and subscription health." />

      <div className="grid gap-3 md:grid-cols-3">
        <StatCard label="MRR" value={formatMoney(data.mrr ?? 0)} />
        <StatCard label="Collected Revenue" value={formatMoney(data.collected_revenue ?? 0)} />
        <StatCard label="Active Subscriptions" value={data.active_subscriptions ?? 0} />
        <StatCard label="Failed Payments" value={data.failed_payments ?? 0} />
        <StatCard label="Due Invoices" value={data.due_invoices ?? 0} />
        <StatCard label="Churned" value={data.churned_subscriptions ?? 0} />
      </div>

      <div className="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-white to-slate-50">
        <div className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 bg-white/80 px-5 py-4">
          <div>
            <h2 className="text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Go Live Checklist</h2>
            <p className="mt-1 text-sm text-slate-600">After KYC approval, complete these steps to start receiving payments.</p>
          </div>
          <div className="text-right">
            <p className="text-sm font-semibold text-slate-900">{completedSteps} / {goLiveSteps.length} completed</p>
            <div className="mt-2 flex justify-end">
              <StatusBadge status={isGoLiveReady ? 'ready' : 'pending'} />
            </div>
          </div>
        </div>

        <div className="grid gap-3 px-5 py-5 md:grid-cols-2">
          {goLiveSteps.map((step) => (
            <div key={step.id} className="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
              <div className="flex items-start gap-3">
                <div className="mt-0.5">
                  {step.done ? <CheckCircle2 size={18} className="text-emerald-600" /> : <Circle size={18} className="text-slate-400" />}
                </div>
                <div className="min-w-0 flex-1">
                  <p className="text-sm font-semibold text-slate-900">{step.title}</p>
                  <p className="mt-1 text-xs text-slate-600">{step.description}</p>
                  <div className="mt-2 flex items-center justify-between gap-2">
                    <StatusBadge status={step.done ? 'ready' : 'pending'} />
                    <Link className="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:text-teal-600" to={step.to}>
                      {step.action}
                      <ArrowUpRight size={14} />
                    </Link>
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>

        <div className="border-t border-slate-200 bg-white/90 px-5 py-4">
          <p className="text-xs uppercase tracking-wide text-slate-500">Authorization Header (Merchant API)</p>
          <code className="mt-2 block rounded-lg bg-slate-900 px-3 py-2 text-xs text-emerald-200">Authorization: Bearer &lt;MERCHANT_SECRET_KEY&gt;</code>
          <p className="mt-2 text-xs text-slate-600">
            Use this secret key from <Link className="font-semibold text-teal-700 hover:text-teal-600" to="/api-keys">API Keys</Link> page for `/api/v1/merchant/...` requests.
          </p>
        </div>
      </div>

      <div className="mt-8 rounded-2xl border border-[var(--border)] bg-white p-4">
        <h2 className="mb-3 text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">30-day Revenue</h2>
        <div className="h-72">
          <ResponsiveContainer>
            <BarChart data={analyticsQuery.data?.daily_revenue ?? []}>
              <CartesianGrid strokeDasharray="3 3" />
              <XAxis dataKey="day" />
              <YAxis />
              <Tooltip />
              <Bar dataKey="revenue" fill="#0f766e" radius={[6, 6, 0, 0]} />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>
    </div>
  )
}
