<template>
  <div class="space-y-6">
    <div v-if="!catalog" class="py-8 text-center text-sm text-black/40">
      Loading permissions…
    </div>

    <template v-else>
      <!-- Toolbar -->
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <template v-if="mode === 'role' && !readonly">
            <UIButton size="xs" variant="secondary" @click="setAll(true)">Enable all</UIButton>
            <UIButton size="xs" variant="secondary" @click="setAll(false)">Disable all</UIButton>
          </template>
          <UIButton
            v-else-if="mode === 'override' && !readonly"
            size="xs"
            variant="secondary"
            :disabled="overrideList.length === 0"
            @click="resetOverrides">
            Reset to role defaults
          </UIButton>
        </div>

        <!-- Legend / summary -->
        <div class="flex items-center gap-4 text-xs text-black/50">
          <template v-if="mode === 'role'">
            <span class="tabular-nums">{{ grantedSet.size }} granted</span>
          </template>
          <template v-else>
            <span class="inline-flex items-center gap-1.5">
              <span class="size-3 rounded-sm bg-emerald-500/15 ring-1 ring-emerald-500/40" />
              Grant
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="size-3 rounded-sm bg-rose-500/15 ring-1 ring-rose-500/40" />
              Deny
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="size-3 rounded-sm bg-black/5 ring-1 ring-black/10" />
              Inherit from role
            </span>
          </template>
        </div>
      </div>

      <!-- One table per permission group -->
      <section v-for="group in catalog.groups" :key="group.group" class="space-y-2">
        <h3 class="text-sm font-medium text-black/80">{{ group.group }}</h3>
        <div class="overflow-x-auto rounded-xl border border-black/10">
          <table class="w-full min-w-max text-xs">
            <thead class="bg-zinc-50 shadow-[inset_0_-1px_0_0_rgba(0,0,0,0.1)]">
              <tr>
                <th
                  class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 text-left font-medium text-black/60">
                  Resource
                </th>
                <th
                  v-for="action in columnsFor(group)"
                  :key="action"
                  class="px-3 py-2.5 text-center font-medium text-black/60 whitespace-nowrap">
                  <button
                    v-if="mode === 'role' && !readonly"
                    type="button"
                    class="cursor-pointer hover:text-black"
                    :title="`Toggle all ${action}`"
                    @click="toggleColumn(group, action)">
                    {{ action }}
                  </button>
                  <span v-else>{{ action }}</span>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="resource in group.resources"
                :key="resource.resource"
                class="border-t border-black/5 hover:bg-zinc-50/60">
                <td class="sticky left-0 z-10 bg-white px-4 py-2 font-medium text-black/70">
                  <button
                    v-if="mode === 'role' && !readonly"
                    type="button"
                    class="cursor-pointer font-mono text-[11px] hover:text-black"
                    title="Toggle all in row"
                    @click="toggleRow(resource)">
                    {{ resource.resource }}
                  </button>
                  <span v-else class="font-mono text-[11px]">{{ resource.resource }}</span>
                </td>
                <td
                  v-for="action in columnsFor(group)"
                  :key="action"
                  class="px-3 py-2 text-center">
                  <template v-if="has(resource, action)">
                    <!-- Role mode: plain checkbox -->
                    <UICheckbox
                      v-if="mode === 'role'"
                      :label="keyOf(resource, action)"
                      sr-only
                      :disabled="readonly"
                      :model-value="grantedSet.has(keyOf(resource, action))"
                      @update:model-value="setRoleKey(keyOf(resource, action), $event)" />
                    <!-- Override mode: tri-state cycle -->
                    <button
                      v-else
                      type="button"
                      :disabled="readonly"
                      :title="overrideTitle(keyOf(resource, action))"
                      class="inline-flex size-6 items-center justify-center rounded-md ring-1 transition-colors disabled:cursor-not-allowed enabled:cursor-pointer"
                      :class="overrideCellClass(keyOf(resource, action))"
                      @click="cycle(keyOf(resource, action))">
                      <PhCheck
                        v-if="overrideState(keyOf(resource, action)) === 'grant'"
                        class="size-3.5"
                        weight="bold" />
                      <PhX
                        v-else-if="overrideState(keyOf(resource, action)) === 'deny'"
                        class="size-3.5"
                        weight="bold" />
                      <PhCheck
                        v-else-if="overrideState(keyOf(resource, action)) === 'inherit-grant'"
                        class="size-3.5 opacity-30"
                        weight="bold" />
                      <PhMinus v-else class="size-3 opacity-25" weight="bold" />
                    </button>
                  </template>
                  <span v-else class="text-black/15">·</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
