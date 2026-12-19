import { useAuthStore } from '@/stores/auth'
import { ApiError } from './errors'

const BASE_URL = '/api'

export interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  /** Ne pas tenter de renouveler le jeton sur une réponse 401 */
  skipRefresh?: boolean
}

/**
 * Appelle l'API et renvoie le corps JSON de la réponse.
 *
 * - Ajoute le jeton d'accès s'il existe.
 * - Sur une réponse 401, renouvelle le jeton une fois, puis rejoue la requête.
 * - Toute réponse en erreur est levée sous forme d'ApiError.
 */
export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const auth = useAuthStore()

  let response = await send(path, options, auth.accessToken)

  if (response.status === 401 && !options.skipRefresh && (await auth.refresh())) {
    response = await send(path, options, auth.accessToken)
  }

  if (!response.ok) {
    throw await ApiError.fromResponse(response)
  }

  if (response.status === 204) {
    return undefined as T
  }

  return (await response.json()) as T
}

function send(path: string, options: RequestOptions, token: string | null): Promise<Response> {
  const headers: Record<string, string> = { Accept: 'application/json' }

  if (token !== null) {
    headers.Authorization = `Bearer ${token}`
  }

  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }

  return fetch(`${BASE_URL}${path}`, {
    method: options.method ?? 'GET',
    headers,
    credentials: 'same-origin',
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
  })
}
