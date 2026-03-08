import type { ReactNode } from 'react'

export function TableCard({ children }: { children: ReactNode }) {
  return <div className="overflow-hidden rounded-2xl border border-[var(--border)] bg-white shadow-sm">{children}</div>
}
