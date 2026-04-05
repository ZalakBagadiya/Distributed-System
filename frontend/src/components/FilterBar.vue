<template>
  <div class="filters">
    <form @submit.prevent="$emit('filter', { ...localFilters })">
      <div class="filter-group">
        <label for="name">User Name</label>
        <input type="text" id="name" v-model="localFilters.name" placeholder="Search by name..." />
      </div>
      <div class="filter-group">
        <label for="email">Email</label>
        <input type="text" id="email" v-model="localFilters.email" placeholder="Search by email..." />
      </div>
      <div class="filter-group">
        <label for="course_name">Course</label>
        <input type="text" id="course_name" v-model="localFilters.course_name" placeholder="Search by course..." />
      </div>
      <div class="filter-group">
        <label for="status">Status</label>
        <select id="status" v-model="localFilters.status">
          <option value="">All Statuses</option>
          <option value="not_started">Not Started</option>
          <option value="in_progress">In Progress</option>
          <option value="completed">Completed</option>
        </select>
      </div>
      <div class="filter-group btn-group">
        <button type="submit" class="btn btn-primary">Filter</button>
      </div>
      <div class="filter-group btn-group">
        <button type="button" class="btn btn-secondary" @click="reset">Reset</button>
      </div>
    </form>
  </div>
</template>

<script>
export default {
  name: 'FilterBar',
  props: {
    filters: {
      type: Object,
      required: true,
    },
  },
  emits: ['filter', 'reset'],
  data() {
    return {
      localFilters: { ...this.filters },
    }
  },
  watch: {
    filters: {
      handler(val) {
        this.localFilters = { ...val }
      },
      deep: true,
    },
  },
  methods: {
    reset() {
      this.localFilters = { name: '', email: '', course_name: '', status: '' }
      this.$emit('reset')
    },
  },
}
</script>
