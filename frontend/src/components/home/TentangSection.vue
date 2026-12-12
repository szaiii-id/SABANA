<template>
  <section id="tentang" class="relative z-10">
    
    <div class="min-h-screen flex items-center relative py-32 overflow-hidden">
      <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full text-center pointer-events-none select-none opacity-[0.03]">
        <h2 class="text-[15rem] md:text-[25rem] font-black leading-none text-primary-light uppercase tracking-tighter">INTEGRITAS</h2>
      </div>

      <div class="container mx-auto px-6 relative z-10">
        <div class="max-w-5xl">
          <div class="inline-flex items-center gap-4 mb-10">
            <div class="w-12 h-1 bg-gold"></div>
            <span class="text-sm font-black text-gold-text uppercase tracking-[0.3em]">Mengapa SABANA Dibuat?</span>
          </div>

          <h2 class="text-4xl sm:text-5xl md:text-7xl lg:text-8xl font-[1000] text-gray-900 uppercase tracking-tighter leading-[0.95] mb-10 drop-shadow-sm">
            Bukan Sekadar Portal.<br/>
            <span class="text-primary-light italic">Ini Adalah Kepastian.</span>
          </h2>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mt-16 border-t-2 border-gold/20 pt-16 relative">
            <p class="text-xl md:text-2xl font-black text-gray-800 leading-snug relative z-10">
              SABANA (Sarana Bantuan Anak Banua) hadir untuk meruntuhkan keraguan masyarakat terhadap sistem penyaluran bantuan sosial.
            </p>
            <div class="space-y-6 relative z-10">
              <p class="text-base font-bold text-gray-600 leading-relaxed">
                Kami tidak menggunakan sistem pendataan manual yang rentan manipulasi. Setiap keputusan dalam portal ini didasarkan pada data faktual, dieksekusi secara otomatis oleh sistem, dan dapat dipertanggungjawabkan 100%.
              </p>
              <p class="text-base font-bold text-gray-600 leading-relaxed">
                Bantuan sosial bukanlah hadiah, melainkan hak warga negara yang harus disalurkan dengan presisi tanpa intervensi pihak mana pun.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-primary-light py-32 relative">
      <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-gold via-yellow-400 to-gold"></div>

      <div class="container mx-auto px-6">
        <div class="flex flex-col lg:flex-row gap-20">
          
          <div class="lg:w-1/3">
            <h3 class="text-3xl sm:text-4xl lg:text-5xl font-[1000] text-white uppercase italic tracking-tighter leading-tight mb-6">
              Komitmen <br/>
              <span class="text-gold-light">Mutlak</span> Kami.
            </h3>
            <p class="text-white font-bold text-sm leading-relaxed mb-10">
              Sistem ini dibangun dengan aturan yang ketat untuk menutup semua celah kecurangan. Ini adalah janji kami kepada setiap Anak Banua.
            </p>
          </div>

          <div class="lg:w-2/3 grid grid-cols-1 md:grid-cols-2 gap-8">
            
            <div class="p-10 bg-white/5 backdrop-blur-md border border-white/10 rounded-[2.5rem] hover:bg-white/10 transition-colors duration-300 shadow-xl">
              <h4 class="text-gold-light text-2xl font-black uppercase tracking-tight mb-4 flex items-center gap-4">
                <span class="text-3xl">01.</span> Nihil Intervensi
              </h4>
              <p class="text-white font-bold text-sm leading-relaxed">
                Penentuan kelayakan dilakukan murni oleh perhitungan parameter kondisi ekonomi. Tidak ada ruang untuk favoritisme atau istilah "orang dalam". Sistem bersikap buta terhadap status sosial Anda.
              </p>
            </div>

            <div class="p-10 bg-white/5 backdrop-blur-md border border-white/10 rounded-[2.5rem] hover:bg-white/10 transition-colors duration-300 shadow-xl">
              <h4 class="text-gold-light text-2xl font-black uppercase tracking-tight mb-4 flex items-center gap-4">
                <span class="text-3xl">02.</span> Validasi Berlapis
              </h4>
              <p class="text-white font-bold text-sm leading-relaxed">
                Penggunaan foto *real-time* dan kode unik harian memastikan bahwa data tidak bisa dipalsukan atau diwakilkan. Warga yang benar-benar membutuhkan akan selalu terdeteksi oleh sistem.
              </p>
            </div>

            <div class="md:col-span-2 p-10 bg-gold text-primary rounded-[2.5rem] shadow-2xl relative overflow-hidden group">
              <div class="absolute right-0 bottom-0 opacity-10 transform translate-x-10 translate-y-10 group-hover:scale-110 transition-transform duration-700">
                <ScaleIcon class="h-36 w-36" aria-hidden="true" />
              </div>
              <h4 class="text-primary text-2xl font-black uppercase tracking-tight mb-4 flex items-center gap-4 relative z-10">
                <span class="text-3xl">03.</span> Transparansi Alasan
              </h4>
              <p class="text-primary font-bold text-base md:text-lg leading-relaxed max-w-2xl relative z-10">
                SABANA tidak pernah menolak pengajuan tanpa alasan. Setiap warga berhak mengetahui persis parameter mana yang membuat pengajuan mereka disetujui atau ditunda. Keterbukaan adalah hak Anda.
              </p>
            </div>

          </div>
        </div>
      </div>
    </div>
    
  </section>
</template>

<script setup lang="ts">
import { ScaleIcon } from '@heroicons/vue/24/outline';
</script>