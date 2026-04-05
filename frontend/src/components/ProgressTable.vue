<template>
  <div class="table-wrapper">
    <div v-if="loading" class="loading-state">Loading...</div>
    <div v-else-if="error" class="error-state">{{ error }}</div>
    <div v-else-if="reports.length === 0" class="empty-state">
      <p>No records found. Try adjusting your filters.</p>
    </div>
    <table v-else>
      <thead>
        <tr>
          <th>#</th>
          <th v-for="col in columns" :key="col.key">
            <a
              href="#"
              :class="{ 'sort-active': sortBy === col.key }"
              @click.prevent="$emit('sort', col.key)"
            >
              {{ col.label }}
              <span class="sort-arrow">
                <template v-if="sortBy === col.key">
                  {{ sortDir === 'asc' ? '&#9650;' : '&#9660;' }}
                </template>
                <template v-else>&#9650;&#9660;</template>
              </span>
            </a>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(report, index) in reports" :key="index">
          <td>{{ (currentPage - 1) * perPage + index + 1 }}</td>
          <td>{{ report.user_name }}</td>
          <td>{{ report.user_email }}</td>
          <td>{{ report.course_name }}</td>
          <td>
            <div class="progress-cell">
              <div class="progress-bar">
                <div class="progress-fill" :style="{ width: report.progress + '%' }"></div>
              </div>
              <span class="progress-text">{{ report.progress }}%</span>
            </div>
          </td>
          <td>
            <span :class="'badge badge-' + report.status">
              {{ formatStatus(report.status) }}
            </span>
          </td>
          <td>{{ formatDate(report.enrolled_at) }}</td>
          <td>{{ formatDate(report.completed_at) }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script>
export default {
  name: 'ProgressTable',
  props: {
    reports: { type: Array, required: true },
    sortBy: { type: String, default: 'enrolled_at' },
    sortDir: { type: String, default: 'desc' },
    currentPage: { type: Number, default: 1 },
    perPage: { type: Number, default: 15 },
    loading: { type: Boolean, default: false },
    error: { type: String, default: null },
  },
  emits: ['sort'],
  data() {
    return {
      columns: [
        { key: 'user_name', label: 'User Name' },
        { key: 'user_email', label: 'Email' },
        { key: 'course_name', label: 'Course' },
        { key: 'progress', label: 'Progress' },
        { key: 'status', label: 'Status' },
        { key: 'enrolled_at', label: 'Enrolled' },
        { key: 'completed_at', label: 'Completed' },
      ],
    }
  },
  methods: {
    formatStatus(status) {
      return status.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())
    },
    formatDate(date) {
      if (!date) return '-'
      return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
      })
    },
  },
}
</script>
