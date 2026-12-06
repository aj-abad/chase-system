<template>
  <div class="col-span-full border-b border-black/10 pb-4">
    <div v-if="!readonly" class="grid grid-cols-8 gap-4">
      <UINumberInput :max="100" label="D1 (%)" v-model="form.percent_discount_1" />
      <UINumberInput :max="100" label="D2 (%)" v-model="form.percent_discount_2" />
      <UINumberInput :max="100" label="D3 (%)" v-model="form.percent_discount_3" />
      <UINumberInput :max="100" label="D4 (%)" v-model="form.percent_discount_4" />
      <UINumberInput :max="100" label="D5 (%)" v-model="form.percent_discount_5" />
      <UINumberInput label="Additional Flat Discount" v-model="form.additional_discount">
        <template #prepend>₱</template>
      </UINumberInput>
      <UISelect
        v-model="form.discount_charge"
        label="Charge to"
        :disabled="!hasHeaderDiscount"
        :options="[
          { value: 'INHOUSE', label: 'In-House' },
          { value: 'SUPPLIER', label: 'Supplier' },
        ]"
        placeholder="Select..." />
    </div>
    <div v-else>
      <template v-if="percentageDiscounts || flatDiscount">
        <span class="field-label"> Discounts Applied </span>
        <span>
          {{ percentageDiscounts }}
          <template v-if="chargeToLabel"> — charged to {{ chargeToLabel }}</template>
        </span>
      </template>
      <span v-else class="field-label"> No header discounts applied. </span>
    </div>
  </div>
</template>

<script setup lang="ts">
interface Props {
  readonly?: boolean;
}

const { readonly } = defineProps<Props>();

const form = inject<Partial<SalesInvoice>>("form")!;

const { formatCurrency, formatPercentage } = useFormatters();

const percentageDiscounts = computed(() => {
  return (
    [
      form.percent_discount_1,
      form.percent_discount_2,
      form.percent_discount_3,
      form.percent_discount_4,
      form.percent_discount_5,
    ]
      .filter((d) => Number(d) > 0)
      .map((d) => formatPercentage(d))
      .join(" + ") || null
  );
});

// Legacy required a charge-to tag once a header discount was applied, so the
// control is only meaningful when there is something to attribute.
const hasHeaderDiscount = computed(
  () =>
    [
      form.percent_discount_1,
      form.percent_discount_2,
      form.percent_discount_3,
      form.percent_discount_4,
      form.percent_discount_5,
      form.additional_discount,
    ].reduce((sum, d) => sum + (Number(d) || 0), 0) > 0,
);

const chargeToLabel = computed(() =>
  form.discount_charge === "INHOUSE"
    ? "In-House"
    : form.discount_charge === "SUPPLIER"
      ? "Supplier"
      : null,
);

const flatDiscount = computed(() => {
  if (Number(form.additional_discount) === 0 || isNaN(Number(form.additional_discount))) {
    return null;
  }
  return formatCurrency(form.additional_discount);
});
</script>
