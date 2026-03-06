import axios from 'axios'
import authState from '../stores/auth'

const api = axios.create({
  baseURL: '/api',
})

api.interceptors.request.use((config) => {
  if (authState.token) {
    config.headers.Authorization = `Bearer ${authState.token}`
  }
  return config
})

export const register = (name: string, email: string, password: string) =>
  api.post('/auth/register', { name, email, password })

export const login = (email: string, password: string) =>
  api.post('/auth/login', { email, password })

export const logout = () => api.post('/auth/logout')

export const getFiles = (params?: { page?: number; search?: string }) =>
  api.get('/files', { params })

export const uploadFiles = (files: File[]) => {
  const form = new FormData()
  files.forEach((f) => form.append('files[]', f))
  return api.post('/files', form)
}

export const downloadFile = (id: number) =>
  api.get(`/files/${id}/download`, { responseType: 'blob' })

export const deleteFile = (id: number) => api.delete(`/files/${id}`)

export default api
