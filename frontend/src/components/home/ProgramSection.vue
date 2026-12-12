<template>
  <section id="program" class="py-32 relative z-10 bg-gradient-to-b from-white to-[#f8fcf9]">
    <div class="container mx-auto px-6">
      
      <div class="flex flex-col md:flex-row justify-between items-end mb-20 gap-8">
        <div class="max-w-3xl">
          <div class="inline-flex items-center gap-3 px-4 py-2 rounded-full bg-primary-light/10 border border-primary-light/20 mb-6">
            <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
            <span class="text-xs font-black text-primary-light uppercase tracking-widest">Katalog Bantuan Tervalidasi</span>
          </div>
          <h2 class="text-5xl md:text-6xl font-[1000] text-gray-900 uppercase tracking-tighter leading-[0.9]">
            Program Bantuan <br/> <span class="text-gold-text italic">Tepat Sasaran.</span>
          </h2>
        </div>
        <p class="text-gray-600 font-bold text-lg md:text-right max-w-md">
          Enam pilar kesejahteraan SABANA. Setiap program terintegrasi dengan sistem validasi objektif untuk memastikan keadilan bagi seluruh Anak Banua.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <div 
          v-for="item in programs" 
          :key="item.title"
          class="group relative bg-white rounded-[2rem] p-8 border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(45,106,79,0.08)] hover:-translate-y-1 transition-all duration-500 flex flex-col h-full overflow-hidden"
        >
          <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-bl from-gold/10 to-transparent rounded-bl-full opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>

          <div class="flex justify-between items-start mb-8 relative z-10">
            <div class="w-16 h-16 bg-primary-light rounded-[1.25rem] flex items-center justify-center shadow-lg group-hover:scale-110 group-hover:rotate-3 transition-transform duration-500">
              <component :is="item.icon" class="w-8 h-8 text-white" aria-hidden="true" />
            </div>
            <div class="px-3 py-1 bg-gray-100 border border-gray-200 rounded-full">
              <span class="text-xs font-black text-gray-700 uppercase tracking-widest">{{ item.badge }}</span>
            </div>
          </div>

          <h3 class="text-2xl font-black text-gray-800 mb-4 tracking-tight group-hover:text-primary-light transition-colors">{{ item.title }}</h3>
          
          <ul class="space-y-3 flex-grow mb-8 relative z-10">
            <li v-for="sub in item.subs" :key="sub" class="flex items-start gap-3">
              <div class="mt-2 w-1.5 h-1.5 rounded-full bg-gold shrink-0"></div>
              <p class="text-sm font-bold text-gray-600 leading-relaxed">
                {{ sub }}
              </p>
            </li>
          </ul>

          <div class="pt-6 border-t border-gray-100 relative z-10 mt-auto">
            <p class="text-xs font-black text-gray-600 uppercase tracking-widest mb-2">Parameter Validasi Sistem:</p>
            <div class="flex flex-wrap gap-2">
              <span v-for="param in item.parameters" :key="param" class="px-2.5 py-1 bg-primary-light/5 text-primary-light text-xs font-bold rounded-md border border-primary-light/10">
                {{ param }}
              </span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
</template>

<script setup lang="ts">
import { AcademicCapIcon, BriefcaseIcon, GlobeAltIcon, HeartIcon, UserGroupIcon, UsersIcon } from '@heroicons/vue/24/outline';
const programs = [
  {
    title: 'Bantuan Keluarga',
    badge: 'Siklus 6 Bulan',
    icon: UsersIcon,
    subs: [
      'Bantuan Pangan Langsung (Sembako) rutin untuk keluarga prasejahtera.',
      'Dukungan ekonomi khusus masyarakat di bawah garis kemiskinan.'
    ],
    parameters: ['Penghasilan', 'Tanggungan', 'Daya Listrik']
  },
  {
    title: 'Beasiswa Banua',
    badge: 'Validasi Rapor',
    icon: AcademicCapIcon,
    subs: [
      'Beasiswa Prestasi bagi pelajar dari keluarga kurang mampu.',
      'Bantuan perlengkapan dasar sekolah (Seragam & Alat Tulis).'
    ],
    parameters: ['Nilai Akademik', 'Status Aktif', 'Ekonomi Orang Tua']
  },
  {
    title: 'Banua Sehat',
    badge: 'Verifikasi Medis',
    icon: HeartIcon,
    subs: [
      'Subsidi iuran JKN/BPJS Kesehatan bagi warga prasejahtera.',
      'Program nutrisi tambahan balita untuk pencegahan stunting.'
    ],
    parameters: ['Data Stunting', 'Riwayat JKN', 'Penghasilan']
  },
  {
    title: 'Pemberdayaan UMKM',
    badge: 'Validasi Usaha',
    icon: BriefcaseIcon,
    subs: [
      'Bantuan modal usaha mikro dan alat kerja bagi kepala keluarga.',
      'Pelatihan keterampilan mandiri untuk penguatan ekonomi lokal.'
    ],
    parameters: ['Foto Tempat Usaha', 'Lama Usaha', 'Pendapatan Harian']
  },
  {
    title: 'Lansia Berdaya',
    badge: 'Validasi NIK',
    icon: UserGroupIcon,
    subs: [
      'Paket sembako khusus bulanan bagi lansia non-produktif.',
      'Layanan kunjungan kesehatan rumah (Home Care) rutin.'
    ],
    parameters: ['Usia > 60 Tahun', 'Status Tanggungan', 'Kondisi Fisik']
  },
  {
    title: 'Banua Peduli',
    badge: 'Respons Cepat',
    icon: GlobeAltIcon,
    subs: [
      'Bantuan tanggap darurat musibah kebakaran pemukiman.',
      'Rehabilitasi sarana dasar pasca musibah banjir.'
    ],
    parameters: ['Koordinat Lokasi', 'Foto Kejadian', 'Verifikasi Lapangan']
  }
];
</script>