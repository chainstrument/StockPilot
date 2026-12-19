import { beforeEach, describe, expect, it, vi, type Mock } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { apiRequest } from '@/api/client'
import { ApiError } from '@/api/errors'
import { useAuthStore } from '@/stores/auth'
import { fakeToken, jsonResponse } from '@/__tests__/helpers'

const ancienJeton = fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER'], v: 1 })
const nouveauJeton = fakeToken({ username: 'a@b.c', roles: ['ROLE_VIEWER'], v: 2 })

function authorizationOf(call: unknown[]): string | undefined {
  const init = call[1] as RequestInit
  return (init.headers as Record<string, string>).Authorization
}

describe('apiRequest', () => {
  let fetchMock: Mock<typeof fetch>

  beforeEach(() => {
    setActivePinia(createPinia())
    fetchMock = vi.fn<typeof fetch>()
    vi.stubGlobal('fetch', fetchMock)
  })

  it('préfixe /api et renvoie le corps JSON', async () => {
    fetchMock.mockResolvedValue(jsonResponse({ status: 'ok' }))

    await expect(apiRequest('/health')).resolves.toEqual({ status: 'ok' })
    expect(fetchMock).toHaveBeenCalledWith('/api/health', expect.anything())
  })

  it("ajoute le jeton d'accès quand il existe", async () => {
    useAuthStore().setToken(ancienJeton)
    fetchMock.mockResolvedValue(jsonResponse({}))

    await apiRequest('/produits')

    expect(authorizationOf(fetchMock.mock.calls[0]!)).toBe(`Bearer ${ancienJeton}`)
  })

  it('envoie le corps en JSON', async () => {
    fetchMock.mockResolvedValue(jsonResponse({}, 201))

    await apiRequest('/produits', { method: 'POST', body: { libelle: 'Marteau' } })

    const init = fetchMock.mock.calls[0]![1] as RequestInit
    expect(init.method).toBe('POST')
    expect(init.body).toBe('{"libelle":"Marteau"}')
    expect((init.headers as Record<string, string>)['Content-Type']).toBe('application/json')
  })

  it('renouvelle le jeton sur une 401 puis rejoue la requête', async () => {
    useAuthStore().setToken(ancienJeton)
    fetchMock
      .mockResolvedValueOnce(jsonResponse({}, 401))
      .mockResolvedValueOnce(jsonResponse({ token: nouveauJeton }))
      .mockResolvedValueOnce(jsonResponse({ ok: true }))

    await expect(apiRequest('/produits')).resolves.toEqual({ ok: true })

    expect(fetchMock.mock.calls[1]![0]).toBe('/api/token/refresh')
    expect(authorizationOf(fetchMock.mock.calls[2]!)).toBe(`Bearer ${nouveauJeton}`)
  })

  it('ne renouvelle le jeton qu’une fois pour des requêtes simultanées', async () => {
    useAuthStore().setToken(ancienJeton)
    fetchMock.mockImplementation(async (url, init) => {
      if (url === '/api/token/refresh') {
        return jsonResponse({ token: nouveauJeton })
      }
      const authorization = (init?.headers as Record<string, string> | undefined)?.Authorization
      return authorization === `Bearer ${nouveauJeton}` ? jsonResponse({}) : jsonResponse({}, 401)
    })

    await Promise.all([apiRequest('/a'), apiRequest('/b'), apiRequest('/c')])

    const refreshCalls = fetchMock.mock.calls.filter(([url]) => url === '/api/token/refresh')
    expect(refreshCalls).toHaveLength(1)
  })

  it('lève une 401 et ferme la session si le renouvellement échoue', async () => {
    const auth = useAuthStore()
    auth.setToken(ancienJeton)
    fetchMock.mockResolvedValue(jsonResponse({}, 401))

    await expect(apiRequest('/produits')).rejects.toMatchObject({ status: 401 })
    expect(auth.isAuthenticated).toBe(false)
  })

  it('ne tente pas de renouvellement avec skipRefresh', async () => {
    fetchMock.mockResolvedValue(jsonResponse({}, 401))

    await expect(apiRequest('/health', { skipRefresh: true })).rejects.toBeInstanceOf(ApiError)
    expect(fetchMock).toHaveBeenCalledTimes(1)
  })

  it('convertit une réponse problem+json en ApiError', async () => {
    fetchMock.mockResolvedValue(
      jsonResponse(
        {
          title: 'Validation Failed',
          detail: 'libelle: Cette valeur ne doit pas être vide.',
          violations: [{ propertyPath: 'libelle', title: 'Cette valeur ne doit pas être vide.' }],
        },
        422,
        'application/problem+json',
      ),
    )

    const error = await apiRequest('/produits', { method: 'POST', body: {} }).catch(
      (e: unknown) => e,
    )

    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).status).toBe(422)
    expect((error as ApiError).title).toBe('Validation Failed')
    expect((error as ApiError).violationFor('libelle')).toBe('Cette valeur ne doit pas être vide.')
    expect((error as ApiError).violationFor('prix')).toBeNull()
  })

  it('gère une erreur sans corps JSON', async () => {
    fetchMock.mockResolvedValue(
      new Response('Bad Gateway', { status: 502, statusText: 'Bad Gateway' }),
    )

    await expect(apiRequest('/health')).rejects.toMatchObject({ status: 502, title: 'Bad Gateway' })
  })
})
