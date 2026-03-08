import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { api } from '../lib/api'
import { authStorage } from '../lib/storage'

export type Organization = {
  id: number
  name: string
  slug: string
  status: string
  onboarding_status: 'pending' | 'kyc_pending' | 'completed' | 'rejected'
  platform_fee_percent?: string
  gateway_fee_percent?: string
}

type User = {
  id: number
  name: string
  email: string
  is_platform_admin: boolean
}

type SessionPayload = {
  user: User
  organizations: Organization[]
}

type AuthContextType = {
  token: string | null
  user: User | null
  organizations: Organization[]
  activeOrganizationId: string | null
  login: (email: string, password: string) => Promise<SessionPayload>
  logout: () => Promise<void>
  refreshSession: () => Promise<void>
  setActiveOrganizationId: (organizationId: string | null) => void
  isAuthenticated: boolean
  isPlatformAdmin: boolean
  isLoadingSession: boolean
}

const AuthContext = createContext<AuthContextType | null>(null)

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [token, setToken] = useState<string | null>(authStorage.getToken())
  const [user, setUser] = useState<User | null>(null)
  const [organizations, setOrganizations] = useState<Organization[]>([])
  const [activeOrganizationId, setActiveOrganizationIdState] = useState<string | null>(authStorage.getOrganizationId())
  const [isLoadingSession, setIsLoadingSession] = useState<boolean>(Boolean(authStorage.getToken()))

  const setActiveOrganizationId = useCallback((organizationId: string | null) => {
    setActiveOrganizationIdState(organizationId)

    if (organizationId) {
      authStorage.setOrganizationId(organizationId)
    } else {
      authStorage.clearOrganizationId()
    }
  }, [])

  const applySession = useCallback(
    (payload: SessionPayload) => {
      setUser(payload.user)
      setOrganizations(payload.organizations ?? [])

      const existing = authStorage.getOrganizationId()
      const hasExisting = existing && payload.organizations.some((organization) => String(organization.id) === existing)
      const nextOrganizationId = hasExisting ? existing : payload.organizations[0] ? String(payload.organizations[0].id) : null

      setActiveOrganizationId(nextOrganizationId)
    },
    [setActiveOrganizationId],
  )

  const clearSession = useCallback(() => {
    setToken(null)
    setUser(null)
    setOrganizations([])
    setActiveOrganizationIdState(null)
    authStorage.clearSession()
  }, [])

  const refreshSession = useCallback(async () => {
    if (!authStorage.getToken()) {
      return
    }

    setIsLoadingSession(true)

    try {
      const response = await api.get('/auth/me')
      applySession({
        user: response.data.user,
        organizations: response.data.organizations ?? [],
      })
    } catch {
      clearSession()
    } finally {
      setIsLoadingSession(false)
    }
  }, [applySession, clearSession])

  const login = useCallback(
    async (email: string, password: string) => {
      const response = await api.post('/auth/login', { email, password, device_name: 'merchant-dashboard' })
      const authToken = response.data.token as string
      const payload: SessionPayload = {
        user: response.data.user,
        organizations: response.data.organizations ?? [],
      }

      setToken(authToken)
      authStorage.setToken(authToken)
      applySession(payload)

      return payload
    },
    [applySession],
  )

  const logout = useCallback(async () => {
    try {
      await api.post('/auth/logout')
    } catch {
      // Ignore API failures and clear local session anyway.
    }

    clearSession()
  }, [clearSession])

  useEffect(() => {
    if (!token) {
      setIsLoadingSession(false)
      return
    }

    void refreshSession()
  }, [token, refreshSession])

  const value = useMemo(
    () => ({
      token,
      user,
      organizations,
      activeOrganizationId,
      login,
      logout,
      refreshSession,
      setActiveOrganizationId,
      isAuthenticated: Boolean(token),
      isPlatformAdmin: Boolean(user?.is_platform_admin),
      isLoadingSession,
    }),
    [token, user, organizations, activeOrganizationId, login, logout, refreshSession, setActiveOrganizationId, isLoadingSession],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth must be used within AuthProvider')
  }

  return context
}
