import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import type { RouteLocationNormalized, RouteMeta } from 'vue-router'
import { authGuard } from '@/router/guards'
import { useAuthStore } from '@/stores/auth'
import { fakeToken, jsonResponse } from '@/__tests__/helpers'

function route(meta: RouteMeta, fullPath = '/ecran'): RouteLocationNormalized {
  return { meta, fullPath } as RouteLocationNormalized
}

describe('authGuard', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    // Par défaut, aucune session à restaurer
    vi.stubGlobal('fetch', vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({}, 401)))
  })

  it('laisse passer une page publique', async () => {
    expect(await authGuard(route({ title: 'Connexion', public: true }))).toBe(true)
  })

  it('renvoie vers la connexion sans session, en gardant la page demandée', async () => {
    expect(await authGuard(route({ title: 'Stock' }, '/stock/LYON'))).toEqual({
      name: 'connexion',
      query: { redirect: '/stock/LYON' },
    })
  })

  it('restaure la session avec le cookie après un rechargement', async () => {
    const token = fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER'] })
    vi.stubGlobal('fetch', vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({ token })))

    expect(await authGuard(route({ title: 'Stock' }))).toBe(true)
    expect(useAuthStore().isAuthenticated).toBe(true)
  })

  it('laisse passer un utilisateur qui a le rôle', async () => {
    useAuthStore().setToken(fakeToken({ username: 'a@b.c', roles: ['ROLE_ADMIN'] }))

    expect(await authGuard(route({ title: 'Audit', roles: ['ROLE_ADMIN'] }))).toBe(true)
  })

  it("renvoie vers l'accueil un utilisateur sans le rôle", async () => {
    useAuthStore().setToken(fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER'] }))

    expect(await authGuard(route({ title: 'Audit', roles: ['ROLE_ADMIN'] }))).toEqual({
      name: 'accueil',
    })
  })
})
