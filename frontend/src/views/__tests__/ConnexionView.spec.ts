import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ConnexionView from '@/views/ConnexionView.vue'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'
import { fakeToken, jsonResponse } from '@/__tests__/helpers'

const token = fakeToken({ username: 'camille@stockpilot.local', roles: ['ROLE_MANAGER'] })

function probleme(status: number, title: string, detail: string): Response {
  return jsonResponse(
    { type: 'about:blank', title, status, detail },
    status,
    'application/problem+json',
  )
}

async function afficher(path = '/connexion') {
  const pinia = createPinia()
  setActivePinia(pinia)
  await router.push(path)
  await router.isReady()

  return mount(ConnexionView, { global: { plugins: [pinia, router] } })
}

async function soumettre(
  wrapper: Awaited<ReturnType<typeof afficher>>,
  email: string,
  motDePasse: string,
) {
  await wrapper.find('#email').setValue(email)
  await wrapper.find('#mot-de-passe').setValue(motDePasse)
  await wrapper.find('form').trigger('submit')
  await flushPromises()
}

// Le router est partagé entre les tests : ses gardes utilisent le store de l'application
// montée. Chaque composant est démonté à la fin de son test.
enableAutoUnmount(afterEach)

describe('ConnexionView', () => {
  beforeEach(() => {
    vi.unstubAllGlobals()
  })

  it('associe chaque champ à son libellé, avec la saisie automatique du navigateur', async () => {
    const wrapper = await afficher()

    expect(wrapper.find('label[for="email"]').text()).toBe('E-mail')
    expect(wrapper.find('#email').attributes('autocomplete')).toBe('username')
    expect(wrapper.find('label[for="mot-de-passe"]').text()).toBe('Mot de passe')
    expect(wrapper.find('#mot-de-passe').attributes('autocomplete')).toBe('current-password')
  })

  it("connecte l'utilisateur et l'emmène à la page demandée", async () => {
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({ token }))
    vi.stubGlobal('fetch', fetchMock)
    const wrapper = await afficher('/connexion?redirect=/stock')

    await soumettre(wrapper, ' camille@stockpilot.local ', 'mot-de-passe')

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/login',
      expect.objectContaining({
        method: 'POST',
        body: JSON.stringify({ email: 'camille@stockpilot.local', motDePasse: 'mot-de-passe' }),
      }),
    )
    expect(useAuthStore().accessToken).toBe(token)
    // La page suivante est chargée à la demande : la navigation se termine un peu après
    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/stock'))
  })

  it('ignore une redirection vers un autre site', async () => {
    vi.stubGlobal('fetch', vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({ token })))
    const wrapper = await afficher('/connexion?redirect=//site-malveillant.example')

    await soumettre(wrapper, 'camille@stockpilot.local', 'mot-de-passe')

    await vi.waitFor(() => expect(router.currentRoute.value.fullPath).toBe('/'))
  })

  it("affiche le message de l'API en cas de refus et efface le mot de passe", async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn<typeof fetch>()
        .mockResolvedValue(
          probleme(401, 'Identifiants invalides', 'E-mail ou mot de passe incorrect.'),
        ),
    )
    const wrapper = await afficher()

    await soumettre(wrapper, 'camille@stockpilot.local', 'mauvais')

    expect(wrapper.find('[role="alert"]').text()).toBe('E-mail ou mot de passe incorrect.')
    expect(wrapper.find('#email').attributes('aria-invalid')).toBe('true')
    expect(wrapper.find('#email').attributes('aria-describedby')).toBe('erreur-connexion')
    expect((wrapper.find('#mot-de-passe').element as HTMLInputElement).value).toBe('')
    expect(useAuthStore().isAuthenticated).toBe(false)
  })

  it('signale le blocage après trop de tentatives', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn<typeof fetch>()
        .mockResolvedValue(
          probleme(
            429,
            'Trop de tentatives',
            'Trop de tentatives de connexion. Réessayez dans 15 minutes.',
          ),
        ),
    )
    const wrapper = await afficher()

    await soumettre(wrapper, 'camille@stockpilot.local', 'mauvais')

    expect(wrapper.find('[role="alert"]').text()).toBe(
      'Trop de tentatives de connexion. Réessayez dans 15 minutes.',
    )
  })

  it("affiche un message générique si l'API est injoignable", async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockRejectedValue(new TypeError('Failed to fetch')),
    )
    const wrapper = await afficher()

    await soumettre(wrapper, 'camille@stockpilot.local', 'mot-de-passe')

    expect(wrapper.find('[role="alert"]').text()).toBe(
      'Connexion impossible pour le moment. Réessayez dans quelques instants.',
    )
  })

  it('désactive le bouton tant que les champs sont vides', async () => {
    const wrapper = await afficher()

    expect(wrapper.find('button[type="submit"]').attributes('disabled')).toBeDefined()

    await wrapper.find('#email').setValue('camille@stockpilot.local')
    await wrapper.find('#mot-de-passe').setValue('mot-de-passe')

    expect(wrapper.find('button[type="submit"]').attributes('disabled')).toBeUndefined()
  })
})
