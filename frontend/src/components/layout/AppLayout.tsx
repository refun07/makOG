import { BarChart3, CreditCard, KeyRound, Layers3, Link2, PieChart, Settings, ShieldCheck, Store, Users, WalletCards, Webhook } from 'lucide-react'
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'

const merchantNavItems = [
  { to: '/dashboard', label: 'Overview', icon: BarChart3 },
  { to: '/customers', label: 'Customers', icon: Users },
  { to: '/plans', label: 'Plans', icon: Layers3 },
  { to: '/subscriptions', label: 'Subscriptions', icon: CreditCard },
  { to: '/invoices', label: 'Invoices', icon: WalletCards },
  { to: '/payment-links', label: 'Payment Links', icon: Link2 },
  { to: '/transactions', label: 'Transactions', icon: CreditCard },
  { to: '/api-keys', label: 'API Keys', icon: KeyRound },
  { to: '/webhooks', label: 'Webhooks', icon: Webhook },
  { to: '/integrations', label: 'Integrations', icon: Layers3 },
  { to: '/balances', label: 'Balances', icon: WalletCards },
  { to: '/analytics', label: 'Analytics', icon: PieChart },
  { to: '/settings', label: 'Settings', icon: Settings },
]

const adminNavItems = [
  { to: '/admin/transactions', label: 'Transactions', icon: CreditCard },
  { to: '/admin/merchants', label: 'Merchants', icon: Store },
  { to: '/admin/gateway-fees', label: 'Gateway Fees', icon: Settings },
]

export function AppLayout() {
  const { logout, user, organizations, activeOrganizationId, setActiveOrganizationId, isPlatformAdmin } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const navItems = isPlatformAdmin ? adminNavItems : merchantNavItems
  const initials = (user?.name ?? 'Merchant')
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? '')
    .join('')
  const isNavItemActive = (to: string) => location.pathname === to || location.pathname.startsWith(`${to}/`)

  return (
    <div className="min-h-screen bg-transparent px-3 py-4 md:p-6">
      <div className="mx-auto grid max-w-7xl gap-4 md:grid-cols-[300px_1fr]">
        <aside className="rounded-3xl border border-slate-200/80 bg-white/90 p-4 shadow-[0_8px_24px_-16px_rgba(15,23,42,0.25)] backdrop-blur">
          <div className="mb-4 rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-3">
            <p className="text-[11px] font-semibold uppercase tracking-[0.18em] text-[var(--brand-dark)]">BD Billing</p>
            <div className="mt-3 flex items-center gap-3">
              <div className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--brand)] text-sm font-bold text-white">
                {initials}
              </div>
              <div className="min-w-0">
                <p className="truncate text-sm font-semibold text-slate-900">{user?.name}</p>
                <div className="mt-1 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                  <ShieldCheck size={11} />
                  {isPlatformAdmin ? 'Platform Admin' : 'Merchant'}
                </div>
              </div>
            </div>
          </div>

          {organizations.length > 0 ? (
            <div className="mb-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
              <label className="mb-2 block text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Workspace</label>
              <select
                className="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none"
                value={activeOrganizationId ?? ''}
                onChange={(event) => setActiveOrganizationId(event.target.value || null)}
              >
                {organizations.map((organization) => (
                  <option key={organization.id} value={organization.id}>
                    {organization.name}
                  </option>
                ))}
              </select>
            </div>
          ) : null}

          <div className="mb-2 px-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">Navigation</div>
          <nav className="space-y-1.5">
            {navItems.map((item) => (
              (() => {
                const active = isNavItemActive(item.to)

                return (
                  <NavLink
                    key={item.to}
                    to={item.to}
                    className={`group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition ${
                      active
                        ? 'bg-[var(--brand)] text-white shadow-[0_12px_24px_-16px_rgba(15,118,110,0.85)]'
                        : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                    }`}
                  >
                    <span
                      className={`inline-flex h-7 w-7 items-center justify-center rounded-lg transition ${
                        active
                          ? 'bg-white/20 text-white'
                          : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:text-slate-700'
                      }`}
                    >
                      <item.icon size={15} />
                    </span>
                    <span className={active ? 'text-white' : 'text-slate-900'}>{item.label}</span>
                  </NavLink>
                )
              })()
            ))}
          </nav>

          <button
            type="button"
            className="mt-6 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
            onClick={async () => {
              await logout()
              navigate('/login')
            }}
          >
            Logout
          </button>
        </aside>

        <main className="rounded-3xl border border-slate-200/80 bg-white/95 p-5 shadow-[0_8px_24px_-16px_rgba(15,23,42,0.2)] md:p-8">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
