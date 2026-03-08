import { useState } from 'react'
import type { FormEvent } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

export function LoginPage() {
  const [email, setEmail] = useState('merchant@platform.test')
  const [password, setPassword] = useState('password')
  const [error, setError] = useState<string | null>(null)
  const [isSubmitting, setIsSubmitting] = useState(false)

  const { login } = useAuth()
  const navigate = useNavigate()

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    setError(null)
    setIsSubmitting(true)

    try {
      const session = await login(email, password)
      const isPlatformAdmin = Boolean(session.user?.is_platform_admin)
      const activeOrganization = session.organizations?.[0]
      const requiresOnboarding = !isPlatformAdmin && (!activeOrganization || activeOrganization.onboarding_status !== 'completed')

      if (requiresOnboarding) {
        navigate('/onboarding')
      } else {
        navigate(isPlatformAdmin ? '/admin/transactions' : '/dashboard')
      }
    } catch {
      setError('Unable to login. Check credentials and backend status.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-transparent px-4 py-10">
      <div className="w-full max-w-md rounded-3xl border border-[var(--border)] bg-white p-8 shadow-2xl">
        <p className="text-xs uppercase tracking-[0.24em] text-teal-700">Bangladesh Billing</p>
        <h1 className="mt-2 text-3xl font-bold text-slate-900">Merchant Dashboard</h1>
        <p className="mt-2 text-sm text-slate-500">Platform-owned SSLCommerz orchestration for subscriptions and invoices.</p>

        <form className="mt-6 space-y-4" onSubmit={handleSubmit}>
          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Email</span>
            <input
              className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
              type="email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              required
            />
          </label>

          <label className="block">
            <span className="mb-1 block text-sm text-slate-600">Password</span>
            <input
              className="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
              type="password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              required
            />
          </label>

          {error ? <p className="text-sm text-rose-600">{error}</p> : null}

          <button
            type="submit"
            disabled={isSubmitting}
            className="w-full rounded-xl bg-teal-700 px-4 py-3 text-sm font-semibold text-white hover:bg-teal-600 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {isSubmitting ? 'Signing in...' : 'Sign in'}
          </button>
        </form>
      </div>
    </div>
  )
}
