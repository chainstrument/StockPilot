import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import App from '@/App.vue'
import router from '@/router'
import { jsonResponse } from './helpers'

async function mountApp(path: string) {
  const pinia = createPinia()
  setActivePinia(pinia)

  await router.push(path)
  await router.isReady()

  const wrapper = mount(App, { global: { plugins: [pinia, router] }, attachTo: document.body })
  await flushPromises()

  return wrapper
}

describe('App', () => {
  beforeEach(() => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockImplementation(async (url) =>
          url === '/api/health' ? jsonResponse({ status: 'ok' }) : jsonResponse({}, 401),
        ),
    )
  })

  it("propose un lien d'évitement vers le contenu principal", async () => {
    const wrapper = await mountApp('/connexion')

    const skipLink = wrapper.find('a.skip-link')
    expect(skipLink.attributes('href')).toBe('#contenu')
    expect(wrapper.find('main#contenu').exists()).toBe(true)

    wrapper.unmount()
  })

  it("affiche l'état de l'API", async () => {
    const wrapper = await mountApp('/connexion')

    expect(wrapper.find('[role="status"]').text()).toBe('API disponible')

    wrapper.unmount()
  })

  it('renvoie un visiteur non connecté vers la connexion', async () => {
    const wrapper = await mountApp('/')

    expect(router.currentRoute.value.name).toBe('connexion')
    expect(wrapper.find('h1').text()).toBe('Connexion')
    expect(document.title).toBe('Connexion · StockPilot')

    wrapper.unmount()
  })
})
