import { api, csrfCookie, sessionApi } from './client'
import type { ApiEnvelope, User } from '../types'

export const authApi = {
  async me() { return (await api.get<ApiEnvelope<{user: User}>>('/me')).data.data.user },
  async login(email: string, password: string) { await csrfCookie(); return (await sessionApi.post<ApiEnvelope<{user: User}>>('/login', { email, password })).data.data.user },
  async register(name: string, email: string, password: string, password_confirmation: string) { await csrfCookie(); return (await sessionApi.post<ApiEnvelope<{user: User}>>('/register', { name, email, password, password_confirmation })).data.data.user },
  async logout() { await csrfCookie(); await sessionApi.post('/logout') },
}
