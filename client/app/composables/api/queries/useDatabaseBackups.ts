import { useQuery } from '@tanstack/vue-query'

export interface DatabaseBackup {
  name: string
  type: 'auto' | 'manual'
  size: number
  size_human: string
  created_at: string
  /** Relative, signed, time-limited path — prepend the backend origin to use. */
  download_url: string
}

export interface BackupGenerationState {
  active: boolean
  type?: 'auto' | 'manual'
  started_by?: string | null
  started_at?: string
}

export interface DatabaseBackupsResponse {
  data: DatabaseBackup[]
  meta: {
    interval_seconds: number
    max_auto: number
  }
  /** Shared server-side busy state — null when idle. */
  generating: BackupGenerationState | null
}

export function useDatabaseBackups() {
  const { $api } = useNuxtApp()

  return useQuery<DatabaseBackupsResponse>({
    queryKey: ['database-backups'],
    queryFn: () => $api<DatabaseBackupsResponse>('/database-backups'),
  })
}
