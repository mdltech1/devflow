import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../api'

export const useAuthStore = defineStore('auth', () => {
    const user = ref(JSON.parse(localStorage.getItem('user') || 'null'))
    const token = ref(localStorage.getItem('token') || null)

    const isAuthenticated = computed(() => !!token.value)

    async function login(credentials) {
        const { data } = await api.post('/login', credentials)
        setAuth(data)
    }

    async function register(payload) {
        const { data } = await api.post('/register', payload)
        setAuth(data)
    }

    async function logout() {
        try { await api.post('/logout') } catch {}
        clearAuth()
    }

    async function fetchMe() {
        if (!token.value) return
        try {
            const { data } = await api.get('/me')
            user.value = data
            localStorage.setItem('user', JSON.stringify(data))
        } catch (e) {
            // Une coupure réseau ne doit pas déconnecter l'utilisateur.
            if (e.response?.status === 401) clearAuth()
        }
    }

    function setAuth({ user: u, token: t }) {
        user.value = u
        token.value = t
        localStorage.setItem('user', JSON.stringify(u))
        localStorage.setItem('token', t)
    }

    function clearAuth() {
        user.value = null
        token.value = null
        localStorage.removeItem('user')
        localStorage.removeItem('token')
    }

    return { user, token, isAuthenticated, login, register, logout, fetchMe }
})
