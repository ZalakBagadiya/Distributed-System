<template>
  <div class="container">
    <h1>Progress Report</h1>

    <FilterBar :filters="filters" @filter="applyFilters" @reset="resetFilters" />

    <ProgressTable
      :reports="reports"
      :sort-by="sortBy"
      :sort-dir="sortDir"
      :current-page="currentPage"
      :per-page="perPage"
      :loading="loading"
      :error="error"
      @sort="toggleSort"
    />

    <PaginationBar
      :current-page="currentPage"
      :last-page="lastPage"
      @page="goToPage"
    />
  </div>
</template>

<script>
import FilterBar from './components/FilterBar.vue'
import ProgressTable from './components/ProgressTable.vue'
import PaginationBar from './components/PaginationBar.vue'
import { fetchProgressReport } from './services/api.js'

export default {
  name: 'App',
  components: { FilterBar, ProgressTable, PaginationBar },
  data() {
    return {
      reports: [],
      filters: { name: '', email: '', course_name: '', status: '' },
      sortBy: 'enrolled_at',
      sortDir: 'desc',
      currentPage: 1,
      lastPage: 1,
      perPage: 5,
      loading: false,
      error: null,
    }
  },
  mounted() {
    this.fetchData()
  },
  methods: {
    async fetchData() {
      this.loading = true
      this.error = null
      try {
        const data = await fetchProgressReport({
          ...this.filters,
          sort_by: this.sortBy,
          sort_dir: this.sortDir,
          page: this.currentPage,
          per_page: this.perPage,
        })
        this.reports = data.data || []
        this.currentPage = data.current_page || 1
        this.lastPage = data.last_page || 1
      } catch (e) {
        this.error = 'Failed to load progress report. Please try again.'
      } finally {
        this.loading = false
      }
    },
    applyFilters(newFilters) {
      this.filters = { ...newFilters }
      this.currentPage = 1
      this.fetchData()
    },
    resetFilters() {
      this.filters = { name: '', email: '', course_name: '', status: '' }
      this.sortBy = 'enrolled_at'
      this.sortDir = 'desc'
      this.currentPage = 1
      this.fetchData()
    },
    toggleSort(column) {
      if (this.sortBy === column) {
        this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc'
      } else {
        this.sortBy = column
        this.sortDir = 'asc'
      }
      this.currentPage = 1
      this.fetchData()
    },
    goToPage(page) {
      this.currentPage = page
      this.fetchData()
    },
  },
}
</script>

<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f3f4f6; color: #1f2937; padding: 2rem; }
.container { max-width: 1200px; margin: 0 auto; }
h1 { font-size: 1.75rem; margin-bottom: 1.5rem; }

/* Filters */
.filters { background: #fff; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
.filters form { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end; }
.filter-group { display: flex; flex-direction: column; gap: 0.25rem; }
.filter-group label { font-size: 0.8rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.025em; }
.filter-group input,
.filter-group select { padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.9rem; min-width: 180px; }
.btn-group { justify-content: flex-end; }
.btn { padding: 0.5rem 1.25rem; border: none; border-radius: 6px; font-size: 0.9rem; cursor: pointer; font-weight: 500; }
.btn-primary { background: #3b82f6; color: #fff; }
.btn-primary:hover { background: #2563eb; }
.btn-secondary { background: #e5e7eb; color: #374151; }
.btn-secondary:hover { background: #d1d5db; }

/* Table */
.table-wrapper { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { background: #f9fafb; text-align: left; padding: 0.75rem 1rem; font-size: 0.8rem; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.025em; border-bottom: 2px solid #e5e7eb; white-space: nowrap; }
th a { color: #6b7280; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem; }
th a:hover { color: #1f2937; }
.sort-arrow { font-size: 0.7rem; }
.sort-active { color: #3b82f6 !important; }
td { padding: 0.75rem 1rem; border-bottom: 1px solid #f3f4f6; font-size: 0.9rem; }
tr:hover td { background: #f9fafb; }

/* Status badges */
.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
.badge-not_started { background: #fef3c7; color: #92400e; }
.badge-in_progress { background: #dbeafe; color: #1e40af; }
.badge-completed { background: #d1fae5; color: #065f46; }

/* Progress bar */
.progress-cell { display: flex; align-items: center; gap: 0.5rem; }
.progress-bar { background: #e5e7eb; border-radius: 9999px; height: 8px; width: 100px; overflow: hidden; }
.progress-fill { height: 100%; border-radius: 9999px; background: #3b82f6; transition: width 0.3s; }
.progress-text { font-size: 0.8rem; }

/* Pagination */
.pagination { display: flex; justify-content: center; gap: 0.25rem; padding: 1.25rem; }
.pagination a,
.pagination span { padding: 0.4rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.85rem; text-decoration: none; color: #374151; }
.pagination span.current { background: #3b82f6; color: #fff; border-color: #3b82f6; }
.pagination a:hover { background: #f3f4f6; }

/* States */
.loading-state { text-align: center; padding: 3rem; color: #6b7280; }
.error-state { text-align: center; padding: 3rem; color: #dc2626; }
.empty-state { text-align: center; padding: 3rem; color: #6b7280; }
</style>
