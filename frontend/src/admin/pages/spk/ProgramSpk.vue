<template>
  <div class="flex flex-col h-full px-4 md:px-6 py-6">
    
    <div class="flex items-center gap-4 mb-6">
      <button @click="goBack" class="p-2.5 bg-white border border-sand rounded-xl hover:bg-cream transition-colors" title="Kembali">
        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
      </button>
      <div>
        <h2 class="text-2xl font-black text-primary tracking-tight">{{ spkData?.program.name || 'Memuat...' }}</h2>
        <div v-if="spkData" class="flex flex-wrap gap-3 mt-1 text-xs text-sage">
          <span>Kuota: <strong class="text-primary">{{ spkData?.program.quota_total ?? '-' }}</strong></span>
          <span>Alternatif: <strong class="text-primary">{{ spkData?.total_alternatives }}</strong></span>
          <span>Kriteria: <strong class="text-primary">{{ spkData?.criteria.length }}</strong></span>
        </div>
      </div>
    </div>

    <div v-if="isLoading" class="flex items-center justify-center py-20">
      <div class="flex items-center gap-2 text-sage text-sm">
        <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        Memuat data SPK...
      </div>
    </div>

    <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-2xl p-6 text-center">
      <p class="text-sm font-bold text-red-700">{{ error }}</p>
      <button @click="applyFilter" class="mt-3 px-4 py-2 bg-red-600 text-white text-xs font-bold rounded-xl hover:bg-red-700 transition-colors">Coba Lagi</button>
    </div>

    <template v-else-if="spkData">

      <SpkFormulaCard class="mb-5" />

      <div class="bg-white border border-sand rounded-2xl p-5 mb-5">
        <div class="flex flex-wrap gap-3 items-end">
          <div class="w-full min-[480px]:w-auto"><label class="block text-xs font-bold text-sage uppercase mb-1">Kabupaten</label><select v-model="filters.regency_id" @change="onRegencyChange" class="min-h-11 w-full min-[480px]:w-auto px-3 py-2 rounded-lg border border-sand text-xs font-bold text-primary bg-white outline-none"><option value="">Semua</option><option v-for="r in regencies" :key="r.id" :value="r.id">{{ r.name }}</option></select></div>
          <div class="w-full min-[480px]:w-auto"><label class="block text-xs font-bold text-sage uppercase mb-1">Kecamatan</label><select v-model="filters.district_id" @change="onDistrictChange" :disabled="!filters.regency_id" class="min-h-11 w-full min-[480px]:w-auto px-3 py-2 rounded-lg border border-sand text-xs font-bold text-primary bg-white outline-none disabled:opacity-50"><option value="">Semua</option><option v-for="d in districts" :key="d.id" :value="d.id">{{ d.name }}</option></select></div>
          <div class="w-full min-[480px]:w-auto"><label class="block text-xs font-bold text-sage uppercase mb-1">Desa</label><select v-model="filters.village_id" :disabled="!filters.district_id" class="min-h-11 w-full min-[480px]:w-auto px-3 py-2 rounded-lg border border-sand text-xs font-bold text-primary bg-white outline-none disabled:opacity-50"><option value="">Semua</option><option v-for="v in villages" :key="v.id" :value="v.id">{{ v.name }}</option></select></div>
          <div class="w-full min-[480px]:w-auto"><label class="block text-xs font-bold text-sage uppercase mb-1">Status</label><select v-model="filters.status" class="min-h-11 w-full min-[480px]:w-auto px-3 py-2 rounded-lg border border-sand text-xs font-bold text-primary bg-white outline-none"><option value="">Semua</option><option value="pending">Pending</option><option value="validated">Disetujui</option><option value="rejected">Ditolak</option><option value="completed">Selesai</option><option value="needs_revision">Revisi</option></select></div>
          <button @click="applyFilter" class="min-h-11 w-full min-[480px]:w-auto px-4 py-2 bg-primary text-white text-xs font-bold rounded-lg hover:bg-primary-light transition-colors">Terapkan</button>
        </div>
      </div>
      
      <SpkCriteriaTable :criteria="spkData.criteria" class="mb-5" />

      <div class="bg-white border border-sand rounded-2xl overflow-hidden shadow-sm mb-5">
        <div class="border-b border-sand bg-cream px-4 py-4 sm:px-8 sm:py-5">
          <div class="flex items-start justify-center">
            <template v-for="(step, idx) in steps" :key="idx">
              <button type="button" @click="onStepClick(idx)" :aria-current="idx === currentStep ? 'step' : undefined" :class="['flex min-w-0 flex-1 flex-col items-center cursor-pointer sm:flex-none', idx <= currentStep ? 'text-primary' : 'text-[#B8A99A]']">
                <span :class="['flex h-9 w-9 items-center justify-center rounded-full text-sm font-black transition-all sm:h-10 sm:w-10', idx < currentStep ? 'bg-green-500 text-white' : idx === currentStep ? 'bg-primary text-white ring-4 ring-primary/20' : 'bg-sand text-[#8B7355]']">{{ idx < currentStep ? '✓' : idx + 1 }}</span>
                <span class="mt-1.5 w-full px-0.5 text-center text-xs font-bold leading-tight sm:mt-2">{{ step }}</span>
              </button>
              <div v-if="idx < steps.length - 1" :class="['mx-1 mt-4 h-1 min-w-3 flex-1 rounded-full transition-all sm:mx-2 sm:mt-5', idx < currentStep ? 'bg-green-500' : 'bg-sand']"></div>
            </template>
          </div>
        </div>

        <div v-if="isMatrixLoading" class="flex items-center justify-center py-12">
          <div class="flex items-center gap-2 text-sage text-sm">
            <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            Memuat data...
          </div>
        </div>

        <div v-else class="p-3 sm:p-6">
          <div v-if="currentStep === 0"><SpkDecisionMatrix :data="decisionData.data" :criteria="spkData.criteria" /></div>
          <div v-else-if="currentStep === 1"><SpkNormalizedMatrix :data="normalizedData.data" :criteria="spkData.criteria" /></div>
          <div v-else-if="currentStep === 2"><SpkWeightedMatrix :data="weightedData.data" :criteria="spkData.criteria" /></div>
          <div v-else-if="currentStep === 3"><SpkRankingTable :data="rankingData.data" :quota="spkData.program.quota_total" /></div>
        </div>

        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 border-t border-sand bg-cream px-4 py-3 sm:flex sm:justify-between sm:px-6 sm:py-4">
          <button @click="onPrevStep" :disabled="currentStep === 0" class="min-h-11 justify-self-start whitespace-nowrap rounded-xl border border-sand bg-white px-3 py-2.5 text-xs font-bold text-primary transition-colors hover:bg-primary hover:text-white disabled:opacity-40 disabled:cursor-not-allowed sm:px-5">Sebelumnya</button>
          <div class="order-3 col-span-3 flex items-center justify-center gap-1 sm:order-none sm:col-span-1 sm:gap-3">
            <button @click="onPrevPage" :disabled="currentPage <= 1" aria-label="Halaman sebelumnya" class="flex min-h-11 min-w-11 items-center justify-center rounded-lg px-3 py-1.5 text-xs font-bold transition-colors" :class="currentPage <= 1 ? 'text-gray-300 cursor-not-allowed' : 'text-primary hover:bg-primary/10'">Prev</button>
            <span class="text-xs font-bold text-primary tabular-nums">{{ currentPage }} / {{ totalPages }}</span>
            <button @click="onNextPage" :disabled="currentPage >= totalPages" aria-label="Halaman berikutnya" class="flex min-h-11 min-w-11 items-center justify-center rounded-lg px-3 py-1.5 text-xs font-bold transition-colors" :class="currentPage >= totalPages ? 'text-gray-300 cursor-not-allowed' : 'text-primary hover:bg-primary/10'">Next</button>
          </div>
          <button @click="onNextStep" :disabled="currentStep === steps.length - 1" class="min-h-11 justify-self-end whitespace-nowrap rounded-xl bg-primary px-3 py-2.5 text-xs font-bold text-white transition-colors hover:bg-primary-light disabled:opacity-40 disabled:cursor-not-allowed sm:px-5">Berikutnya</button>
        </div>
      </div>

      <SpkSummaryCards :summary="spkData.summary" />

    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSpk } from '../../composables/useSpk'
