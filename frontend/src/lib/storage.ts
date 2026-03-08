const TOKEN_KEY = 'bd_billing_token'
const ORG_ID_KEY = 'bd_billing_org_id'

export const authStorage = {
  getToken: () => localStorage.getItem(TOKEN_KEY),
  setToken: (token: string) => localStorage.setItem(TOKEN_KEY, token),
  clearToken: () => localStorage.removeItem(TOKEN_KEY),
  getOrganizationId: () => localStorage.getItem(ORG_ID_KEY),
  setOrganizationId: (organizationId: string) => localStorage.setItem(ORG_ID_KEY, organizationId),
  clearOrganizationId: () => localStorage.removeItem(ORG_ID_KEY),
  clearSession: () => {
    localStorage.removeItem(TOKEN_KEY)
    localStorage.removeItem(ORG_ID_KEY)
  },
}
