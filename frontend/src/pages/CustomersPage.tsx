import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { PageHeader } from '../components/ui/PageHeader'
import { TableCard } from '../components/ui/TableCard'
import { LoadingState } from '../components/ui/LoadingState'
import { EmptyState } from '../components/ui/EmptyState'
import { api } from '../lib/api'

export function CustomersPage() {
  const queryClient = useQueryClient()
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [phone, setPhone] = useState('')

  const customersQuery = useQuery({
    queryKey: ['customers'],
    queryFn: async () => {
      const response = await api.get('/dashboard/customers')
      return response.data.data
    },
  })

  const createMutation = useMutation({
    mutationFn: async () => api.post('/dashboard/customers', { name, email, phone }),
    onSuccess: () => {
      setName('')
      setEmail('')
      setPhone('')
      queryClient.invalidateQueries({ queryKey: ['customers'] })
    },
  })

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    createMutation.mutate()
  }

  return (
    <div>
      <PageHeader title="Customers" subtitle="Create and manage merchant customers." />

      <form onSubmit={handleSubmit} className="mb-6 grid gap-3 rounded-2xl border border-[var(--border)] bg-white p-4 md:grid-cols-4">
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Name" value={name} onChange={(event) => setName(event.target.value)} required />
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Email" value={email} onChange={(event) => setEmail(event.target.value)} />
        <input className="rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Phone" value={phone} onChange={(event) => setPhone(event.target.value)} />
        <button className="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-600" type="submit" disabled={createMutation.isPending}>
          {createMutation.isPending ? 'Saving...' : 'Add Customer'}
        </button>
      </form>

      {customersQuery.isLoading ? <LoadingState /> : null}

      {!customersQuery.isLoading && customersQuery.data?.length === 0 ? <EmptyState message="No customers yet." /> : null}

      {customersQuery.data?.length ? (
        <TableCard>
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-slate-600">
              <tr>
                <th className="px-4 py-3">Name</th>
                <th className="px-4 py-3">Email</th>
                <th className="px-4 py-3">Phone</th>
                <th className="px-4 py-3">Created</th>
              </tr>
            </thead>
            <tbody>
              {customersQuery.data.map((customer: any) => (
                <tr key={customer.id} className="border-t border-slate-100">
                  <td className="px-4 py-3 font-medium">{customer.name}</td>
                  <td className="px-4 py-3">{customer.email || '—'}</td>
                  <td className="px-4 py-3">{customer.phone || '—'}</td>
                  <td className="px-4 py-3">{new Date(customer.created_at).toLocaleDateString('en-BD')}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </TableCard>
      ) : null}
    </div>
  )
}
