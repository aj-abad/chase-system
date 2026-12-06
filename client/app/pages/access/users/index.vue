<template>
  <div class="px-6 h-screen flex flex-col">
    <header class="mb-2 flex items-center justify-between shrink-0 py-4">
      <h1 class="text-lg font-semibold">User Access</h1>
      <div class="flex items-center gap-2">
        <UIButton variant="secondary" size="sm" @click="navigateTo('/access/roles')">
          <template #prepend><PhShieldCheck weight="bold" /></template>
          <span class="text-xs font-stretch-normal">Roles &amp; Permissions</span>
        </UIButton>
        <UIButton v-if="can('users.create')" size="sm" @click="openCreate">
          <template #prepend><PhPlus weight="bold" /></template>
          <span class="text-xs font-stretch-normal">New user</span>
        </UIButton>
      </div>
    </header>

    <div class="mb-2 flex flex-wrap items-end gap-3 shrink-0">
      <UIInput
        v-model="searchInput"
        sr-only
        label="Search"
        type="text"
        container-class="w-64"
        placeholder="Search code, name, email..."
        class="bg-white text-xs placeholder:truncate" />
      <div class="w-48">
        <UISelect v-model="roleFilter" label="Role" sr-only size="sm" :options="roleFilterOptions" />
      </div>
      <div class="w-40">
        <UISelect
          v-model="activeFilter"
          label="Status"
          sr-only
          size="sm"
          :options="[
            { value: '', label: 'All statuses' },
            { value: '1', label: 'Active' },
            { value: '0', label: 'Inactive' },
          ]" />
      </div>
    </div>

    <UIScrollArea class="rounded-xl overflow-hidden border border-black/10 min-h-0 flex-1">
      <table
        class="w-full text-xs transition-opacity duration-150"
        :class="isFetching && !isLoading ? 'opacity-50' : 'opacity-100'">
        <thead class="sticky top-0 z-10 bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-black/60">Code</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Name</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Email</th>
            <th class="px-4 py-3 text-left font-medium text-black/60">Role</th>
            <th class="px-4 py-3 text-center font-medium text-black/60">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
            <td colspan="5" class="px-4 py-8 text-center text-black/40">Loading...</td>
          </tr>
          <tr
            v-else
            v-for="user in records"
            :key="user.id"
            class="bg-white border-b border-black/5 last:border-0 hover:bg-zinc-50/80 cursor-pointer"
            @click="navigateTo(`/access/users/${user.id}`)">
            <td class="px-4 py-3 font-mono text-xs">{{ user.code }}</td>
            <td class="px-4 py-3">{{ user.name }}</td>
            <td class="px-4 py-3 text-black/60">{{ user.email || "—" }}</td>
            <td class="px-4 py-3 text-black/60">{{ user.role?.name || "—" }}</td>
            <td class="px-4 py-3 text-center">
              <span class="inline-flex items-center gap-1.5 text-xs">
                <span
                  class="size-1.5 rounded-full"
                  :class="user.is_active ? 'bg-emerald-500' : 'bg-black/20'" />
                {{ user.is_active ? "Active" : "Inactive" }}
              </span>
            </td>
          </tr>
          <tr v-if="!isLoading && records.length === 0">
            <td colspan="5" class="px-4 py-8 text-center text-black/40">No users found.</td>
          </tr>
        </tbody>
      </table>
    </UIScrollArea>

    <div class="mt-2 shrink-0">
      <UIPagination
        v-if="pagination"
        :current-page="pagination.currentPage"
        :last-page="pagination.lastPage"
        :total="pagination.total"
        :from="pagination.from ?? 0"
        :to="pagination.to ?? 0"
        @update:current-page="params.page = $event" />
    </div>

    <UIModal
      v-model:open="createModal"
      title="New user"
      confirm-label="Create user"
      :loading="isCreatingUser"
      @confirm="handleCreate">
      <div class="space-y-3">
        <UIInput v-model="form.code" label="User code" class="uppercase" maxlength="20" />
        <UIInput v-model="form.name" label="Name" maxlength="60" />
        <UIInput v-model="form.email" label="Email" type="email" maxlength="60" />
        <UISelect
          v-model="form.role_id"
          label="Role"
          placeholder="No role"
          :options="roleOptions" />
        <UIInput v-model="form.password" label="Password" type="password" autocomplete="new-password" />
        <UICheckbox v-model="form.is_active" label="Active" />
        <p v-if="createError" class="text-xs text-red-600">{{ createError }}</p>
      </div>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhPlus, PhShieldCheck } from "@phosphor-icons/vue";
import type { UserListParams } from "~/composables/api/types/rbac";

definePageMeta({ permission: "users.view" });

const { can } = usePermissions();

const params = ref<UserListParams>({
  page: 1,
  per_page: 25,
  search: "",
  role_id: "",
  is_active: "",
});

const searchInput = ref("");
const debouncedSearch = refDebounced(searchInput, 300);
watch(debouncedSearch, (val) => {
  params.value.search = val;
  params.value.page = 1;
});

const roleFilter = ref<string | number | null>("");
const activeFilter = ref<string | number | null>("");
watch([roleFilter, activeFilter], () => {
  params.value.role_id = roleFilter.value ?? "";
  params.value.is_active = activeFilter.value ?? "";
  params.value.page = 1;
});

const { data, isLoading, isFetching } = useUsers(params);
const records = computed(() => data.value?.data ?? []);
const pagination = computed(() =>
  data.value
    ? {
        currentPage: data.value.current_page,
        lastPage: data.value.last_page,
        total: data.value.total,
        from: data.value.from,
        to: data.value.to,
      }
    : null,
);

const { data: rolesData } = useRoles();
const roleOptions = computed(() =>
  (rolesData.value ?? []).map((r) => ({ value: r.id, label: `${r.code} — ${r.name}` })),
);
const roleFilterOptions = computed(() => [
  { value: "", label: "All roles" },
  ...roleOptions.value,
]);

// --- Create ---------------------------------------------------------------
const { createUser, isCreatingUser } = useUserMutations();
const createModal = ref(false);
const createError = ref("");
const form = ref({
  code: "",
  name: "",
  email: "",
  role_id: null as number | null,
  password: "",
  is_active: true,
});

function openCreate() {
  form.value = {
    code: "",
    name: "",
    email: "",
    role_id: null,
    password: "",
    is_active: true,
  };
  createError.value = "";
  createModal.value = true;
}

async function handleCreate() {
  createError.value = "";
  if (!form.value.code.trim() || !form.value.name.trim() || !form.value.password) {
    createError.value = "User code, name and password are required.";
    return;
  }
  try {
    const created = await createUser({
      code: form.value.code.trim(),
      name: form.value.name.trim(),
      email: form.value.email.trim() || null,
      role_id: form.value.role_id,
      password: form.value.password,
      is_active: form.value.is_active,
    });
    createModal.value = false;
    if (created?.id) navigateTo(`/access/users/${created.id}`);
  } catch {
    // Field-level validation errors are surfaced by the global mutation toast.
  }
}
</script>
