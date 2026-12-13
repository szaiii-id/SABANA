<template>
  <div class="fixed top-0 left-0 w-full z-50 flex justify-center p-6">
    <nav 
      :class="[
        'relative grid grid-cols-[1fr_auto_1fr] items-center shadow-xl border transition-all duration-500 md:flex md:justify-between',
        'w-full max-w-[1100px] h-16 rounded-2xl md:rounded-full px-4 md:px-8',
        isScrolled 
          ? 'bg-primary-light/90 backdrop-blur-md border-white/20 shadow-primary-light/20' 
          : 'bg-white/90 backdrop-blur-md border-gold/30'
      ]"
    >
      <router-link to="/" class="order-2 flex items-center group justify-self-center md:order-none md:justify-self-auto">
        <span 
          :class="[
            'font-black italic tracking-tighter text-xl transition-colors',
            isScrolled ? 'text-[#E9EDC9]' : 'text-primary-light'
          ]"
        >
          SABANA
        </span>
      </router-link>

      <div class="hidden md:flex items-center gap-8">
        <a 
          v-for="item in navItems" 
          :key="item.id" 
          @click.prevent="scrollToSection(item.id)"
          :class="[
            'text-sm font-bold transition-all duration-300 cursor-pointer relative py-1',
            activeSection === item.id 
              ? 'text-gold-text scale-110' 
              : (isScrolled ? 'text-white/70 hover:text-white' : 'text-gray-600 hover:text-primary-light')
          ]"
        >
          {{ item.name }}
          <span 
            v-if="activeSection === item.id"
            class="absolute bottom-0 left-0 w-full h-0.5 bg-gold rounded-full"
          ></span>
        </a>
      </div>

      <button
        type="button"
        :class="[
          'md:hidden order-1 inline-flex min-h-11 items-center gap-2 justify-self-start rounded-full px-4 py-2 text-sm font-black shadow-md transition-colors',
          isScrolled ? 'bg-gold text-primary' : 'bg-primary-light text-white',
        ]"
        :aria-expanded="menuOpen"
        aria-label="Menu: buka atau tutup menu"
        @click="menuOpen = !menuOpen"
      >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
        <span>Menu</span>
      </button>

      <router-link
        :to="{ name: 'login' }"
        :class="[
          'order-3 justify-self-end md:order-none px-5 md:px-6 py-2 text-sm font-bold rounded-full transition-all duration-300 shadow-md active:scale-95',
          isScrolled 
            ? 'bg-gold text-white hover:bg-white hover:text-primary-light' 
            : 'bg-primary-light text-white hover:bg-gold'
        ]"
      >
        Masuk
      </router-link>

      <div
        v-if="menuOpen"
        class="absolute top-full left-0 right-0 mt-2 md:hidden bg-white border border-gold/30 rounded-2xl shadow-xl p-2"
      >
        <button
          v-for="item in navItems"
          :key="item.id"
          type="button"
          class="block w-full text-left px-4 py-3 rounded-xl text-sm font-bold text-gray-700 hover:bg-[#FDF8F4]"
          @click="scrollToSection(item.id); menuOpen = false"
        >
          {{ item.name }}
        </button>
      </div>
    </nav>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';

const isScrolled = ref(false);
const activeSection = ref('beranda');
const menuOpen = ref(false);

const navItems = [
  { name: 'Beranda', id: 'beranda' },
  { name: 'Program', id: 'program' },
  { name: 'Panduan', id: 'panduan' },
  { name: 'Tentang', id: 'tentang' },
  { name: 'Kontak', id: 'kontak' },
];

const scrollToSection = (id: string) => {
  const element = document.getElementById(id);
  if (element) {
    activeSection.value = id;
    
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

const handleObserver = () => {
  const options = {
    root: null,
    rootMargin: '-150px 0px -150px 0px',
    threshold: 0.2
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        activeSection.value = entry.target.id;
      }
    });
  }, options);

  navItems.forEach((item) => {
    const el = document.getElementById(item.id);
    if (el) observer.observe(el);
  });
};

const handleScroll = () => {
  isScrolled.value = window.scrollY > 50;
};

onMounted(() => {
  window.addEventListener('scroll', handleScroll);
  setTimeout(handleObserver, 1000); 
});

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll);
});
</script>