import { PhCheck, PhX, PhMinus } from "@phosphor-icons/vue";
import type { RbacCatalog, RbacGroup, RbacResource, UserOverride } from "~/composables/api/types/rbac";

type OverrideState = "grant" | "deny" | "inherit-grant" | "inherit-deny";

const props = defineProps<{
  /** `role`: v-model is `string[]` of granted keys. `override`: v-model is `UserOverride[]`. */
  mode: "role" | "override";
  catalog: RbacCatalog | undefined;
  /** Override mode only: the inherited role baseline keys. */
  roleKeys?: string[];
  /** Render read-only (e.g. superadmin roles, or missing edit permission). */
  readonly?: boolean;
}>();

const model = defineModel<string[] | UserOverride[]>({ default: () => [] });

// --- Shared helpers -------------------------------------------------------
function keyOf(resource: RbacResource, action: string) {
  return `${resource.resource}.${action}`;
}

function has(resource: RbacResource, action: string) {
  return resource.actions.includes(action);
}

/** Canonical action order, trimmed to actions actually used by the group. */
function columnsFor(group: RbacGroup): string[] {
  const present = new Set<string>();
  for (const r of group.resources) for (const a of r.actions) present.add(a);
  return (props.catalog?.actions ?? []).filter((a) => present.has(a));
}

function allKeys(): string[] {
  const keys: string[] = [];
  for (const g of props.catalog?.groups ?? [])
    for (const r of g.resources) for (const a of r.actions) keys.push(keyOf(r, a));
  return keys;
}

// --- Role mode ------------------------------------------------------------
const grantedSet = computed(() =>
  props.mode === "role" ? new Set(model.value as string[]) : new Set<string>(),
);

function setRoleKey(key: string, on: boolean) {
  const set = new Set(model.value as string[]);
  if (on) set.add(key);
  else set.delete(key);
  model.value = Array.from(set);
}

function setKeys(keys: string[], on: boolean) {
  const set = new Set(model.value as string[]);
  for (const k of keys) {
    if (on) set.add(k);
    else set.delete(k);
  }
  model.value = Array.from(set);
}

function setAll(on: boolean) {
  model.value = on ? allKeys() : [];
}

function toggleRow(resource: RbacResource) {
  const keys = resource.actions.map((a) => keyOf(resource, a));
  const allOn = keys.every((k) => grantedSet.value.has(k));
  setKeys(keys, !allOn);
}

function toggleColumn(group: RbacGroup, action: string) {
  const keys = group.resources
    .filter((r) => has(r, action))
    .map((r) => keyOf(r, action));
  const allOn = keys.every((k) => grantedSet.value.has(k));
  setKeys(keys, !allOn);
}

// --- Override mode --------------------------------------------------------
const overrideList = computed(() =>
  props.mode === "override" ? (model.value as UserOverride[]) : [],
);

const overrideMap = computed(() => {
  const m = new Map<string, boolean>();
  for (const o of overrideList.value) m.set(o.key, o.granted);
  return m;
});

const baseSet = computed(() => new Set(props.roleKeys ?? []));

function overrideState(key: string): OverrideState {
  if (overrideMap.value.has(key)) {
    return overrideMap.value.get(key) ? "grant" : "deny";
  }
  return baseSet.value.has(key) ? "inherit-grant" : "inherit-deny";
}

// inherit -> grant -> deny -> inherit
function cycle(key: string) {
  const list = [...overrideList.value];
  const idx = list.findIndex((o) => o.key === key);
  if (idx === -1) {
    list.push({ key, granted: true });
  } else if (list[idx]!.granted) {
    list[idx] = { key, granted: false };
  } else {
    list.splice(idx, 1);
  }
  model.value = list;
}

function resetOverrides() {
  model.value = [];
}

function overrideCellClass(key: string) {
  switch (overrideState(key)) {
    case "grant":
      return "bg-emerald-500/15 text-emerald-700 ring-emerald-500/40 hover:bg-emerald-500/25";
    case "deny":
      return "bg-rose-500/15 text-rose-700 ring-rose-500/40 hover:bg-rose-500/25";
    default:
      return "bg-black/[0.03] text-black/40 ring-black/10 hover:bg-black/5";
  }
}

function overrideTitle(key: string) {
  switch (overrideState(key)) {
    case "grant":
      return "Granted (override) — click to deny";
    case "deny":
      return "Denied (override) — click to reset to role default";
    case "inherit-grant":
      return "Inherited from role: granted — click to override";
    default:
      return "Inherited from role: not granted — click to override";
  }
}
</script>
