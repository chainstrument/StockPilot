<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { apiRequest } from '@/api/client'

type Status = 'verification' | 'disponible' | 'indisponible'

const status = ref<Status>('verification')

const labels: Record<Status, string> = {
  verification: 'API : vérification…',
  disponible: 'API disponible',
  indisponible: 'API indisponible',
}

onMounted(async () => {
  try {
    await apiRequest('/health', { skipRefresh: true })
    status.value = 'disponible'
  } catch {
    status.value = 'indisponible'
  }
})
</script>

<template>
  <span class="api-status" :class="`api-status--${status}`" role="status">
    {{ labels[status] }}
  </span>
</template>

<style scoped>
.api-status::before {
  content: '●';
  margin-right: 0.35em;
}

.api-status--disponible::before {
  color: var(--color-success);
}

.api-status--indisponible::before {
  color: var(--color-danger);
}
</style>
