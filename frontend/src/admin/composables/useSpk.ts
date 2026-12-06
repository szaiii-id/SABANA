import { ref } from 'vue'
import { SpkService } from '../services/SpkService'
import type { SpkProgram, SpkData, SpkDecisionMatrixResponse, SpkNormalizedMatrixResponse, SpkWeightedMatrixResponse, SpkRankingResponse, SpkFilters } from '../types/spk'

export function useSpk() {
  const programs = ref<SpkProgram[]>([])
  const spkData = ref<SpkData | null>(null)
  const isLoading = ref(false)
  const isMatrixLoading = ref(false)
  const error = ref('')

  const rankingData = ref<SpkRankingResponse>({ data: [], total: 0, page: 1, per_page: 20, total_pages: 1 })
  const decisionData = ref<SpkDecisionMatrixResponse>({ data: [], total: 0, page: 1, per_page: 20, total_pages: 1 })
  const normalizedData = ref<SpkNormalizedMatrixResponse>({ data: [], total: 0, page: 1, per_page: 20, total_pages: 1 })
  const weightedData = ref<SpkWeightedMatrixResponse>({ data: [], total: 0, page: 1, per_page: 20, total_pages: 1 })

  const fetchPrograms = async (search?: string): Promise<void> => {
    isLoading.value = true
    error.value = ''
    try {
      programs.value = await SpkService.fetchPrograms(search)
    } catch (e: unknown) {
      error.value = 'Gagal memuat daftar program.'
      console.error(e)
    } finally {
      isLoading.value = false
    }
  }

  const fetchSpkData = async (programId: string, filters?: Partial<SpkFilters>): Promise<void> => {
    isLoading.value = true
    error.value = ''
    try {
      spkData.value = await SpkService.fetchSpkData(programId, filters as Record<string, string>)
      resetMatrixData()
    } catch (e: unknown) {
      error.value = 'Gagal memuat data SPK.'
      console.error(e)
    } finally {
      isLoading.value = false
    }
  }

  const fetchRanking = async (programId: string, page: number, filters?: Partial<SpkFilters>): Promise<void> => {
    isMatrixLoading.value = true
    error.value = ''
    try {
      rankingData.value = await SpkService.fetchRanking(programId, page, 20, filters as Record<string, string>)
    } catch (e: unknown) {
      error.value = 'Gagal memuat ranking.'
      console.error(e)
    } finally {
      isMatrixLoading.value = false
    }
  }

  const fetchDecisionMatrix = async (programId: string, page: number, filters?: Partial<SpkFilters>): Promise<void> => {
    isMatrixLoading.value = true
    error.value = ''
    try {
      decisionData.value = await SpkService.fetchDecisionMatrix(programId, page, 20, filters as Record<string, string>)
    } catch (e: unknown) {
      error.value = 'Gagal memuat matrix.'
      console.error(e)
    } finally {
      isMatrixLoading.value = false
    }
  }

  const fetchNormalizedMatrix = async (programId: string, page: number, filters?: Partial<SpkFilters>): Promise<void> => {
    isMatrixLoading.value = true
    error.value = ''
    try {
      normalizedData.value = await SpkService.fetchNormalizedMatrix(programId, page, 20, filters as Record<string, string>)
    } catch (e: unknown) {
      error.value = 'Gagal memuat matrix.'
      console.error(e)
    } finally {
      isMatrixLoading.value = false
    }
  }

  const fetchWeightedMatrix = async (programId: string, page: number, filters?: Partial<SpkFilters>): Promise<void> => {
    isMatrixLoading.value = true
    error.value = ''
    try {
      weightedData.value = await SpkService.fetchWeightedMatrix(programId, page, 20, filters as Record<string, string>)
    } catch (e: unknown) {
      error.value = 'Gagal memuat matrix.'
      console.error(e)
    } finally {
      isMatrixLoading.value = false
    }
  }

  const resetMatrixData = (): void => {
    rankingData.value = { data: [], total: 0, page: 1, per_page: 20, total_pages: 1 }
    decisionData.value = { data: [], total: 0, page: 1, per_page: 20, total_pages: 1 }
    normalizedData.value = { data: [], total: 0, page: 1, per_page: 20, total_pages: 1 }
    weightedData.value = { data: [], total: 0, page: 1, per_page: 20, total_pages: 1 }
  }

  const resetSpkData = (): void => {
    spkData.value = null
    error.value = ''
    resetMatrixData()
  }

  return {
    programs,
    spkData,
    isLoading,
    isMatrixLoading,
    error,
    rankingData,
    decisionData,
    normalizedData,
    weightedData,
    fetchPrograms,
    fetchSpkData,
    fetchRanking,
    fetchDecisionMatrix,
    fetchNormalizedMatrix,
    fetchWeightedMatrix,
    resetSpkData,
  }
}