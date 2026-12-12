<template>
  <section id="beranda" class="relative min-h-screen flex items-center pt-20 pb-10 overflow-hidden">
    <div class="container mx-auto px-6 relative z-10">
      
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">
        
        <div class="lg:col-span-7 flex flex-col items-start text-left">
          
          <h1 class="text-balance text-[2.75rem] leading-[0.95] sm:text-6xl md:text-[6rem] lg:text-[7rem] font-[1000] text-primary-light uppercase tracking-tighter lg:leading-[0.85] mb-6 drop-shadow-sm">
            Keadilan <br/>
            <span class="text-gold-text italic">Untuk Banua.</span>
          </h1>

          <div class="border-l-4 border-gold pl-6 mb-10">
            <h2 class="text-2xl font-black text-gray-800 uppercase tracking-tight mb-2">
              Sarana Bantuan Anak Banua
            </h2>
            <p class="text-lg font-bold text-gray-600 leading-relaxed max-w-xl">
              Platform digital mandiri untuk penyaluran bantuan sosial di Kalimantan Selatan. Transparan, objektif, dan tepat sasaran tanpa perantara.
            </p>
          </div>

          <div class="flex flex-col sm:flex-row items-center gap-4 w-full sm:w-auto">
            <router-link 
            :to="{ name: 'register' }" 
            class="group relative flex items-center justify-center gap-4 w-full sm:w-auto px-10 py-5 bg-primary-light text-white rounded-full overflow-hidden shadow-2xl shadow-primary-light/30 hover:bg-[#1b4332] hover:-translate-y-1 transition-all duration-300 active:scale-95"
          >
            <span class="font-black uppercase tracking-widest text-sm italic z-10">Daftar Sekarang</span>
            </router-link>

            <a 
              href="#panduan" 
              @click.prevent="scrollToSection('panduan')"
              class="flex items-center justify-center w-full sm:w-auto px-10 py-5 bg-white/40 backdrop-blur-md text-primary-light font-black uppercase tracking-widest text-sm rounded-full border border-primary-light/20 hover:bg-white hover:border-primary-light/50 hover:-translate-y-1 transition-all duration-300 shadow-sm"
            >
              Pelajari Alur
            </a>
          </div>
        </div>

        <div class="lg:col-span-5 relative hidden md:block h-[500px]">
          
          <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-80 h-80 border-2 border-dashed border-primary-light/20 rounded-full animate-[spin_60s_linear_infinite] -z-10"></div>
          <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 border border-gold/30 rounded-full animate-[spin_40s_linear_infinite_reverse] -z-10"></div>

        </div>

      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// Fungsi untuk smooth scroll ke Panduan
const scrollToSection = (id: string) => {
  const element = document.getElementById(id);
  if (element) {
    const offset = 100;
    const bodyRect = document.body.getBoundingClientRect().top;
    const elementRect = element.getBoundingClientRect().top;
    const elementPosition = elementRect - bodyRect;
    const offsetPosition = elementPosition - offset;

    window.scrollTo({
      top: offsetPosition,
      behavior: 'smooth'
    });
  }
};
</script>

<style scoped>
@keyframes shimmer {
  100% { transform: translateX(100%); }
}
</style>