/**
 * Shape returned by the per-entity `/{resource}/{id}/audit-trails` endpoint.
 * Carries the creator + timestamp metadata (moved out of the main detail
 * payload) plus the full event list for rendering in `SharedAuditLog`.
 */
export interface AuditTrailEvent {
  id: number
  action: string
  user: { id: number; name: string } | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  metadata: Record<string, unknown> | null
  created_at: string
  auditable_type?: string | null
  auditable_id?: number | string | null
}

export interface AuditTrailResponse {
  creator: { id: number; name: string; code: string } | null
  created_at: string | null
  updated_at: string | null
  events: AuditTrailEvent[]
}
