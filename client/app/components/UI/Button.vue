<template>
  <button
    :class="
      cn(
        'inline-flex items-center gap-1.5 rounded-lg font-medium focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer',
        sizeClasses[size],
        variantClasses[variant],
        className,
      )
    ">
    <slot name="prepend" />
    <slot />
    <slot name="append" />
  </button>
</template>

<script setup lang="ts">
interface Props {
  variant?: "primary" | "secondary" | "destructive";
  size?: "md" | "sm" | "xs";
}

const { variant = "primary", size = "md" } = defineProps<Props>();

const sizeClasses: Record<string, string> = {
  md: "px-4 py-2 text-sm",
  sm: "px-3 py-2 text-sm",
  xs: "px-2 py-1 text-xs",
};

const variantClasses: Record<string, string> = {
  primary: "bg-black text-white hover:bg-black/90 focus:ring-black/20",
  secondary: "bg-zinc-100 text-black hover:bg-zinc-200 focus:ring-zinc-300/20",
  destructive: "text-red-800 bg-rose-50 hover:bg-rose-100 focus:ring-rose-500/20",
};

const attrs = useAttrs();

const className = computed(() => {
  return attrs.class ? (attrs.class as string) : "";
});
</script>
