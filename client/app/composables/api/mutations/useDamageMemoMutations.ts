import type { DamageMemoPayload } from '../types/damage-memo'

export function useDamageMemoMutations() {
  return useDocumentMutations<DamageMemoPayload>({ endpoint: 'damage-memos' })
}
