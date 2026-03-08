import { Navigate, Outlet, Route, Routes, useLocation } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { useAuth } from './context/AuthContext'
import { AppLayout } from './components/layout/AppLayout'
import { LoadingState } from './components/ui/LoadingState'
import { api } from './lib/api'
import { LoginPage } from './pages/LoginPage'
import { OverviewPage } from './pages/OverviewPage'
import { CustomersPage } from './pages/CustomersPage'
import { PlansPage } from './pages/PlansPage'
import { SubscriptionsPage } from './pages/SubscriptionsPage'
import { InvoicesPage } from './pages/InvoicesPage'
import { PaymentLinksPage } from './pages/PaymentLinksPage'
import { TransactionsPage } from './pages/TransactionsPage'
import { ApiKeysPage } from './pages/ApiKeysPage'
import { WebhooksPage } from './pages/WebhooksPage'
import { IntegrationsPage } from './pages/IntegrationsPage'
import { BalancesPage } from './pages/BalancesPage'
import { SettingsPage } from './pages/SettingsPage'
import { AnalyticsPage } from './pages/AnalyticsPage'
import { OnboardingPage } from './pages/OnboardingPage'
import { AdminMerchantsPage } from './pages/AdminMerchantsPage'
import { AdminTransactionsPage } from './pages/AdminTransactionsPage'
import { AdminGatewayFeesPage } from './pages/AdminGatewayFeesPage'

function ProtectedRoute({ children }: { children: React.ReactNode }) {
  const { isAuthenticated, isLoadingSession } = useAuth()

  if (isLoadingSession) {
    return <LoadingState />
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />
  }

  return <>{children}</>
}

function OnboardingGate() {
  const { isPlatformAdmin, organizations, activeOrganizationId, isLoadingSession } = useAuth()
  const location = useLocation()

  const onboardingStatusQuery = useQuery({
    queryKey: ['onboarding-gate-status', activeOrganizationId],
    queryFn: async () => (await api.get('/dashboard/onboarding/status')).data.data,
    enabled: !isPlatformAdmin && !isLoadingSession,
  })

  if (isPlatformAdmin) {
    return <Outlet />
  }

  if (isLoadingSession || onboardingStatusQuery.isLoading) {
    return <LoadingState />
  }

  const activeOrganization =
    organizations.find((organization) => String(organization.id) === activeOrganizationId) ?? organizations[0]
  const fallbackOnboardingRequired = !activeOrganization || activeOrganization.onboarding_status !== 'completed'
  const onboardingRequired = onboardingStatusQuery.data?.onboarding_required ?? fallbackOnboardingRequired

  if (onboardingRequired && location.pathname !== '/onboarding') {
    return <Navigate to="/onboarding" replace />
  }

  if (!onboardingRequired && location.pathname === '/onboarding') {
    return <Navigate to="/dashboard" replace />
  }

  return <Outlet />
}

function HomeRedirect() {
  const { isPlatformAdmin } = useAuth()

  return <Navigate to={isPlatformAdmin ? '/admin/transactions' : '/dashboard'} replace />
}

function MerchantOnlyRoute({ children }: { children: React.ReactNode }) {
  const { isPlatformAdmin } = useAuth()

  if (isPlatformAdmin) {
    return <Navigate to="/admin/transactions" replace />
  }

  return <>{children}</>
}

function AdminOnlyRoute({ children }: { children: React.ReactNode }) {
  const { isPlatformAdmin } = useAuth()

  if (!isPlatformAdmin) {
    return <Navigate to="/dashboard" replace />
  }

  return <>{children}</>
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />

      <Route
        element={
          <ProtectedRoute>
            <OnboardingGate />
          </ProtectedRoute>
        }
      >
        <Route path="/onboarding" element={<OnboardingPage />} />

        <Route element={<AppLayout />}>
          <Route path="/" element={<HomeRedirect />} />

          <Route
            path="/dashboard"
            element={
              <MerchantOnlyRoute>
                <OverviewPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/customers"
            element={
              <MerchantOnlyRoute>
                <CustomersPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/plans"
            element={
              <MerchantOnlyRoute>
                <PlansPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/subscriptions"
            element={
              <MerchantOnlyRoute>
                <SubscriptionsPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/invoices"
            element={
              <MerchantOnlyRoute>
                <InvoicesPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/payment-links"
            element={
              <MerchantOnlyRoute>
                <PaymentLinksPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/transactions"
            element={
              <MerchantOnlyRoute>
                <TransactionsPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/api-keys"
            element={
              <MerchantOnlyRoute>
                <ApiKeysPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/webhooks"
            element={
              <MerchantOnlyRoute>
                <WebhooksPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/integrations"
            element={
              <MerchantOnlyRoute>
                <IntegrationsPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/balances"
            element={
              <MerchantOnlyRoute>
                <BalancesPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/settings"
            element={
              <MerchantOnlyRoute>
                <SettingsPage />
              </MerchantOnlyRoute>
            }
          />
          <Route
            path="/analytics"
            element={
              <MerchantOnlyRoute>
                <AnalyticsPage />
              </MerchantOnlyRoute>
            }
          />

          <Route
            path="/admin/merchants"
            element={
              <AdminOnlyRoute>
                <AdminMerchantsPage />
              </AdminOnlyRoute>
            }
          />
          <Route
            path="/admin/transactions"
            element={
              <AdminOnlyRoute>
                <AdminTransactionsPage />
              </AdminOnlyRoute>
            }
          />
          <Route
            path="/admin/gateway-fees"
            element={
              <AdminOnlyRoute>
                <AdminGatewayFeesPage />
              </AdminOnlyRoute>
            }
          />
        </Route>
      </Route>
    </Routes>
  )
}
