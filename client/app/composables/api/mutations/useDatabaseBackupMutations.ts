import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type { BackupGenerationState } from '../queries/useDatabaseBackups'

export function useDatabaseBackupMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const invalidate = () =>
    queryClient.invalidateQueries({ queryKey: ['database-backups'] })

  // Returns 202 with the busy state — the dump runs on the queue and completion
  // arrives via the Reverb 'backup.status' broadcast, not this response.
  const createMutation = useMutation({
    mutationFn: () => $api<BackupGenerationState>('/database-backups', { method: 'POST' }),
    onSuccess: invalidate,
  })

  const removeMutation = useMutation({
    mutationFn: (name: string) =>
      $api(`/database-backups/${name}`, { method: 'DELETE' }),
    onSuccess: invalidate,
  })

  return {
    create: createMutation.mutateAsync,
    isCreating: createMutation.isPending,
    remove: removeMutation.mutateAsync,
    isRemoving: removeMutation.isPending,
  }
}