import { useRegion } from '../../composables/useRegion'
import SpkCriteriaTable from '../../components/spk/SpkCriteriaTable.vue'
import SpkDecisionMatrix from '../../components/spk/SpkDecisionMatrix.vue'
import SpkNormalizedMatrix from '../../components/spk/SpkNormalizedMatrix.vue'
import SpkWeightedMatrix from '../../components/spk/SpkWeightedMatrix.vue'
import SpkRankingTable from '../../components/spk/SpkRankingTable.vue'
import SpkSummaryCards from '../../components/spk/SpkSummaryCards.vue'
import SpkFormulaCard from '../../components/spk/SpkFormulaCard.vue'

const route = useRoute()
const router = useRouter()

const {
  spkData,
  isLoading,
  isMatrixLoading,
  error,
  rankingData,
  decisionData,
  normalizedData,
  weightedData,
  fetchSpkData,
  fetchRanking,
  fetchDecisionMatrix,
  fetchNormalizedMatrix,
  fetchWeightedMatrix,
  resetSpkData,
} = useSpk()

const { regencies, districts, villages, fetchRegencies, fetchDistricts, fetchVillages } = useRegion()

const programId = route.params.programId as string
const steps = ['Keputusan', 'Normalisasi', 'Terbobot', 'Ranking']
const currentStep = ref(0)
const currentPage = ref(1)

