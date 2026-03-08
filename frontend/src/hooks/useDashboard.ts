import { useQuery } from '@tanstack/react-query'
import { useAuth } from '../context/AuthContext'
import { api } from '../lib/api'

export function useDashboardOverview() {
  const { activeOrganizationId } = useAuth()

  return useQuery({
    queryKey: ['dashboard-overview', activeOrganizationId],
    queryFn: async () => {
      const response = await api.get('/dashboard/overview')
      return response.data.data
    },
  })
}

export function useAnalytics() {
  const { activeOrganizationId } = useAuth()

  return useQuery({
    queryKey: ['analytics', activeOrganizationId],
    queryFn: async () => {
      const response = await api.get('/dashboard/analytics')
      return response.data
    },
  })
}
