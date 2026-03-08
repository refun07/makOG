import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { EmptyState } from '../components/ui/EmptyState'
import { LoadingState } from '../components/ui/LoadingState'
import { PageHeader } from '../components/ui/PageHeader'
import { StatusBadge } from '../components/ui/StatusBadge'
import { TableCard } from '../components/ui/TableCard'
import { api } from '../lib/api'
import { formatDate } from '../lib/format'

export function ApiKeysPage() {
  const queryClient = useQueryClient()
  const [name, setName] = useState('Server Key')
  const [latestSecret, setLatestSecret] = useState<string | null>(null)
  const [copiedHeader, setCopiedHeader] = useState(false)

  const keysQuery = useQuery({
    queryKey: ['api-keys'],
    queryFn: async () => (await api.get('/dashboard/api-keys')).data.data,
  })

  const createMutation = useMutation({
    mutationFn: async () => api.post('/dashboard/api-keys', { name }),
    onSuccess: (response) => {
      setLatestSecret(response.data.secret_key)
      queryClient.invalidateQueries({ queryKey: ['api-keys'] })
    },
  })

  const rotateMutation = useMutation({
    mutationFn: async (id: number) => api.post(`/dashboard/api-keys/${id}/rotate`),
    onSuccess: (response) => {
      setLatestSecret(response.data.secret_key)
      queryClient.invalidateQueries({ queryKey: ['api-keys'] })
    },
  })

  const revokeMutation = useMutation({
    mutationFn: async (id: number) => api.post(`/dashboard/api-keys/${id}/revoke`),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['api-keys'] }),
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="API Keys" subtitle="Generate, rotate, and revoke merchant integration keys." />

      <form onSubmit={handleSubmit} className="mb-4 flex gap-3 rounded-2xl border border-[var(--border)] bg-white p-4">
        <input className="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm" value={name} onChange={(event) => setName(event.target.value)} placeholder="Key name" required />
        <button className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600" type="submit" disabled={createMutation.isPending}>
          Create Key
        </button>
      </form>

      {latestSecret ? (
        <div className="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
          <p className="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">Secret Key (show once)</p>
          <code className="mt-2 block break-all text-sm text-emerald-900">{latestSecret}</code>
          <button
            type="button"
            className="mt-2 rounded-lg border border-emerald-300 bg-white px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
            onClick={async () => {
              await navigator.clipboard.writeText(`Authorization: Bearer ${latestSecret}`)
              setCopiedHeader(true)
              setTimeout(() => setCopiedHeader(false), 1200)
            }}
          >
            {copiedHeader ? 'Copied header' : 'Copy Authorization header'}
          </button>
        </div>
      ) : null}

      {keysQuery.isLoading ? <LoadingState /> : null}
      {!keysQuery.isLoading && keysQuery.data?.length === 0 ? <EmptyState message="No API keys yet." /> : null}

      {keysQuery.data?.length ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Name</th>
                <th className="px-4 py-3">Prefix</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Last Used</th>
                <th className="px-4 py-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              {keysQuery.data.map((key: any) => (
                <tr key={key.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-medium">{key.name}</td>
                  <td className="px-4 py-3 font-mono text-xs">{key.key_prefix}</td>
                  <td className="px-4 py-3"><StatusBadge status={key.revoked_at ? 'revoked' : 'active'} /></td>
                  <td className="px-4 py-3">{formatDate(key.last_used_at)}</td>
                  <td className="px-4 py-3">
                    <div className="flex gap-2">
                      <button className="rounded-lg border border-slate-300 px-2 py-1 text-xs" onClick={() => rotateMutation.mutate(key.id)}>
                        Rotate
                      </button>
                      <button className="rounded-lg border border-rose-300 px-2 py-1 text-xs text-rose-700" onClick={() => revokeMutation.mutate(key.id)}>
                        Revoke
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
