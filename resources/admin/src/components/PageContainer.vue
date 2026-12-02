<template>
  <div class="page-container">
    <div v-if="title || $slots.header || $slots.actions" class="page-header">
      <div>
        <slot name="header">
          <div class="page-header__title">{{ title }}</div>
          <div v-if="description" class="page-header__desc">{{ description }}</div>
        </slot>
      </div>
      <div v-if="$slots.actions" class="page-header__actions">
        <slot name="actions" />
      </div>
    </div>

    <div v-if="$slots.search" class="page-search">
      <slot name="search" />
    </div>

    <div v-if="$slots.toolbar" class="page-toolbar">
      <slot name="toolbar" />
    </div>

    <slot />

    <div v-if="$slots.footer" class="page-footer">
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: '' },
  description: { type: String, default: '' }
});
</script>
