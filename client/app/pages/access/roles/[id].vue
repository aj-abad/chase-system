<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea>
      <header
        class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-black/10 bg-zinc-100/80 px-6 py-3 backdrop-blur">
        <div class="flex items-center gap-2 min-w-0">
          <UIBackButton to="/access/roles" />
          <div class="min-w-0">
            <h1 class="truncate text-lg font-semibold">{{ role?.name || "Role" }}</h1>
            <p v-if="role" class="font-mono text-xs text-black/50">{{ role.code }}</p>
          </div>
        </div>
        <UIButton v-if="canEdit" :disabled="isUpdatingPermissions || !isDirty" @click="save">
          <template #prepend><PhFloppyDisk weight="bold" /></template>
          {{ isUpdatingPermissions ? "Saving..." : "Save" }}
        </UIButton>
      </header>

      <div class="space-y-4 px-6 py-4">
        <div v-if="isLoading" class="py-12 text-center text-sm text-black/40">Loading...</div>
        <div v-else-if="!role" class="py-12 text-center text-sm text-black/40">
          Role not found.
        </div>

        <template v-else>
          <div
            v-if="role.is_superadmin"
            class="flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3">
            <PhCrown class="mt-0.5 size-5 shrink-0 text-amber-700" weight="fill" />
            <div class="text-sm">
              <p class="font-medium text-amber-900">Full access — superadmin</p>
              <p class="text-amber-800/80">
                This role implicitly holds every permission and cannot be edited.
              </p>
            </div>
          </div>
          <p v-else-if="!canEdit" class="text-sm text-black/50">
            You don't have permission to edit roles. The matrix below is read-only.
          </p>

          <AccessPermissionMatrix
            mode="role"
            :catalog="catalog"
            v-model="keys"
            :readonly="!canEdit" />
        </template>
      </div>
    </UIScrollArea>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhCrown } from "@phosphor-icons/vue";

definePageMeta({ permission: "roles.view" });

const route = useRoute();
const { $toast } = useNuxtApp();
const { can } = usePermissions();

const { data: rolesData, isLoading: rolesLoading, isFetching } = useRoles();
const { data: catalog, isLoading: catalogLoading } = useRoleCatalog();
const { updateRolePermissions, isUpdatingPermissions } = useRoleMutations();

const isLoading = computed(() => rolesLoading.value || catalogLoading.value);

const role = computed(
  () => rolesData.value?.find((r) => String(r.id) === String(route.params.id)) ?? null,
);

const canEdit = computed(() => can("roles.edit") && role.value?.is_superadmin !== true);

const allCatalogKeys = computed<string[]>(() => {
  const keys: string[] = [];
  for (const g of catalog.value?.groups ?? [])
    for (const r of g.resources) for (const a of r.actions) keys.push(`${r.resource}.${a}`);
  return keys;
});

const keys = ref<string[]>([]);
// Snapshot of the persisted state, for dirty-tracking. Re-synced after saves
// (the roles query refetch flows back through this watcher).
const savedKeys = ref<string[]>([]);

watch(
  [role, allCatalogKeys, isFetching],
  () => {
    // Don't clobber in-progress edits while a background refetch is running.
    if (isFetching.value) return;
    if (!role.value) return;
    const next = role.value.is_superadmin
      ? allCatalogKeys.value
      : [...role.value.permissions];
    savedKeys.value = next;
    keys.value = [...next];
  },
  { immediate: true },
);

const isDirty = computed(() => {
  const a = [...keys.value].sort();
  const b = [...savedKeys.value].sort();
  return a.length !== b.length || a.some((k, i) => k !== b[i]);
});

async function save() {
  await updateRolePermissions(route.params.id as string, keys.value);
  $toast.success("Permissions saved.");
}
</script>
