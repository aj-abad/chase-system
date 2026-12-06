import type { Item } from '../types/item'

export function useItemMutations() {
  return useEntityMutations<Partial<Item>>('items')
}
