/**
 * RBAC (roles, permissions, users) API payload types.
 *
 * A permission KEY is `"{resource}.{action}"`, e.g. `sales-invoices.post`.
 */

export interface Role {
  id: number
  code: string
  name: string
  is_superadmin: boolean
  users_count: number
  /** Granted permission keys. `['*']` for superadmin (implicit-all) roles. */
  permissions: string[]
}

export interface RbacResource {
  resource: string
  /** Actions this resource declares (subset of the catalog's canonical actions). */
  actions: string[]
}

export interface RbacGroup {
  /** Permission group / matrix tab: Maintenance, Transaction, Accounting, System, Reports. */
  group: string
  resources: RbacResource[]
}

export interface RbacCatalog {
  groups: RbacGroup[]
  /** Canonical action column order. */
  actions: string[]
}

export interface UserListItem {
  id: number
  code: string
  name: string
  email: string | null
  level: string | null
  is_active: boolean
  role_id: number | null
  role: { id: number; code: string; name: string } | null
}

/** A single per-user permission override relative to the role baseline. */
export interface UserOverride {
  key: string
  granted: boolean
}

export interface UserDetail {
  user: UserListItem
  overrides: UserOverride[]
  abilities: string[]
}

export interface UserListParams {
  page: number
  per_page: number
  search?: string
  role_id?: number | string | null
  is_active?: number | string | null
  [key: string]: unknown
}

export interface CreateUserPayload {
  code: string
  name: string
  email?: string | null
  role_id?: number | null
  password: string
  is_active?: boolean
}

export interface UpdateUserPayload {
  name?: string
  email?: string | null
  role_id?: number | null
  is_active?: boolean
}
