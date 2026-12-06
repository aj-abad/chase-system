<template>
  <div class="absolute bg-zinc-100 w-full h-5 top-0 left-0 z-10" />

  <header
    v-bind="attrs"
    class="shadow-md mb-5 pr-2 pl-2 py-2 sticky top-2 bg-white flex items-center justify-between shrink-0 border rounded-xl border-black/10 z-50">
    <div class="flex items-center gap-3">
      <slot name="back-button" />
      <div>
        <h1 v-if="isNew" class="text-lg font-medium">New {{ entityName }}</h1>
        <span v-else>
          <slot name="title">
            <h1 class="font-medium inline mr-2">{{ entityName }} #{{ displayNumber }}</h1>
          </slot>
          <slot name="extra-details" />
        </span>
      </div>
    </div>
    <slot name="actions" />
  </header>
</template>

<script setup lang="ts">
interface Props {
  entityName?: string;
  rawEntityData?: any;
  /** Explicit identifier shown after "#". Falls back to code / id / id. */
  entityNumber?: string | number | null;
}

defineOptions({
  inheritAttrs: false,
});

const attrs = useAttrs();

const route = useRoute();

const isNew = computed(() => route.params["id"] === "new");

const { entityName = "Document", rawEntityData, entityNumber } = defineProps<Props>();

const displayNumber = computed(
  () =>
    entityNumber ?? rawEntityData?.code ?? rawEntityData?.id ?? rawEntityData?.id,
);
</script>

<style lang="postcss" scoped></style>
