import type { RouteLocationNormalized, RouteLocationRaw } from 'vue-router'
import { useAuthStore, type Role } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    title: string
    /** Accessible sans être connecté */
    public?: boolean
    /** Rôles autorisés ; absent = tout utilisateur connecté */
    roles?: Role[]
  }
}

/**
 * Masque les écrans auxquels l'utilisateur n'a pas accès.
 *
 * Simple confort d'affichage : le contrôle d'accès réel est toujours fait par l'API.
 */
export async function authGuard(to: RouteLocationNormalized): Promise<true | RouteLocationRaw> {
  if (to.meta.public) {
    return true
  }

  const auth = useAuthStore()

  // Après un rechargement, le jeton en mémoire est perdu : on tente de restaurer la session
  if (!auth.isAuthenticated && !(await auth.refresh())) {
    return { name: 'connexion', query: { redirect: to.fullPath } }
  }

  if (to.meta.roles && !to.meta.roles.some((role) => auth.hasRole(role))) {
    return { name: 'accueil' }
  }

  return true
}
