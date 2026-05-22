import { ref } from 'vue'
import { defineStore } from 'pinia'
import api from '../utils/axios.js'

export const useBreachStore = defineStore('breach', () => {
  const result      = ref(null)
  const history     = ref([])
  const riskScore   = ref(null)
  const allBreaches = ref([])
  const aiReport    = ref(null)
  const isLoading   = ref(false)
  const error       = ref(null)

  async function checkEmail(email) {
    isLoading.value = true
    error.value     = null
    aiReport.value  = null
    try {
      const res    = await api.post('/breaches/check', { email })
      result.value = res.data
      return res.data
    } catch (e) {
      error.value = e.response?.data?.error || 'Breach check failed'
      throw e
    } finally {
      isLoading.value = false
    }
  }

  async function fetchHistory() {
    isLoading.value = true
    error.value     = null
    try {
      const res     = await api.get('/breaches/my')
      history.value = res.data.breaches || []
    } catch (e) {
      error.value = e.response?.data?.error || 'Failed to load history'
    } finally {
      isLoading.value = false
    }
  }

  async function fetchRiskScore() {
    try {
      const res       = await api.get('/breaches/risk-score')
      riskScore.value = res.data
    } catch (e) {
      error.value = e.response?.data?.error || 'Failed to load risk score'
    }
  }

  async function fetchAllBreaches() {
    isLoading.value = true
    error.value     = null
    try {
      const res         = await api.get('/breaches/all')
      allBreaches.value = res.data.breaches || []
    } catch (e) {
      error.value = e.response?.data?.error || 'Failed to load breaches'
    } finally {
      isLoading.value = false
    }
  }

  async function fetchAiReport() {
    isLoading.value = true
    error.value     = null
    try {
      const res      = await api.get('/breaches/ai-report')
      aiReport.value = res.data
    } catch (e) {
      error.value = e.response?.data?.error || 'Failed to generate AI report'
    } finally {
      isLoading.value = false
    }
  }

  function clearResult() {
    result.value   = null
    aiReport.value = null
  }

  return {
    result, history, riskScore, allBreaches, aiReport,
    isLoading, error,
    checkEmail, fetchHistory, fetchRiskScore,
    fetchAllBreaches, fetchAiReport, clearResult,
  }
})