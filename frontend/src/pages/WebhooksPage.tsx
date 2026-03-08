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

export function WebhooksPage() {
  const queryClient = useQueryClient()
  const [url, setUrl] = useState('https://merchant.example/webhooks')

  const webhooksQuery = useQuery({
    queryKey: ['webhooks'],
    queryFn: async () => (await api.get('/dashboard/webhooks')).data.data,
  })

  const createMutation = useMutation({
    mutationFn: async () => api.post('/dashboard/webhooks', { url, status: 'active', events: ['payment.succeeded', 'payment.failed', 'invoice.paid'] }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['webhooks'] }),
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="Webhooks" subtitle="Merchant webhook endpoints and delivery logs with retries/backoff." />

      <form onSubmit={handleSubmit} className="mb-6 flex gap-3 rounded-2xl border border-[var(--border)] bg-white p-4">
        <input className="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm" value={url} onChange={(event) => setUrl(event.target.value)} placeholder="Webhook URL" required />
        <button className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600" type="submit">
          Save Endpoint
        </button>
      </form>

      {webhooksQuery.isLoading ? <LoadingState /> : null}
      {!webhooksQuery.isLoading && webhooksQuery.data?.length === 0 ? <EmptyState message="No webhook endpoints configured yet." /> : null}

      {webhooksQuery.data?.length ? (
        <div className="space-y-4">
          {webhooksQuery.data.map((endpoint: any) => (
            <div key={endpoint.id} className="rounded-2xl border border-[var(--border)] bg-white p-4">
              <div className="mb-3 flex items-center justify-between">
                <div>
                  <p className="text-sm font-semibold text-slate-900">{endpoint.url}</p>
                  <p className="text-xs text-slate-500">Events: {(endpoint.events ?? []).join(', ') || 'all'}</p>
                </div>
                <StatusBadge status={endpoint.status} />
              </div>

              <TableCard>
                <table className="w-full text-left text-xs">
                  <thead className="bg-slate-50 text-slate-600">
                    <tr>
                      <th className="px-4 py-2">Event</th>
                      <th className="px-4 py-2">Status</th>
                      <th className="px-4 py-2">Attempt</th>
                      <th className="px-4 py-2">Response</th>
                      <th className="px-4 py-2">Created</th>
                    </tr>
                  </thead>
                  <tbody>
                    {(endpoint.deliveries ?? []).map((delivery: any) => (
                      <tr key={delivery.id} className="border-t border-slate-100">
                        <td className="px-4 py-2">{delivery.event_name}</td>
                        <td className="px-4 py-2"><StatusBadge status={delivery.status} /></td>
                        <td className="px-4 py-2">{delivery.attempt}</td>
                        <td className="px-4 py-2">{delivery.response_status || '—'}</td>
                        <td className="px-4 py-2">{formatDate(delivery.created_at)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </TableCard>
            </div>
          ))}
        </div>
      ) : null}
    </div>
  )
}
