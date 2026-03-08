import { useMutation, useQuery } from '@tanstack/react-query'
import { AlertTriangle, Building2, CheckCircle2, Landmark, ShieldCheck, StepForward } from 'lucide-react'
import { useEffect, useMemo, useState } from 'react'
import type { FormEvent } from 'react'
import { useNavigate } from 'react-router-dom'
import { PageHeader } from '../components/ui/PageHeader'
import { LoadingState } from '../components/ui/LoadingState'
import { StatusBadge } from '../components/ui/StatusBadge'
import { api } from '../lib/api'
import { useAuth } from '../context/AuthContext'

type KycProfile = {
  verification_status: 'pending' | 'approved' | 'rejected'
  rejection_reason?: string | null
  submitted_at?: string | null
  business_type?: string | null
  business_category?: string | null
  trade_license_number?: string | null
  tin_number?: string | null
  national_id_number?: string | null
  authorized_signatory_name?: string | null
  authorized_signatory_designation?: string | null
  authorized_signatory_nid?: string | null
  bank_account_name?: string | null
  bank_account_number?: string | null
  bank_name?: string | null
  bank_branch?: string | null
  settlement_mobile?: string | null
  estimated_monthly_volume?: string | number | null
  expected_avg_ticket_size?: string | number | null
  documents?: {
    trade_license_url?: string | null
    tin_certificate_url?: string | null
    signatory_nid_front_url?: string | null
    signatory_nid_back_url?: string | null
    bank_statement_url?: string | null
  } | null
}

type OnboardingResponse = {
  onboarding_required: boolean
  organization: {
    id: number
    name: string
    onboarding_status: 'pending' | 'kyc_pending' | 'completed' | 'rejected'
    business_name?: string | null
    contact_name?: string | null
    contact_email?: string | null
    contact_phone?: string | null
    website_url?: string | null
    business_address?: string | null
    success_return_url?: string | null
    fail_return_url?: string | null
    cancel_return_url?: string | null
    timezone?: string | null
    default_currency?: string | null
  } | null
  kyc_profile: KycProfile | null
}

const steps = [
  { id: 1, key: 'business', title: 'Business Profile', icon: Building2 },
  { id: 2, key: 'compliance', title: 'Compliance & KYC', icon: ShieldCheck },
  { id: 3, key: 'payout', title: 'Payout Setup', icon: Landmark },
  { id: 4, key: 'callbacks', title: 'Callback URLs', icon: StepForward },
] as const

