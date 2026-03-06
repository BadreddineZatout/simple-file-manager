import { reactive } from 'vue'

interface User {
  id: number
  name: string
  email: string
}

interface AuthState {
  token: string | null
  user: User | null
}

const state = reactive<AuthState>({
  token: localStorage.getItem('token'),
  user: null,
})

export function setAuth(token: string, user: User) {
  state.token = token
  state.user = user
  localStorage.setItem('token', token)
}

export function clearAuth() {
  state.token = null
  state.user = null
  localStorage.removeItem('token')
}

export function isAuthenticated(): boolean {
  return !!state.token
}

export default state
