<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <h1>Page introuvable</h1>
  <p>Cette adresse ne correspond à aucune page.</p>
  <p><RouterLink to="/">Retour au tableau de bord</RouterLink></p>
</template>