export function OnboardingPage() {
  const navigate = useNavigate()
  const { refreshSession, setActiveOrganizationId, activeOrganizationId } = useAuth()
  const [step, setStep] = useState(1)
  const [error, setError] = useState<string | null>(null)
  const [successMessage, setSuccessMessage] = useState<string | null>(null)

  const [organizationName, setOrganizationName] = useState('')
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
  const [defaultCurrency, setDefaultCurrency] = useState('BDT')

  const [businessType, setBusinessType] = useState('private_limited')
  const [businessCategory, setBusinessCategory] = useState('saas')
  const [tradeLicenseNumber, setTradeLicenseNumber] = useState('')
  const [tinNumber, setTinNumber] = useState('')
  const [nationalIdNumber, setNationalIdNumber] = useState('')
  const [authorizedSignatoryName, setAuthorizedSignatoryName] = useState('')
  const [authorizedSignatoryDesignation, setAuthorizedSignatoryDesignation] = useState('')
  const [authorizedSignatoryNid, setAuthorizedSignatoryNid] = useState('')

  const [bankAccountName, setBankAccountName] = useState('')
  const [bankAccountNumber, setBankAccountNumber] = useState('')
  const [bankName, setBankName] = useState('')
  const [bankBranch, setBankBranch] = useState('')
  const [settlementMobile, setSettlementMobile] = useState('')
  const [estimatedMonthlyVolume, setEstimatedMonthlyVolume] = useState('')
  const [expectedAvgTicketSize, setExpectedAvgTicketSize] = useState('')

  const [tradeLicenseUrl, setTradeLicenseUrl] = useState('')
  const [tinCertificateUrl, setTinCertificateUrl] = useState('')
  const [nidFrontUrl, setNidFrontUrl] = useState('')
  const [nidBackUrl, setNidBackUrl] = useState('')
  const [bankStatementUrl, setBankStatementUrl] = useState('')

  const statusQuery = useQuery({
    queryKey: ['onboarding-status', activeOrganizationId],
    queryFn: async (): Promise<OnboardingResponse> => (await api.get('/dashboard/onboarding/status')).data.data,
  })

  const organization = statusQuery.data?.organization
  const kycProfile = statusQuery.data?.kyc_profile

  useEffect(() => {
    if (!organization) return

    setOrganizationName(organization.name ?? '')
    setBusinessName(organization.business_name ?? '')
    setContactName(organization.contact_name ?? '')
    setContactEmail(organization.contact_email ?? '')
    setContactPhone(organization.contact_phone ?? '')
    setWebsiteUrl(organization.website_url ?? '')
    setBusinessAddress(organization.business_address ?? '')
    setSuccessUrl(organization.success_return_url ?? '')
    setFailUrl(organization.fail_return_url ?? '')
    setCancelUrl(organization.cancel_return_url ?? '')
    setTimezone(organization.timezone ?? 'Asia/Dhaka')
    setDefaultCurrency(organization.default_currency ?? 'BDT')
  }, [organization])

  useEffect(() => {
    if (!kycProfile) return

    setBusinessType(kycProfile.business_type ?? 'private_limited')
    setBusinessCategory(kycProfile.business_category ?? 'saas')
    setTradeLicenseNumber(kycProfile.trade_license_number ?? '')
    setTinNumber(kycProfile.tin_number ?? '')
    setNationalIdNumber(kycProfile.national_id_number ?? '')
    setAuthorizedSignatoryName(kycProfile.authorized_signatory_name ?? '')
    setAuthorizedSignatoryDesignation(kycProfile.authorized_signatory_designation ?? '')
    setAuthorizedSignatoryNid(kycProfile.authorized_signatory_nid ?? '')
    setBankAccountName(kycProfile.bank_account_name ?? '')
    setBankAccountNumber(kycProfile.bank_account_number ?? '')
    setBankName(kycProfile.bank_name ?? '')
    setBankBranch(kycProfile.bank_branch ?? '')
    setSettlementMobile(kycProfile.settlement_mobile ?? '')
    setEstimatedMonthlyVolume(String(kycProfile.estimated_monthly_volume ?? ''))
    setExpectedAvgTicketSize(String(kycProfile.expected_avg_ticket_size ?? ''))

    setTradeLicenseUrl(kycProfile.documents?.trade_license_url ?? '')
    setTinCertificateUrl(kycProfile.documents?.tin_certificate_url ?? '')
    setNidFrontUrl(kycProfile.documents?.signatory_nid_front_url ?? '')
    setNidBackUrl(kycProfile.documents?.signatory_nid_back_url ?? '')
    setBankStatementUrl(kycProfile.documents?.bank_statement_url ?? '')
  }, [kycProfile])

  const requiresOrganizationCreation = useMemo(() => !organization, [organization])
  const onboardingStatus = organization?.onboarding_status ?? 'pending'
  const kycStatus = kycProfile?.verification_status ?? null
  const isPendingReview = onboardingStatus === 'kyc_pending' && kycStatus === 'pending'
  const isRejected = onboardingStatus === 'rejected' || kycStatus === 'rejected'
  const isEditable = !isPendingReview

  const completeMutation = useMutation({
    mutationFn: async () =>
      api.post('/dashboard/onboarding/complete', {
        organization_name: requiresOrganizationCreation ? organizationName : undefined,
        business_name: businessName,
        contact_name: contactName,
        contact_email: contactEmail,
        contact_phone: contactPhone || null,
        website_url: websiteUrl || null,
        business_address: businessAddress || null,
        success_return_url: successUrl || null,
        fail_return_url: failUrl || null,
        cancel_return_url: cancelUrl || null,
        timezone,
        default_currency: defaultCurrency,
        kyc: {
          business_type: businessType,
          business_category: businessCategory,
          trade_license_number: tradeLicenseNumber,
          tin_number: tinNumber,
          national_id_number: nationalIdNumber,
          authorized_signatory_name: authorizedSignatoryName,
          authorized_signatory_designation: authorizedSignatoryDesignation,
          authorized_signatory_nid: authorizedSignatoryNid,
          bank_account_name: bankAccountName,
          bank_account_number: bankAccountNumber,
          bank_name: bankName,
          bank_branch: bankBranch,
          settlement_mobile: settlementMobile,
          estimated_monthly_volume: Number(estimatedMonthlyVolume || 0),
          expected_avg_ticket_size: Number(expectedAvgTicketSize || 0),
          website_or_social_url: websiteUrl || null,
          documents: {
            trade_license_url: tradeLicenseUrl,
            tin_certificate_url: tinCertificateUrl || null,
            signatory_nid_front_url: nidFrontUrl,
            signatory_nid_back_url: nidBackUrl,
            bank_statement_url: bankStatementUrl,
          },
        },
      }),
    onSuccess: async (response) => {
      const organizationId = response.data?.data?.organization?.id
      const message = response.data?.data?.message as string | undefined
      setSuccessMessage(message ?? 'KYC submitted.')

      await refreshSession()
      await statusQuery.refetch()

      if (organizationId) {
        setActiveOrganizationId(String(organizationId))
      }

      if (response.data?.data?.organization?.onboarding_status === 'completed') {
        navigate('/dashboard')
      }
    },
    onError: (mutationError: any) => {
      const message = mutationError?.response?.data?.message ?? 'Unable to submit onboarding. Please review required fields.'
      setError(message)
    },
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!isEditable) return

    setError(null)
    setSuccessMessage(null)
    completeMutation.mutate()
  }

  if (statusQuery.isLoading) {
    return <LoadingState />
  }

  return (
    <div className="mx-auto max-w-6xl px-4 py-10">
      <PageHeader
        title="Merchant Onboarding"
        subtitle="Set up your business profile, complete compliance checks, and submit for platform KYC review."
      />

      <div className="mb-6 rounded-2xl border border-slate-200 bg-white p-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <span className="text-sm text-slate-500">Onboarding status</span>
            <StatusBadge status={onboardingStatus} />
            {kycStatus ? <StatusBadge status={`kyc_${kycStatus}`} /> : null}
          </div>
          {kycProfile?.submitted_at ? <p className="text-xs text-slate-500">Submitted: {new Date(kycProfile.submitted_at).toLocaleString()}</p> : null}
        </div>

        {isPendingReview ? (
          <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            <p className="font-semibold">KYC is under review</p>
            <p className="mt-1">Your compliance profile is being reviewed by platform admin. You can continue once approved.</p>
          </div>
        ) : null}

        {isRejected ? (
          <div className="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">
            <p className="flex items-center gap-2 font-semibold"><AlertTriangle size={16} /> KYC needs updates</p>
            <p className="mt-1">{kycProfile?.rejection_reason ?? 'Please update your information and resubmit for verification.'}</p>
          </div>
        ) : null}
      </div>

      <form onSubmit={handleSubmit} className="grid gap-6 lg:grid-cols-[250px_1fr]">
        <aside className="rounded-2xl border border-slate-200 bg-white p-3">
          <ol className="space-y-2">
            {steps.map((item) => {
              const Icon = item.icon
              const active = step === item.id
              const done = step > item.id

              return (
                <li key={item.id}>
                  <button
                    type="button"
                    className={`flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm ${active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'}`}
                    onClick={() => setStep(item.id)}
                  >
                    {done ? <CheckCircle2 size={16} /> : <Icon size={16} />}
                    <span>{item.title}</span>
                  </button>
                </li>
              )
            })}
          </ol>
        </aside>

        <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          {step === 1 ? (
            <>
              <h2 className="text-lg font-semibold text-slate-900">Business Profile</h2>
              <div className="grid gap-4 md:grid-cols-2">
                {requiresOrganizationCreation ? (
                  <label className="block md:col-span-2">
                    <span className="mb-1 block text-sm font-medium text-slate-600">Organization name</span>
                    <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={organizationName} onChange={(event) => setOrganizationName(event.target.value)} required disabled={!isEditable} />
                  </label>
                ) : null}
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Business name</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={businessName} onChange={(event) => setBusinessName(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Business category</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={businessCategory} onChange={(event) => setBusinessCategory(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Contact name</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={contactName} onChange={(event) => setContactName(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Contact email</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={contactEmail} onChange={(event) => setContactEmail(event.target.value)} required type="email" disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Contact phone</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={contactPhone} onChange={(event) => setContactPhone(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Business website</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={websiteUrl} onChange={(event) => setWebsiteUrl(event.target.value)} placeholder="https://..." disabled={!isEditable} />
                </label>
              </div>
              <label className="block">
                <span className="mb-1 block text-sm font-medium text-slate-600">Business address</span>
                <textarea className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" rows={3} value={businessAddress} onChange={(event) => setBusinessAddress(event.target.value)} disabled={!isEditable} />
              </label>
            </>
          ) : null}

          {step === 2 ? (
            <>
              <h2 className="text-lg font-semibold text-slate-900">Compliance & KYC</h2>
              <div className="grid gap-4 md:grid-cols-2">
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Business type</span>
                  <select className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={businessType} onChange={(event) => setBusinessType(event.target.value)} required disabled={!isEditable}>
                    <option value="individual">Individual</option>
                    <option value="proprietorship">Proprietorship</option>
                    <option value="partnership">Partnership</option>
                    <option value="private_limited">Private Limited</option>
                    <option value="public_limited">Public Limited</option>
                    <option value="ngo">NGO</option>
                    <option value="other">Other</option>
                  </select>
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Trade license number</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={tradeLicenseNumber} onChange={(event) => setTradeLicenseNumber(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">TIN number</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={tinNumber} onChange={(event) => setTinNumber(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">National ID number</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={nationalIdNumber} onChange={(event) => setNationalIdNumber(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Authorized signatory</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={authorizedSignatoryName} onChange={(event) => setAuthorizedSignatoryName(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Signatory designation</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={authorizedSignatoryDesignation} onChange={(event) => setAuthorizedSignatoryDesignation(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block md:col-span-2">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Authorized signatory NID</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={authorizedSignatoryNid} onChange={(event) => setAuthorizedSignatoryNid(event.target.value)} required disabled={!isEditable} />
                </label>
              </div>
              <div className="grid gap-4 md:grid-cols-2">
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Trade license document URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={tradeLicenseUrl} onChange={(event) => setTradeLicenseUrl(event.target.value)} placeholder="https://..." required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">TIN certificate URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={tinCertificateUrl} onChange={(event) => setTinCertificateUrl(event.target.value)} placeholder="https://..." disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">NID front URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={nidFrontUrl} onChange={(event) => setNidFrontUrl(event.target.value)} placeholder="https://..." required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">NID back URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={nidBackUrl} onChange={(event) => setNidBackUrl(event.target.value)} placeholder="https://..." required disabled={!isEditable} />
                </label>
              </div>
            </>
          ) : null}

          {step === 3 ? (
            <>
              <h2 className="text-lg font-semibold text-slate-900">Payout Setup</h2>
              <div className="grid gap-4 md:grid-cols-2">
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Bank account name</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={bankAccountName} onChange={(event) => setBankAccountName(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Bank account number</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={bankAccountNumber} onChange={(event) => setBankAccountNumber(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Bank name</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={bankName} onChange={(event) => setBankName(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Bank branch</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={bankBranch} onChange={(event) => setBankBranch(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Settlement mobile number</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={settlementMobile} onChange={(event) => setSettlementMobile(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Expected monthly volume (BDT)</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={estimatedMonthlyVolume} onChange={(event) => setEstimatedMonthlyVolume(event.target.value)} type="number" min="0" required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Average ticket size (BDT)</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={expectedAvgTicketSize} onChange={(event) => setExpectedAvgTicketSize(event.target.value)} type="number" min="0" required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Bank statement URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={bankStatementUrl} onChange={(event) => setBankStatementUrl(event.target.value)} placeholder="https://..." required disabled={!isEditable} />
                </label>
              </div>
            </>
          ) : null}

          {step === 4 ? (
            <>
              <h2 className="text-lg font-semibold text-slate-900">Callback and Regional Settings</h2>
              <div className="grid gap-4 md:grid-cols-2">
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Timezone</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={timezone} onChange={(event) => setTimezone(event.target.value)} required disabled={!isEditable} />
                </label>
                <label className="block">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Default currency</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={defaultCurrency} onChange={(event) => setDefaultCurrency(event.target.value.toUpperCase())} maxLength={3} required disabled={!isEditable} />
                </label>
                <label className="block md:col-span-2">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Success return URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={successUrl} onChange={(event) => setSuccessUrl(event.target.value)} placeholder="https://merchant.com/success" disabled={!isEditable} />
                </label>
                <label className="block md:col-span-2">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Fail return URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={failUrl} onChange={(event) => setFailUrl(event.target.value)} placeholder="https://merchant.com/fail" disabled={!isEditable} />
                </label>
                <label className="block md:col-span-2">
                  <span className="mb-1 block text-sm font-medium text-slate-600">Cancel return URL</span>
                  <input className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" value={cancelUrl} onChange={(event) => setCancelUrl(event.target.value)} placeholder="https://merchant.com/cancel" disabled={!isEditable} />
                </label>
              </div>
            </>
          ) : null}

          <div className="flex items-center justify-between border-t border-slate-200 pt-4">
            <button
              type="button"
              className="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
              onClick={() => setStep((previous) => Math.max(1, previous - 1))}
              disabled={step === 1}
            >
              Back
            </button>

            <div className="flex items-center gap-3">
              {error ? <p className="text-sm text-rose-600">{error}</p> : null}
              {successMessage ? <p className="text-sm text-emerald-700">{successMessage}</p> : null}

              {step < 4 ? (
                <button
                  type="button"
                  className="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                  onClick={() => setStep((previous) => Math.min(4, previous + 1))}
                >
                  Continue
                </button>
              ) : (
                <button
                  type="submit"
                  disabled={completeMutation.isPending || !isEditable}
                  className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  {completeMutation.isPending ? 'Submitting...' : isRejected ? 'Resubmit KYC' : 'Submit for KYC Review'}
                </button>
              )}
            </div>
          </div>
        </section>
      </form>
    </div>
  )
}
