import { computed, reactive, ref } from 'vue'

/**
 * Shared form state for a transactional document detail page, with optimistic
 * concurrency baked in.
 *
 * Why this exists: two users can have the same OPEN document open. The detail
 * query refetches on a realtime `EntityChanged` signal, and the page's watch
 * would blindly `Object.assign(form, server)` — clobbering the second user's
 * in-progress edits and, on save, letting a full-form PUT overwrite the first
 * user's fields with stale values (a classic lost update).
 *
 * This helper:
 *   - freezes a `baseline` of the server record the user is editing against;
 *   - exposes `shouldApplyRemote()` so the watch skips clobbering a dirty form;
 *   - builds a PARTIAL patch on save — only changed header keys, plus a `base`
 *     map + `base_updated_at` so the server can field-merge concurrent edits and
 *     409 only on a true same-field collision.
 *
 * The page keeps its module-specific apply/map logic; this helper owns the
 * baseline + diff + patch contract uniformly across modules.
 */
export interface UseDocumentFormOptions<T> {
  /** Default header values; its keys define the editable field set. */
  formDefaults: Partial<T>
  /** Map the editable line rows to the server payload shape. Omit for header-only docs. */
  mapItems?: (lines: any[]) => any[]
}

export function useDocumentForm<T extends Record<string, any>>(opts: UseDocumentFormOptions<T>) {
  const editableKeys = Object.keys(opts.formDefaults) as (keyof T & string)[]
  const hasLineItems = typeof opts.mapItems === 'function'

  const form = reactive<Partial<T>>({ ...opts.formDefaults })
  const lineItems = ref<any[]>([])
  // Index by dynamic key internally; `Reactive<Partial<T>>` isn't indexable by `keyof T`.
  const formRecord = form as Record<string, any>


  /** updated_at of the server record the form is currently based on. */
  const baseUpdatedAt = ref<string | null>(null)
  /** Massaged header snapshot, kept in the form's own representation for exact diffing. */
  let baselineHeader: Record<string, any> = {}
  /** Serialized payload-shape line snapshot, for change detection. */
  let baselineItemsJson = '[]'
  /** False until the first server payload is applied — lets the initial load through. */
  const hydrated = ref(false)
  /** Set when a remote change arrived while the form was dirty (edits preserved). */
  const remoteChanged = ref(false)

  /**
   * Edit-mode gate for the readonly-by-default detail page. A page opens in
   * readonly view; `beginEdit()` unlocks the fields, `cancelEdit()` reverts them.
   * Shared (not duplicated) so the page's `:readonly` and the Actions bar's
   * Edit/Save/Cancel buttons read the same flag. New documents start in edit mode.
   */
  const isEditing = ref(false)
  /** Snapshot of form + lines taken when editing starts, restored on cancel. */
  let editSnapshot: { form: Record<string, any>; items: any[] } | null = null

  const mappedItems = () => (opts.mapItems ? opts.mapItems(lineItems.value) : [])

  const headerDirty = computed(() =>
    editableKeys.some((k) => valuesDiffer(formRecord[k], baselineHeader[k])),
  )
  const linesDirty = computed(() => hasLineItems && stableJson(mappedItems()) !== baselineItemsJson)
  const isDirty = computed(() => headerDirty.value || linesDirty.value)

  /**
   * May a freshly fetched server record overwrite local form state? Yes on the
   * first load, or whenever the user has no unsaved edits. A dirty form is left
   * untouched and flagged via `remoteChanged`.
   */
  function shouldApplyRemote(): boolean {
    if (!hydrated.value) return true
    return !isDirty.value
  }

  function markRemoteChanged(): void {
    remoteChanged.value = true
  }

  /**
   * Freeze the baseline from the current applied state. Call AFTER the page has
   * assigned server data into `form`/`lineItems`, or after a successful save.
   * Reads from the form (not the raw record) so the baseline matches the form's
   * representation exactly, keeping dirty-detection stable.
   */
  function captureBaseline(record: { updated_at?: string | null } | null | undefined): void {
    baseUpdatedAt.value = record?.updated_at ?? null
    baselineHeader = {}
    for (const k of editableKeys) baselineHeader[k] = clone(formRecord[k])
    baselineItemsJson = stableJson(mappedItems())
    hydrated.value = true
    remoteChanged.value = false
  }

  /**
   * Partial update payload: only changed header keys, the `base` values they
   * were edited against, `base_updated_at`, and the full items set only when a
   * line actually changed.
   */
  function buildPatch(): Record<string, any> {
    const payload: Record<string, any> = {}
    const base: Record<string, any> = {}

    for (const k of editableKeys) {
      if (valuesDiffer(formRecord[k], baselineHeader[k])) {
        payload[k] = formRecord[k]
        base[k] = baselineHeader[k] ?? null
      }
    }

    payload.base = base
    payload.base_updated_at = baseUpdatedAt.value

    if (hasLineItems && linesDirty.value) {
      payload.items = mappedItems()
    }

    return payload
  }

  /**
   * Enter edit mode. Snapshots the current header + lines so a later
   * `cancelEdit()` can restore them verbatim — no re-fetch or page-specific
   * re-mapping needed.
   */
  function beginEdit(): void {
    editSnapshot = { form: clone(formRecord), items: clone(lineItems.value) }
    isEditing.value = true
  }

  /** Leave edit mode, discarding unsaved changes by restoring the snapshot. */
  function cancelEdit(): void {
    if (editSnapshot) {
      Object.assign(form, editSnapshot.form)
      lineItems.value = editSnapshot.items
      editSnapshot = null
    }
    isEditing.value = false
  }

  /** Leave edit mode keeping the current values (call after a successful save). */
  function endEdit(): void {
    editSnapshot = null
    isEditing.value = false
  }

  return {
    form,
    lineItems,
    baseUpdatedAt,
    isDirty,
    headerDirty,
    linesDirty,
    remoteChanged,
    isEditing,
    mappedItems,
    shouldApplyRemote,
    markRemoteChanged,
    captureBaseline,
    buildPatch,
    beginEdit,
    cancelEdit,
    endEdit,
  }
}

/** Null-normalized loose compare: numbers numerically, everything else as strings. */
function valuesDiffer(a: any, b: any): boolean {
  const x = a ?? ''
  const y = b ?? ''
  if (x === '' && y === '') return false
  if (isFiniteNumberLike(x) && isFiniteNumberLike(y)) return Number(x) !== Number(y)
  return String(x) !== String(y)
}

function isFiniteNumberLike(v: any): boolean {
  return (typeof v === 'number' || (typeof v === 'string' && v.trim() !== '')) && Number.isFinite(Number(v))
}

/** Stable JSON (object keys sorted) so re-ordered keys don't read as a change. */
function stableJson(value: any): string {
  return JSON.stringify(value, (_key, val) =>
    val && typeof val === 'object' && !Array.isArray(val)
      ? Object.keys(val)
          .sort()
          .reduce((acc: Record<string, any>, k) => ((acc[k] = val[k]), acc), {})
      : val,
  )
}

function clone<V>(value: V): V {
  if (value === null || typeof value !== 'object') return value
  return JSON.parse(JSON.stringify(value))
}
