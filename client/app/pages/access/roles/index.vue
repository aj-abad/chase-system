<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <div class="flex items-center gap-2">
        <UIBackButton to="/access/users" />
        <h1 class="text-lg font-semibold">Roles &amp; Permissions</h1>
      </div>
    </header>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table
        class="w-full text-sm transition-opacity duration-150"
        :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-black/60">Code</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Name</th>
            <th class="px-4 py-3 text-right font-medium text-black/60">Users</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Access</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="4" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="role in roles"
            :key="role.id"
            class="bg-white border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            @click="navigateTo(`/access/roles/${role.id}`)">
            <td class="px-4 py-3 font-mono text-xs">{{ role.code }}</td>
            <td class="px-4 py-3">{{ role.name }}</td>
            <td class="px-4 py-3 text-right tabular-nums text-black/60">{{ role.users_count }}</td>
            <td class="px-4 py-3">
              <span
                v-if="role.is_superadmin"
                class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2 py-0.5 text-[11px] font-medium text-amber-800">
                <PhCrown class="size-3" weight="fill" />
                Superadmin
              </span>
              <span v-else class="text-xs text-black/50 tabular-nums">
                {{ role.permissions.length }} permissions
              </span>
            </td>
          </tr>
          <tr v-if="!isLoading && roles.length === 0">
            <td colspan="4" class="px-4 py-8 text-center text-black/40">No roles found.</td>
          </tr>
        </tbody>
      </table>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhCrown } from "@phosphor-icons/vue";

definePageMeta({ permission: "roles.view" });

const { data, isLoading, isFetching } = useRoles();
const roles = computed(() => data.value ?? []);
</script>
