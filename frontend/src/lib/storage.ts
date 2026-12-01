const TOKEN_KEY = 'sayagi.token'

function storage(): Storage | null {
  try {
    return typeof localStorage === 'undefined' ? null : localStorage
  } catch {
    return null
  }
}

export function getToken(): string | null {
  return storage()?.getItem(TOKEN_KEY) ?? null
}

export function setToken(token: string | null): void {
  const store = storage()

  if (!store) {
    return
  }

  if (token === null || token === '') {
    store.removeItem(TOKEN_KEY)
    return
  }

  store.setItem(TOKEN_KEY, token)
}

export function clearToken(): void {
  storage()?.removeItem(TOKEN_KEY)
}
