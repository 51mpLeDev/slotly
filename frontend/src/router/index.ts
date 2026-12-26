import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/login' },
    { path: '/login', component: () => import('../pages/LoginPage.vue'), meta: { guest: true } },
    { path: '/register', component: () => import('../pages/RegisterPage.vue'), meta: { guest: true } },
    { path: '/dashboard', component: () => import('../pages/DashboardPage.vue'), meta: { role: 'admin' } },
    { path: '/dashboard/schedule', component: () => import('../pages/SchedulePage.vue'), meta: { role: 'admin' } },
    { path: '/dashboard/bookings', component: () => import('../pages/AdminBookingsPage.vue'), meta: { role: 'admin' } },
    { path: '/booking/:slug', component: () => import('../pages/PublicBookingPage.vue') },
    { path: '/client/bookings', component: () => import('../pages/ClientBookingsPage.vue'), meta: { role: 'client' } },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.ready) {
    await auth.loadUser()
  }

  if (to.meta.role && auth.user?.role !== to.meta.role) {
    return auth.user?.role === 'admin' ? '/dashboard' : auth.user?.role === 'client' ? '/client/bookings' : '/login'
  }

  if (to.meta.guest && auth.user) {
    return auth.user.role === 'admin' ? '/dashboard' : '/client/bookings'
  }

  return true
})

export default router
