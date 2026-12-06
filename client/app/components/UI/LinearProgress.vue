<template>
  <div class="relative h-0">
    <div
      class="absolute left-0 right-0 top-0 h-1 overflow-hidden"
      :class="active ? 'bg-black/10' : 'invisible'">
      <div v-if="active" class="bar bar-primary">
        <div class="bar-inner" />
      </div>
      <div v-if="active" class="bar bar-secondary">
        <div class="bar-inner" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  active?: boolean;
}>();
</script>

<style scoped>
.bar {
  position: absolute;
  inset: 0;
  transform-origin: left center;
  animation: none;
}

.bar-inner {
  position: absolute;
  inset: 0;
  background-color: black;
  transform-origin: left center;
}

.bar-primary {
  inset-inline-start: -145.167%;
  animation: primary-indeterminate-translate 1s infinite linear;
}

.bar-primary .bar-inner {
  animation: primary-indeterminate-scale 1s infinite linear;
}

.bar-secondary {
  inset-inline-start: -54.8889%;
  animation: secondary-indeterminate-translate 1s infinite linear;
}

.bar-secondary .bar-inner {
  animation: secondary-indeterminate-scale 1s infinite linear;
}

@keyframes primary-indeterminate-translate {
  0% {
    transform: translateX(0);
  }
  20% {
    animation-timing-function: cubic-bezier(0.5, 0, 0.701732, 0.495819);
    transform: translateX(0);
  }
  59.15% {
    animation-timing-function: cubic-bezier(0.302435, 0.381352, 0.55, 0.956352);
    transform: translateX(83.6714%);
  }
  100% {
    transform: translateX(200.611%);
  }
}

@keyframes primary-indeterminate-scale {
  0% {
    transform: scaleX(0.08);
  }
  36.65% {
    animation-timing-function: cubic-bezier(0.334731, 0.12482, 0.785844, 1);
    transform: scaleX(0.08);
  }
  69.15% {
    animation-timing-function: cubic-bezier(0.06, 0.11, 0.6, 1);
    transform: scaleX(0.661479);
  }
  100% {
    transform: scaleX(0.08);
  }
}

@keyframes secondary-indeterminate-translate {
  0% {
    animation-timing-function: cubic-bezier(0.15, 0, 0.515058, 0.409685);
    transform: translateX(0);
  }
  25% {
    animation-timing-function: cubic-bezier(0.31033, 0.284058, 0.8, 0.733712);
    transform: translateX(37.6519%);
  }
  48.35% {
    animation-timing-function: cubic-bezier(0.4, 0.627035, 0.6, 0.902026);
    transform: translateX(84.3862%);
  }
  100% {
    transform: translateX(160.278%);
  }
}

@keyframes secondary-indeterminate-scale {
  0% {
    animation-timing-function: cubic-bezier(0.205028, 0.057051, 0.57661, 0.453971);
    transform: scaleX(0.08);
  }
  19.15% {
    animation-timing-function: cubic-bezier(0.152313, 0.196432, 0.648374, 1.00432);
    transform: scaleX(0.457104);
  }
  44.15% {
    animation-timing-function: cubic-bezier(0.257759, -0.003163, 0.211762, 1.38179);
    transform: scaleX(0.72796);
  }
  100% {
    transform: scaleX(0.08);
  }
}
</style>
