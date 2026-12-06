import { useMutation, useQueryClient } from '@tanstack/vue-query'

export function useRoleMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const updatePermissionsMutation = useMutation({
    mutationFn: ({ roleId, permissions }: { roleId: number | string; permissions: string[] }) =>
      $api<{ permissions: string[] }>(`/roles/${roleId}/permissions`, {
        method: 'PUT',
        body: { permissions },
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['roles'] })
      // A role's permission set changes the effective abilities of its users.
      queryClient.invalidateQueries({ queryKey: ['users'] })
      queryClient.invalidateQueries({ queryKey: ['auth', 'user'] })
    },
  })

  return {
    /** Replace a role's full permission set. Requires `roles.edit`. */
    updateRolePermissions: (roleId: number | string, keys: string[]) =>
      updatePermissionsMutation.mutateAsync({ roleId, permissions: keys }),
    isUpdatingPermissions: updatePermissionsMutation.isPending,
  }
}
