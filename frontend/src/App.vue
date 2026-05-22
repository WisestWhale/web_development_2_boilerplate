<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from './stores/auth.js'
import AppLayout from './components/layout/AppLayout.vue'

const auth  = useAuthStore()
const ready = ref(false)

onMounted(async () => {
  if (auth.token) {
    await auth.fetchMe()
  }
  ready.value = true
})
</script>

<template>
  <div v-if="!ready" class="loading-screen">
    <div class="loading-spinner" />
  </div>

  <AppLayout v-else>
    <router-view v-slot="{ Component }">
  <transition name="fade">
    <component :is="Component" />
  </transition>
</router-view>
  </AppLayout>
</template>

<style>
.fade-enter-active,.fade-leave-active{transition:opacity .18s ease,transform .18s ease}
.fade-enter-from{opacity:0;transform:translateY(6px)}
.fade-leave-to{opacity:0;transform:translateY(-4px)}

.loading-screen {
  min-height: 100vh;
  background: #050507;
  display: flex;
  align-items: center;
  justify-content: center;
}
.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid rgba(201,168,76,0.2);
  border-top-color: #c9a84c;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>