const filters = reactive({
  regency_id: '',
  district_id: '',
  village_id: '',
  status: '',
})

const goBack = () => {
  resetSpkData()
  router.push({ name: 'admin.spk' })
}

const onRegencyChange = async () => {
  filters.district_id = ''
  filters.village_id = ''
  districts.value = []
  villages.value = []
  if (filters.regency_id) await fetchDistricts(filters.regency_id)
}

const onDistrictChange = async () => {
  filters.village_id = ''
  villages.value = []
  if (filters.district_id) await fetchVillages(filters.district_id)
}

const getActiveFilters = (): Record<string, string> => {
  const p: Record<string, string> = {}
  if (filters.village_id) p.village_id = filters.village_id
  else if (filters.district_id) p.district_id = filters.district_id
  else if (filters.regency_id) p.regency_id = filters.regency_id
  if (filters.status) p.status = filters.status
  return p
}

const applyFilter = () => {
  currentPage.value = 1
  currentStep.value = 0
  fetchSpkData(programId, getActiveFilters()).then(() => {
    fetchDecisionMatrix(programId, 1, getActiveFilters())
  })
}

const totalPages = computed(() => {
  if (currentStep.value === 0) return decisionData.value.total_pages
  if (currentStep.value === 1) return normalizedData.value.total_pages
  if (currentStep.value === 2) return weightedData.value.total_pages
  if (currentStep.value === 3) return rankingData.value.total_pages
  return 1
})

const onStepClick = (idx: number) => {
  if (currentStep.value === idx) return
  currentStep.value = idx
  currentPage.value = 1
}

const onPrevStep = () => {
  if (currentStep.value > 0) {
    currentStep.value--
    currentPage.value = 1
  }
}

const onNextStep = () => {
  if (currentStep.value < steps.length - 1) {
    currentStep.value++
    currentPage.value = 1
  }
}

const onPrevPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--
  }
}

const onNextPage = () => {
  if (currentPage.value < totalPages.value) {
    currentPage.value++
  }
}

// Watch step: fetch data kalau belum ada
watch(currentStep, (newStep, oldStep) => {
  if (newStep === oldStep) return
  currentPage.value = 1

  if (newStep === 0 && decisionData.value.data.length === 0) {
    fetchDecisionMatrix(programId, 1, getActiveFilters())
  } else if (newStep === 1 && normalizedData.value.data.length === 0) {
    fetchNormalizedMatrix(programId, 1, getActiveFilters())
  } else if (newStep === 2 && weightedData.value.data.length === 0) {
    fetchWeightedMatrix(programId, 1, getActiveFilters())
  } else if (newStep === 3 && rankingData.value.data.length === 0) {
    fetchRanking(programId, 1, getActiveFilters())
  }
})

// Watch page
watch(currentPage, (newPage, oldPage) => {
  if (newPage === oldPage) return

  if (currentStep.value === 0) {
    fetchDecisionMatrix(programId, newPage, getActiveFilters())
  } else if (currentStep.value === 1) {
    fetchNormalizedMatrix(programId, newPage, getActiveFilters())
  } else if (currentStep.value === 2) {
    fetchWeightedMatrix(programId, newPage, getActiveFilters())
  } else if (currentStep.value === 3) {
    fetchRanking(programId, newPage, getActiveFilters())
  }
})

onMounted(async () => {
  await fetchRegencies()
  await fetchSpkData(programId)
  // Fetch decision matrix setelah spkData siap
  await fetchDecisionMatrix(programId, 1)
})
</script>