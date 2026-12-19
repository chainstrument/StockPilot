import { createRouter, createWebHistory } from 'vue-router'
import { authGuard } from './guards'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'accueil',
      component: () => import('@/views/TableauDeBordView.vue'),
      meta: { title: 'Tableau de bord' },
    },
    {
      path: '/connexion',
      name: 'connexion',
      component: () => import('@/views/ConnexionView.vue'),
      meta: { title: 'Connexion', public: true },
    },
    {
      path: '/donnees-personnelles',
      name: 'donnees-personnelles',
      component: () => import('@/views/DonneesPersonnellesView.vue'),
      meta: { title: 'Données personnelles', public: true },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'introuvable',
      component: () => import('@/views/PageIntrouvableView.vue'),
      meta: { title: 'Page introuvable', public: true },
    },
  ],
})

router.beforeEach(authGuard)

router.afterEach((to) => {
  document.title = `${to.meta.title} · StockPilot`
})

export default router
