<template>
  <div class="w-full flex justify-center">
    <div class="w-full max-w-md pt-28 px-4">
      <div class="mb-8">
        <BrandLogo class="size-10 text-black/80" />
        <h1 class="text-xl font-medium">
          {{ forced ? "Set a new password" : "Change password" }}
        </h1>
        <p v-if="forced" class="mt-1 text-sm text-black/50">
          You must change your password before continuing.
        </p>
      </div>

      <form class="flex flex-col gap-4" @submit.prevent="handleSubmit">
        <UIInput
          v-if="!forced"
          v-model="currentPassword"
          label="Current password"
          type="password"
          required
          autocomplete="current-password" />
        <UIInput
          v-model="newPassword"
          label="New password"
          type="password"
          required
          autocomplete="new-password" />
        <UIInput
          v-model="confirmPassword"
          label="Confirm new password"
          type="password"
          required
          autocomplete="new-password" />

        <UIButton type="submit" :disabled="isChangingPassword">
          {{ isChangingPassword ? "Saving..." : "Change password" }}
        </UIButton>

        <NuxtLink
          v-if="!forced"
          to="/"
          class="text-center text-sm text-black/50 hover:text-black">
          Cancel
        </NuxtLink>
      </form>

      <div
        v-if="errorMessage"
        class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: "guest" });

const { user } = useAuth();
const { changePassword, isChangingPassword, changePasswordError } = useAccountMutations();
const { $toast } = useNuxtApp();

const forced = computed(() => user.value?.must_change_password === true);

const currentPassword = ref("");
const newPassword = ref("");
const confirmPassword = ref("");
const localError = ref("");

const errorMessage = computed(
  () =>
    localError.value ||
    ((changePasswordError.value as any)?.data?.message ?? ""),
);

async function handleSubmit() {
  localError.value = "";
  if (newPassword.value !== confirmPassword.value) {
    localError.value = "Passwords do not match.";
    return;
  }
  if (!forced.value && !currentPassword.value) {
    localError.value = "Your current password is required.";
    return;
  }
  try {
    await changePassword(
      newPassword.value,
      forced.value ? undefined : currentPassword.value,
    );
    $toast.success("Password changed.");
    // Auth cache was invalidated (and refetched) in the mutation's onSuccess,
    // so `must_change_password` is cleared before we leave this page.
    navigateTo("/");
  } catch {
    // Errors surface via changePasswordError / the global mutation toast.
  }
}
</script>
