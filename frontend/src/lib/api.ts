import axios from 'axios'
import { authStorage } from './storage'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api',
})

api.interceptors.request.use((config) => {
  const token = authStorage.getToken()
  const organizationId = authStorage.getOrganizationId()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  if (organizationId) {
    config.headers['X-Organization-ID'] = organizationId
  }

  return config
})
