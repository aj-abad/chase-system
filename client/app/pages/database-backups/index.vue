<template>
  <UIScrollArea>
    <div class="p-6">
      <header class="mb-6 flex items-start justify-between gap-4">
        <div>
          <h1 class="text-2xl font-medium">Database Backups</h1>
          <p v-if="meta" class="mt-1 text-sm text-black/50">
            Automatic backup every {{ intervalLabel }}, keeping the latest {{ meta.max_auto }}.
            Manual backups are kept until deleted.
          </p>
        </div>
        <UIButton size="sm" :disabled="isBusy" @click="createBackup">
          <template #prepend>
            <PhSpinner v-if="isBusy" class="animate-spin" weight="bold" />
            <PhFloppyDisk v-else weight="bold" />
          </template>
          <span class="text-xs font-stretch-normal">{{
            isBusy ? "Generating…" : "Create backup"
          }}</span>
        </UIButton>
      </header>
      <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
        <table
          class="w-full text-xs transition-opacity duration-150"
          :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
          <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
            <tr>
              <th class="px-4 py-3 text-left font-medium text-black/60">Name</th>
              <th class="px-4 py-3 text-left font-medium text-black/60">Type</th>
              <th class="px-4 py-3 text-right font-medium text-black/60">Size</th>
              <th class="px-4 py-3 text-left font-medium text-black/60">Created</th>
              <th class="w-32 px-4 py-3 text-right font-medium text-black/60">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="isLoading">
              <td colspan="5" class="px-4 py-8 text-center text-black/40">Loading...</td>
            </tr>
            <tr
              v-else
              v-for="backup in backups"
              :key="backup.name"
              class="bg-white border-b border-black/5 last:border-0 hover:bg-zinc-50/80">
              <td class="px-4 py-3 font-mono text-xs">{{ backup.name }}</td>
              <td class="px-4 py-3">
                <span
                  class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium"
                  :class="
                    backup.type === 'manual'
                      ? 'bg-cyan-500/15 text-cyan-800'
                      : 'bg-black/5 text-black/60'
                  ">
                  {{ backup.type === "manual" ? "Manual" : "Automatic" }}
                </span>
              </td>
              <td class="px-4 py-3 text-right tabular-nums">{{ backup.size_human }}</td>
              <td class="px-4 py-3 text-black/60">{{ formatDateTime(backup.created_at) }}</td>
              <td class="px-4 py-3 text-right">
                <a
                  :href="backendUrl + backup.download_url"
                  :download="backup.name"
                  class="mr-3 inline-flex cursor-pointer text-black/40 hover:text-black align-middle"
                  title="Download">
                  <PhDownloadSimple class="size-4" />
                </a>
                <button
                  class="cursor-pointer text-black/40 hover:text-red-600 align-middle"
                  title="Delete"
                  @click="confirmDelete(backup)">
                  <PhTrash class="size-4" />
                </button>
              </td>
            </tr>
            <tr v-if="!isLoading && backups.length === 0">
              <td colspan="5" class="px-4 py-8 text-center text-black/40">No backups yet.</td>
            </tr>
          </tbody>
        </table>
      </UIScrollArea>
      <UIModal
        v-model:open="deleteModal"
        title="Delete Backup"
        :description="`Permanently delete '${backupToDelete?.name}'? This cannot be undone.`"
        confirm-label="Delete"
        :loading="isRemoving"
        @confirm="handleDelete" />
    </div>
  </UIScrollArea>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhDownloadSimple, PhTrash, PhSpinner } from "@phosphor-icons/vue";
import { useQueryClient } from "@tanstack/vue-query";
import type { DatabaseBackup } from "~/composables/api/queries/useDatabaseBackups";

const { $toast, $echo } = useNuxtApp();
const backendUrl = useRuntimeConfig().public.backendUrl as string;
const { formatDateTime } = useFormatters();

const { data, isLoading, isFetching } = useDatabaseBackups();
const backups = computed(() => data.value?.data ?? []);
const meta = computed(() => data.value?.meta);
const generating = computed(() => data.value?.generating ?? null);

// Reverb: refetch whenever generation starts or finishes anywhere, so the busy
// state stays in sync across reloads and across users.
const queryClient = useQueryClient();
const backupChannel = "entity.database-backups";
$echo.private(backupChannel).listen(".backup.status", () => {
  queryClient.invalidateQueries({ queryKey: ["database-backups"] });
});
onScopeDispose(() => $echo.leave(backupChannel));

const intervalLabel = computed(() => {
  const s = meta.value?.interval_seconds ?? 0;
  if (s % 3600 === 0) return `${s / 3600}h`;
  if (s % 60 === 0) return `${s / 60}m`;
  return `${s}s`;
});

const { create, isCreating, remove, isRemoving } = useDatabaseBackupMutations();
const isBusy = computed(() => generating.value?.active === true || isCreating.value);

async function createBackup() {
  await create();
  $toast.success("Backup started.");
}

const deleteModal = ref(false);
const backupToDelete = ref<DatabaseBackup | null>(null);

function confirmDelete(backup: DatabaseBackup) {
  backupToDelete.value = backup;
  deleteModal.value = true;
}

async function handleDelete() {
  if (!backupToDelete.value) return;
  await remove(backupToDelete.value.name);
  $toast.success("Backup deleted.");
  deleteModal.value = false;
  backupToDelete.value = null;
}
</script>
