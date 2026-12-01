export interface User {
  id: number
  name: string
  username: string | null
  email: string | null
  phone: string | null
  avatar_url: string | null
  role_id: number | null
  status: string
  last_login: string | null
  created_at: string | null
}

export interface Role {
  id: number
  name: string
  slug: string
}

export interface AuthPayload {
  token: string
  token_type: string
  expires_in: number
  expires_at: number
  user: User
}

export interface MePayload {
  user: User
  role: Role | null
  is_super: boolean
  privileges: Record<string, string[]>
  claims: Record<string, unknown>
}

export interface HealthPayload {
  status: 'ok' | 'degraded'
  app: string
  env: string
  version: string
  time: string
  php: string
  checks: Record<string, string>
}
