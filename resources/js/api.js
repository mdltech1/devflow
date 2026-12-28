import axios from 'axios'

const api = axios.create({
    baseURL: '/api',
    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
})

api.interceptors.request.use(config => {
    const token = localStorage.getItem('token')
    if (token) config.headers.Authorization = `Bearer ${token}`
    return config
})

api.interceptors.response.use(
    res => res,
    err => {
        if (err.response?.status === 401) {
            localStorage.removeItem('token')
            localStorage.removeItem('user')
            window.location.href = '/login'
        }
        if (err.response?.status === 429) {
            err.response.data = { message: 'Trop de tentatives. Patientez une minute avant de réessayer.' }
        }
        return Promise.reject(err)
    }
)

export default api
