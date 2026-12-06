import { useMutation, useQueryClient } from '@tanstack/vue-query'

/** Self-service account mutations for the signed-in user. */
export function useAccountMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  const changePasswordMutation = useMutation({
    mutationFn: (body: { password: string; current_password?: string }) =>
      $api<{ message: string }>('/user/change-password', { method: 'POST', body }),
    // Await the refetch so `must_change_password` is cleared before callers navigate.
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['auth', 'user'] }),
  })

  return {
    /**
     * Change the signed-in user's password. `currentPassword` is required for a
     * voluntary change and omitted for a forced reset.
     */
    changePassword: (password: string, currentPassword?: string) =>
      changePasswordMutation.mutateAsync(
        currentPassword ? { password, current_password: currentPassword } : { password },
      ),
    isChangingPassword: changePasswordMutation.isPending,
    changePasswordError: changePasswordMutation.error,
  }
}
