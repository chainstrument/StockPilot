<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import ApiStatus from '@/components/ApiStatus.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const main = ref<HTMLElement | null>(null)

// À chaque changement d'écran, le focus passe au contenu principal :
// un lecteur d'écran annonce ainsi la nouvelle page (ENF-05).
watch(
  () => route.fullPath,
  async (_, previous) => {
    if (previous === undefined) {
      return
    }
    await nextTick()
    main.value?.focus()
  },
)
</script>

<template>
  <a class="skip-link" href="#contenu">Aller au contenu</a>

  <header class="header">
    <RouterLink to="/" class="brand">StockPilot</RouterLink>
    <nav v-if="auth.isAuthenticated" aria-label="Navigation principale">
      <RouterLink to="/">Tableau de bord</RouterLink>
    </nav>
  </header>

  <main id="contenu" ref="main" tabindex="-1">
    <RouterView />
  </main>

  <footer class="footer">
    <RouterLink to="/donnees-personnelles">Données personnelles</RouterLink>
    <ApiStatus />
  </footer>
</template>

<style scoped>
.skip-link {
  position: absolute;
  left: 1rem;
  top: -3rem;
  padding: 0.5rem 1rem;
  background: var(--color-surface);
  z-index: 10;
}

.skip-link:focus {
  top: 1rem;
}

.header,
.footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 2rem;
  background: var(--color-surface);
}

.brand {
  font-weight: 700;
  font-size: 1.25rem;
  text-decoration: none;
}

main {
  flex: 1;
  padding: 2rem;
}

main:focus {
  outline: none;
}
</style>
