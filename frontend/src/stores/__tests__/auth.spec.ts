import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import { fakeToken, jsonResponse } from '@/__tests__/helpers'

describe('useAuthStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.unstubAllGlobals()
  })

  it("lit l'utilisateur et ses rôles dans le jeton", () => {
    const auth = useAuthStore()
    auth.setToken(fakeToken({ username: 'manager@stockpilot.local', roles: ['ROLE_MANAGER'] }))

    expect(auth.isAuthenticated).toBe(true)
    expect(auth.user).toEqual({ email: 'manager@stockpilot.local', roles: ['ROLE_MANAGER'] })
  })

  it('refuse un jeton illisible', () => {
    const auth = useAuthStore()
    auth.setToken('pas-un-jwt')

    expect(auth.isAuthenticated).toBe(false)
    expect(auth.user).toBeNull()
  })

  it('ignore les rôles inconnus', () => {
    const auth = useAuthStore()
    auth.setToken(fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER', 'ROLE_INVENTE'] }))

    expect(auth.user?.roles).toEqual(['ROLE_VIEWER'])
  })

  it('applique la hiérarchie des rôles', () => {
    const auth = useAuthStore()
    auth.setToken(fakeToken({ username: 'a@b.c', roles: ['ROLE_MANAGER'] }))

    expect(auth.hasRole('ROLE_VIEWER')).toBe(true)
    expect(auth.hasRole('ROLE_MANAGER')).toBe(true)
    expect(auth.hasRole('ROLE_ADMIN')).toBe(false)
  })

  it("n'accorde aucun rôle sans session", () => {
    expect(useAuthStore().hasRole('ROLE_VIEWER')).toBe(false)
  })

  it('ne conserve le jeton dans aucun stockage du navigateur', () => {
    const auth = useAuthStore()
    const token = fakeToken({ username: 'a@b.c', roles: ['ROLE_ADMIN'] })
    auth.setToken(token)

    const stored = [...Object.values(localStorage), ...Object.values(sessionStorage)]
    expect(stored).not.toContain(token)
  })

  it('renouvelle le jeton avec le cookie', async () => {
    const token = fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER'] })
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({ token }))
    vi.stubGlobal('fetch', fetchMock)

    const auth = useAuthStore()

    expect(await auth.refresh()).toBe(true)
    expect(auth.accessToken).toBe(token)
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/token/refresh',
      expect.objectContaining({ method: 'POST', credentials: 'same-origin' }),
    )
  })

  it('ferme la session si le renouvellement échoue', async () => {
    vi.stubGlobal('fetch', vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({}, 401)))

    const auth = useAuthStore()
    auth.setToken(fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER'] }))

    expect(await auth.refresh()).toBe(false)
    expect(auth.isAuthenticated).toBe(false)
  })

  it('ferme la session si le réseau est indisponible', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockRejectedValue(new TypeError('Failed to fetch')),
    )

    expect(await useAuthStore().refresh()).toBe(false)
  })
})
