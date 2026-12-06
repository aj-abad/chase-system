import { useMutation, useQueryClient } from '@tanstack/vue-query'
import type {
  CreateUserPayload,
  UpdateUserPayload,
  UserListItem,
  UserOverride,
} from '../types/rbac'

export function useUserMutations() {
  const { $api } = useNuxtApp()
  const queryClient = useQueryClient()

  // Prefix invalidation covers both the paginated list (`['users','list',…]`)
  // and single-user detail (`['users', id]`) queries.
  const invalidateUsers = () => queryClient.invalidateQueries({ queryKey: ['users'] })

  const createMutation = useMutation({
    mutationFn: (payload: CreateUserPayload) =>
      $api<UserListItem>('/users', { method: 'POST', body: payload }),
    onSuccess: invalidateUsers,
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number | string; payload: UpdateUserPayload }) =>
      $api<UserListItem>(`/users/${id}`, { method: 'PUT', body: payload }),
    onSuccess: invalidateUsers,
  })

  const passwordMutation = useMutation({
    mutationFn: ({ id, password }: { id: number | string; password: string }) =>
      $api<{ message: string }>(`/users/${id}/password`, { method: 'PUT', body: { password } }),
  })

  // Replaces the user's entire override set (send the full list every time).
  const permissionsMutation = useMutation({
    mutationFn: ({ id, overrides }: { id: number | string; overrides: UserOverride[] }) =>
      $api<{ abilities: string[] }>(`/users/${id}/permissions`, {
        method: 'PUT',
        body: { overrides },
      }),
    onSuccess: () => {
      invalidateUsers()
      // If the edited user is the current user, refresh their abilities.
      queryClient.invalidateQueries({ queryKey: ['auth', 'user'] })
    },
  })

  return {
    /** Create a user. Requires `users.create`. */
    createUser: (payload: CreateUserPayload) => createMutation.mutateAsync(payload),
    isCreatingUser: createMutation.isPending,

    /** Update a user's basic fields. Requires `users.edit`. */
    updateUser: (id: number | string, payload: UpdateUserPayload) =>
      updateMutation.mutateAsync({ id, payload }),
    isUpdatingUser: updateMutation.isPending,

    /** Set a user's password. Requires `users.edit`. */
    setUserPassword: (userId: number | string, password: string) =>
      passwordMutation.mutateAsync({ id: userId, password }),
    isSettingPassword: passwordMutation.isPending,

    /** Replace a user's permission overrides. Requires `users.edit`. */
    updateUserPermissions: (userId: number | string, overrides: UserOverride[]) =>
      permissionsMutation.mutateAsync({ id: userId, overrides }),
    isUpdatingPermissions: permissionsMutation.isPending,
  }
}
