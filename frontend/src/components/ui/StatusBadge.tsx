import clsx from 'clsx'

export function StatusBadge({ status }: { status: string }) {
  const normalized = status.toLowerCase()

  return (
    <span
      className={clsx('inline-flex rounded-full px-2.5 py-1 text-xs font-semibold tracking-wide', {
        'bg-emerald-100 text-emerald-800': ['paid', 'active', 'succeeded', 'completed', 'approved', 'kyc_approved', 'ready'].includes(normalized),
        'bg-amber-100 text-amber-800': ['open', 'pending', 'past_due', 'trialing', 'initiated', 'kyc_pending', 'under_review'].includes(normalized),
        'bg-rose-100 text-rose-800': ['failed', 'canceled', 'expired', 'unpaid', 'rejected', 'kyc_rejected'].includes(normalized),
        'bg-slate-100 text-slate-700': !['paid', 'active', 'succeeded', 'completed', 'approved', 'kyc_approved', 'ready', 'open', 'pending', 'past_due', 'trialing', 'initiated', 'kyc_pending', 'under_review', 'failed', 'canceled', 'expired', 'unpaid', 'rejected', 'kyc_rejected'].includes(normalized),
      })}
    >
      {status}
    </span>
  )
}
