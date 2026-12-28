<template>
  <nav v-if="meta.last_page > 1" class="pagination" aria-label="Pagination">
    <button class="page-btn" aria-label="Page précédente" :disabled="meta.current_page <= 1" @click="$emit('change', meta.current_page - 1)">
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
    </button>
    <span class="page-info">{{ meta.current_page }} / {{ meta.last_page }}</span>
    <button class="page-btn" aria-label="Page suivante" :disabled="meta.current_page >= meta.last_page" @click="$emit('change', meta.current_page + 1)">
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
    </button>
  </nav>
</template>

<script setup>
defineProps({ meta: { type: Object, required: true } })
defineEmits(['change'])
</script>
