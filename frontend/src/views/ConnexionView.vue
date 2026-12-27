<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError } from '@/api/errors'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const motDePasse = ref('')
const erreur = ref<string | null>(null)
const envoiEnCours = ref(false)

/**
 * Page demandée avant la connexion. Seul un chemin interne est accepté :
 * « //exemple.com » ou une URL complète renverraient vers un autre site.
 */
function destination(): string {
  const redirect = route.query.redirect
  return typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
    ? redirect
    : '/'
}

async function seConnecter(): Promise<void> {
  if (envoiEnCours.value) {
    return
  }

  erreur.value = null
  envoiEnCours.value = true

  try {
    await auth.login(email.value.trim(), motDePasse.value)
    await router.replace(destination())
  } catch (exception) {
    // 401 : message générique de l'API, identique que le compte existe ou non (RG-SEC-03)
    erreur.value =
      exception instanceof ApiError && exception.status < 500
        ? (exception.detail ?? exception.title)
        : 'Connexion impossible pour le moment. Réessayez dans quelques instants.'
  } finally {
    motDePasse.value = ''
    envoiEnCours.value = false
  }
}
</script>

<template>
  <section class="connexion" aria-labelledby="titre-connexion">
    <h1 id="titre-connexion">Connexion</h1>

    <form novalidate @submit.prevent="seConnecter">
      <p v-if="erreur" id="erreur-connexion" class="erreur" role="alert">{{ erreur }}</p>

      <label for="email">E-mail</label>
      <input
        id="email"
        v-model="email"
        type="email"
        name="email"
        autocomplete="username"
        required
        :aria-invalid="erreur !== null"
        :aria-describedby="erreur ? 'erreur-connexion' : undefined"
      />

      <label for="mot-de-passe">Mot de passe</label>
      <input
        id="mot-de-passe"
        v-model="motDePasse"
        type="password"
        name="motDePasse"
        autocomplete="current-password"
        required
        :aria-invalid="erreur !== null"
        :aria-describedby="erreur ? 'erreur-connexion' : undefined"
      />

      <button type="submit" :disabled="envoiEnCours || email === '' || motDePasse === ''">
        {{ envoiEnCours ? 'Connexion…' : 'Se connecter' }}
      </button>
    </form>
  </section>
</template>

<style scoped>
.connexion {
  max-width: 24rem;
  margin: 2rem auto;
}

form {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

label {
  font-weight: 600;
  margin-top: 0.5rem;
}

input {
  padding: 0.5rem;
  font: inherit;
  border: 1px solid #6b7280;
  border-radius: 4px;
}

button {
  margin-top: 1rem;
  padding: 0.6rem 1rem;
  font: inherit;
  font-weight: 600;
  color: #ffffff;
  background: var(--color-link);
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.erreur {
  margin: 0;
  padding: 0.75rem;
  color: var(--color-danger);
  background: #fdecea;
  border-left: 4px solid var(--color-danger);
}
</style>
