import { spkApi } from '../api/spkApi'
import type { SpkProgram, SpkData, SpkDecisionMatrixResponse, SpkNormalizedMatrixResponse, SpkWeightedMatrixResponse, SpkRankingResponse } from '../types/spk'

export const SpkService = {
  fetchPrograms: async (search?: string): Promise<SpkProgram[]> => {
    const { data } = await spkApi.getPrograms(search)
    return data.data
  },

  fetchSpkData: async (programId: string, filters?: Record<string, string>): Promise<SpkData> => {
    const { data } = await spkApi.getSpkData(programId, filters)
    return data.data
  },

  fetchRanking: async (programId: string, page: number, perPage: number, filters?: Record<string, string>): Promise<SpkRankingResponse> => {
    const { data } = await spkApi.getRanking(programId, page, perPage, filters)
    return data.data
  },

  fetchDecisionMatrix: async (programId: string, page: number, perPage: number, filters?: Record<string, string>): Promise<SpkDecisionMatrixResponse> => {
    const { data } = await spkApi.getMatrix(programId, 'decision', page, perPage, filters)
    return data.data as SpkDecisionMatrixResponse
  },

  fetchNormalizedMatrix: async (programId: string, page: number, perPage: number, filters?: Record<string, string>): Promise<SpkNormalizedMatrixResponse> => {
    const { data } = await spkApi.getMatrix(programId, 'normalized', page, perPage, filters)
    return data.data as SpkNormalizedMatrixResponse
  },

  fetchWeightedMatrix: async (programId: string, page: number, perPage: number, filters?: Record<string, string>): Promise<SpkWeightedMatrixResponse> => {
    const { data } = await spkApi.getMatrix(programId, 'weighted', page, perPage, filters)
    return data.data as SpkWeightedMatrixResponse
  },
}