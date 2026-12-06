<template>
  <div class="h-screen flex flex-col">
    <UIScrollArea>
      <header
        class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-black/10 bg-zinc-100/80 px-6 py-3 backdrop-blur">
        <div class="flex items-center gap-2 min-w-0">
          <UIBackButton to="/access/users" />
          <div class="min-w-0">
            <h1 class="truncate text-lg font-semibold">{{ detail?.user.name || "User" }}</h1>
            <p v-if="detail" class="font-mono text-xs text-black/50">
              {{ detail.user.code }}
            </p>
          </div>
        </div>
      </header>

      <div class="space-y-4 px-6 py-4">
        <div v-if="isLoading" class="py-12 text-center text-sm text-black/40">Loading...</div>
        <div v-else-if="!detail" class="py-12 text-center text-sm text-black/40">
          User not found.
        </div>

        <template v-else>
          <!-- Details -->
          <section class="rounded-xl border border-black/10 bg-white p-4">
            <div class="mb-4 flex items-center justify-between">
              <h2 class="text-sm font-medium text-black/80">Details</h2>
              <UIButton v-if="canEdit" size="sm" :disabled="isUpdatingUser" @click="saveDetails">
                <template #prepend><PhFloppyDisk weight="bold" /></template>
                {{ isUpdatingUser ? "Saving..." : "Save" }}
              </UIButton>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <UIInput v-model="form.name" label="Name" :readonly="!canEdit" maxlength="60" />
              <UIInput
                v-model="form.email"
                label="Email"
                type="email"
                :readonly="!canEdit"
                maxlength="60" />
              <UISelect
                v-model="form.role_id"
                label="Role"
                placeholder="No role"
                :readonly="!canEdit"
                :options="roleOptions" />
              <div class="flex items-end pb-2">
                <UICheckbox v-model="form.is_active" label="Active" :disabled="!canEdit" />
              </div>
            </div>
          </section>

          <!-- Password -->
          <section
            v-if="canEdit"
            class="flex items-center justify-between rounded-xl border border-black/10 bg-white p-4">
            <div>
              <h2 class="text-sm font-medium text-black/80">Password</h2>
              <p class="text-xs text-black/50">Set a new password for this user.</p>
            </div>
            <UIButton size="sm" variant="secondary" @click="openPassword">
              <template #prepend><PhKey weight="bold" /></template>
              Set password
            </UIButton>
          </section>

          <!-- Permission overrides -->
          <section class="rounded-xl border border-black/10 bg-white p-4">
            <div class="mb-3 flex items-start justify-between gap-4">
              <div>
                <h2 class="text-sm font-medium text-black/80">Permission overrides</h2>
                <p class="text-xs text-black/50">
                  Each cell inherits from the user's role by default. Override to
                  <span class="text-emerald-700">grant</span> or
                  <span class="text-rose-700">deny</span> a specific permission.
                </p>
              </div>
              <UIButton
                v-if="canEdit"
                size="sm"
                :disabled="isUpdatingPermissions"
                @click="saveOverrides">
                <template #prepend><PhFloppyDisk weight="bold" /></template>
                {{ isUpdatingPermissions ? "Saving..." : "Save overrides" }}
              </UIButton>
            </div>

            <p
              v-if="selectedRoleIsSuperadmin"
              class="mb-3 rounded-lg bg-amber-500/10 px-3 py-2 text-xs text-amber-800">
              This user's role has full access (superadmin); overrides may have no effect.
            </p>

            <AccessPermissionMatrix
              mode="override"
              :catalog="catalog"
              :role-keys="roleKeys"
              v-model="overrides"
              :readonly="!canEdit" />
          </section>
        </template>
      </div>
    </UIScrollArea>

    <UIModal
      v-model:open="passwordModal"
      title="Set password"
      :description="`Set a new password for ${detail?.user.name ?? 'this user'}.`"
      confirm-label="Set password"
      :loading="isSettingPassword"
      @confirm="handleSetPassword">
      <div class="space-y-3">
        <UIInput
          v-model="newPassword"
          label="New password"
          type="password"
          autocomplete="new-password" />
        <UIInput
          v-model="confirmPassword"
          label="Confirm password"
          type="password"
          autocomplete="new-password" />
        <p v-if="passwordError" class="text-xs text-red-600">{{ passwordError }}</p>
      </div>
    </UIModal>
  </div>
</template>

<script setup lang="ts">
import { PhFloppyDisk, PhKey } from "@phosphor-icons/vue";
import type { UserOverride } from "~/composables/api/types/rbac";

definePageMeta({ permission: "users.view" });

const route = useRoute();
const { $toast } = useNuxtApp();
const { can } = usePermissions();
const canEdit = computed(() => can("users.edit"));

const { data: detail, isLoading } = useUser(route.params.id as string);
const { data: rolesData } = useRoles();
const { data: catalog } = useRoleCatalog();
const {
  updateUser,
  isUpdatingUser,
  setUserPassword,
  isSettingPassword,
  updateUserPermissions,
  isUpdatingPermissions,
} = useUserMutations();

const form = ref({
  name: "",
  email: "",
  role_id: null as number | null,
  is_active: true,
});

const overrides = ref<UserOverride[]>([]);

watch(
  detail,
  (d) => {
    if (!d) return;
    form.value = {
      name: d.user.name,
      email: d.user.email ?? "",
      role_id: d.user.role_id,
      is_active: d.user.is_active,
    };
    overrides.value = d.overrides.map((o) => ({ ...o }));
  },
  { immediate: true },
);

const roleOptions = computed(() =>
  (rolesData.value ?? []).map((r) => ({ value: r.id, label: `${r.code} — ${r.name}` })),
);

const allCatalogKeys = computed<string[]>(() => {
  const keys: string[] = [];
  for (const g of catalog.value?.groups ?? [])
    for (const r of g.resources) for (const a of r.actions) keys.push(`${r.resource}.${a}`);
  return keys;
});

// Baseline inherited keys track the *currently selected* role for a live preview.
const selectedRole = computed(
  () => rolesData.value?.find((r) => r.id === form.value.role_id) ?? null,
);
const selectedRoleIsSuperadmin = computed(() => selectedRole.value?.is_superadmin === true);
const roleKeys = computed<string[]>(() => {
  const perms = selectedRole.value?.permissions ?? [];
  if (perms.includes("*")) return allCatalogKeys.value;
  return perms;
});

async function saveDetails() {
  await updateUser(route.params.id as string, {
    name: form.value.name,
    email: form.value.email.trim() || null,
    role_id: form.value.role_id ?? null,
    is_active: form.value.is_active,
  });
  $toast.success("User updated.");
}

async function saveOverrides() {
  await updateUserPermissions(route.params.id as string, overrides.value);
  $toast.success("Permissions updated.");
}

// --- Password modal -------------------------------------------------------
const passwordModal = ref(false);
const newPassword = ref("");
const confirmPassword = ref("");
const passwordError = ref("");

function openPassword() {
  newPassword.value = "";
  confirmPassword.value = "";
  passwordError.value = "";
  passwordModal.value = true;
}

async function handleSetPassword() {
  passwordError.value = "";
  if (!newPassword.value) {
    passwordError.value = "Password is required.";
    return;
  }
  if (newPassword.value !== confirmPassword.value) {
    passwordError.value = "Passwords do not match.";
    return;
  }
  try {
    await setUserPassword(route.params.id as string, newPassword.value);
    $toast.success("Password updated.");
    passwordModal.value = false;
  } catch {
    // Validation errors surface via the global mutation toast.
  }
}
</script>
