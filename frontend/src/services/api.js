const API_BASE = '/api'

export async function fetchProgressReport(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
      query.append(key, value)
    }
  })

  const url = `${API_BASE}/reports/progress?${query.toString()}`
  const response = await fetch(url)

  if (!response.ok) {
    throw new Error(`API error: ${response.status}`)
  }

  return response.json()
}

export async function fetchServiceHealth() {
  const response = await fetch(`${API_BASE}/health`)
  return response.json()
}
