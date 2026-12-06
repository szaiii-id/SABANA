import adminApi from './axios'
import type { SpkProgram, SpkData, SpkDecisionMatrixResponse, SpkNormalizedMatrixResponse, SpkWeightedMatrixResponse, SpkRankingResponse } from '../types/spk'

export const spkApi = {
  getPrograms: (search?: string) =>
    adminApi.get<{ status: string; data: SpkProgram[] }>('/spk/programs', {
      params: search ? { search } : {},
    }),

  getSpkData: (programId: string, params?: Record<string, string>) =>
    adminApi.get<{ status: string; data: SpkData }>(`/spk/${programId}`, { params }),

  getRanking: (programId: string, page: number, perPage: number, params?: Record<string, string>) =>
    adminApi.get<{ status: string; data: SpkRankingResponse }>(`/spk/${programId}/ranking`, {
      params: { page, per_page: perPage, ...params },
    }),

  getMatrix: (programId: string, step: string, page: number, perPage: number, params?: Record<string, string>) =>
    adminApi.get<{ status: string; data: SpkDecisionMatrixResponse | SpkNormalizedMatrixResponse | SpkWeightedMatrixResponse }>(`/spk/${programId}/matrix/${step}`, {
      params: { page, per_page: perPage, ...params },
    }),
}