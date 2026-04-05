<template>
  <div v-if="lastPage > 1" class="pagination">
    <span v-if="currentPage === 1">&laquo;</span>
    <a v-else href="#" @click.prevent="$emit('page', currentPage - 1)">&laquo;</a>

    <template v-for="page in pages" :key="page">
      <span v-if="page === currentPage" class="current">{{ page }}</span>
      <a v-else href="#" @click.prevent="$emit('page', page)">{{ page }}</a>
    </template>

    <span v-if="currentPage === lastPage">&raquo;</span>
    <a v-else href="#" @click.prevent="$emit('page', currentPage + 1)">&raquo;</a>
  </div>
</template>

<script>
export default {
  name: 'PaginationBar',
  props: {
    currentPage: { type: Number, required: true },
    lastPage: { type: Number, required: true },
  },
  emits: ['page'],
  computed: {
    pages() {
      const pages = []
      for (let i = 1; i <= this.lastPage; i++) {
        pages.push(i)
      }
      return pages
    },
  },
}
</script>
