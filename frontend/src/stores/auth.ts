import { computed, ref } from 'vue'
import { defineStore } from 'pinia'

export type Role = 'ROLE_ADMIN' | 'ROLE_MANAGER' | 'ROLE_VIEWER'

export interface User {
  email: string
  roles: Role[]
}

/** Hiérarchie des rôles : ROLE_ADMIN > ROLE_MANAGER > ROLE_VIEWER */
const INHERITED_ROLES: Record<Role, Role[]> = {
  ROLE_ADMIN: ['ROLE_ADMIN', 'ROLE_MANAGER', 'ROLE_VIEWER'],
  ROLE_MANAGER: ['ROLE_MANAGER', 'ROLE_VIEWER'],
  ROLE_VIEWER: ['ROLE_VIEWER'],
}

const REFRESH_URL = '/api/token/refresh'

/**
 * Session de l'utilisateur.
 *
 * Le jeton d'accès reste en mémoire : jamais dans localStorage ni sessionStorage,
 * où un script injecté pourrait le lire (RG-SEC-01). Après un rechargement de page,
 * la session est restaurée grâce au cookie de renouvellement HttpOnly.
 *
 * Les rôles lus dans le jeton ne servent qu'à l'affichage : l'API refait
 * tous les contrôles d'accès.
 */
export const useAuthStore = defineStore('auth', () => {
  const accessToken = ref<string | null>(null)
  const user = ref<User | null>(null)

  const isAuthenticated = computed(() => accessToken.value !== null)

  function setToken(token: string): void {
    const payload = decodePayload(token)
    if (payload === null) {
      clear()
      return
    }

    accessToken.value = token
    user.value = payload
  }

  function clear(): void {
    accessToken.value = null
    user.value = null
  }

  function hasRole(role: Role): boolean {
    return user.value?.roles.some((owned) => INHERITED_ROLES[owned]?.includes(role)) ?? false
  }

  // Une seule demande de renouvellement à la fois, partagée par les appels simultanés
  let pendingRefresh: Promise<boolean> | null = null

  function refresh(): Promise<boolean> {
    pendingRefresh ??= requestNewToken().finally(() => {
      pendingRefresh = null
    })

    return pendingRefresh
  }

  async function requestNewToken(): Promise<boolean> {
    try {
      const response = await fetch(REFRESH_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      })

      if (response.ok) {
        const { token } = (await response.json()) as { token?: unknown }
        if (typeof token === 'string') {
          setToken(token)
          return isAuthenticated.value
        }
      }
    } catch {
      // Réseau indisponible : traité comme un échec du renouvellement
    }

    clear()
    return false
  }

  return { accessToken, user, isAuthenticated, setToken, clear, hasRole, refresh }
})

function decodePayload(token: string): User | null {
  try {
    const part = token.split('.')[1]
    if (part === undefined) {
      return null
    }

    const json = atob(part.replace(/-/g, '+').replace(/_/g, '/'))
    const payload = JSON.parse(json) as { username?: unknown; roles?: unknown }

    if (typeof payload.username !== 'string' || !Array.isArray(payload.roles)) {
      return null
    }

    return {
      email: payload.username,
      roles: payload.roles.filter((role): role is Role => role in INHERITED_ROLES),
    }
  } catch {
    return null
  }
}
