import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
    { path: '/',            name: 'home',     component: () => import('../pages/HomePage.vue') },
    { path: '/questions/:slug', name: 'question', component: () => import('../pages/QuestionPage.vue') },
    { path: '/ask',         name: 'ask',      component: () => import('../pages/AskPage.vue'),      meta: { requiresAuth: true } },
    { path: '/tags',           name: 'tags',    component: () => import('../pages/TagsPage.vue') },
    { path: '/tags/:slug',     name: 'tag',     component: () => import('../pages/TagPage.vue') },
    { path: '/users/:username', name: 'user', component: () => import('../pages/UserPage.vue') },
    { path: '/login',        name: 'login',    component: () => import('../pages/LoginPage.vue'),    meta: { guestOnly: true } },
    { path: '/register',    name: 'register', component: () => import('../pages/RegisterPage.vue'), meta: { guestOnly: true } },
    { path: '/admin/reports', name: 'admin-reports', component: () => import('../pages/AdminReportsPage.vue'), meta: { requiresAuth: true } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../pages/NotFoundPage.vue') },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, saved) {
        return saved || { top: 0 }
    },
})

router.beforeEach(to => {
    const auth = useAuthStore()
    if (to.meta.requiresAuth && !auth.isAuthenticated) return { name: 'login', query: { redirect: to.fullPath } }
    if (to.meta.guestOnly && auth.isAuthenticated) return { name: 'home' }
})

export default router
