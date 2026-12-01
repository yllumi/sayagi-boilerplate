import { api, ApiError } from './api'
import { clearToken, getToken, setToken } from './storage'
import type { AuthPayload, MePayload, Role, User } from './types'

class AuthStore {
  token = $state<string | null>(getToken())
  user = $state<User | null>(null)
  role = $state<Role | null>(null)
  privileges = $state<Record<string, string[]>>({})
  isSuper = $state(false)
  claims = $state<Record<string, unknown>>({})
  loading = $state(false)
  restoring = $state(false)
  error = $state<string | null>(null)

  get isAuthenticated(): boolean {
    return this.token !== null
  }

  async login(username: string, password: string): Promise<boolean> {
    this.loading = true
    this.error = null

    try {
      const payload = await api.post<AuthPayload>('/auth/login', { username, password })

      this.token = payload.token
      setToken(payload.token)
      this.user = payload.user
      await this.refresh()

      return true
    } catch (error) {
      this.error = error instanceof Error ? error.message : 'Login gagal.'
      return false
    } finally {
      this.loading = false
    }
  }

  async refresh(): Promise<void> {
    if (this.token === null) {
      return
    }

    this.restoring = true

    try {
      const payload = await api.get<MePayload>('/auth/me')

      this.user = payload.user
      this.role = payload.role
      this.privileges = payload.privileges
      this.isSuper = payload.is_super
      this.claims = payload.claims
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        this.clear()
      } else {
        this.error = error instanceof Error ? error.message : 'Gagal memuat profil.'
      }
    } finally {
      this.restoring = false
    }
  }

  async restore(): Promise<void> {
    if (this.token !== null) {
      await this.refresh()
    }
  }

  async logout(): Promise<void> {
    try {
      await api.post('/auth/logout')
    } catch {
      // Tokens are stateless; the client clears its copy regardless.
    }

    this.clear()
  }

  clear(): void {
    this.token = null
    this.user = null
    this.role = null
    this.privileges = {}
    this.isSuper = false
    this.claims = {}
    this.error = null
    clearToken()
  }

  can(privilege: string): boolean {
    if (this.isSuper) {
      return true
    }

    const [feature, action] = privilege.split('.')

    if (!feature || !action) {
      return false
    }

    return this.privileges[feature]?.includes(action) ?? false
  }
}

export const auth = new AuthStore()
