<template>
  <div class="w-full flex justify-center">
    <div class="w-full max-w-lg pt-28 px-4">
      <div class="mb-8">
        <BrandLogo class="size-10 text-black/80" />
        <h1 class="text-xl font-medium">Sign in to continue</h1>
      </div>
      <form class="flex flex-col gap-4" @submit.prevent="handleLogin">
        <UIInput
          class="uppercase"
          v-model="legacyCode"
          label="User code"
          type="text"
          required
          autofocus
          autocomplete="username" />
        <UIInput
          v-model="password"
          label="Password"
          type="password"
          required
          autocomplete="current-password" />
        <UIButton type="submit" :disabled="isLoggingIn">
          {{ isLoggingIn ? "Signing in..." : "Sign in" }}
        </UIButton>
      </form>
      <div
        v-if="loginError"
        class="mt-4 rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700">
        {{ (loginError as any)?.data?.message || "An error occurred. Please try again." }}
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: "guest",
});

const legacyCode = ref("");
const password = ref("");

const { login, loginError, isLoggingIn } = useAuth();

async function handleLogin() {
  try {
    await login({ code: legacyCode.value, password: password.value });
    navigateTo("/");
  } catch {
    // Error is handled via loginError reactive ref
  }
}
</script>
