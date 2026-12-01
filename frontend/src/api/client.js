const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '')
const REQUEST_TIMEOUT_MS = 8000

export class ApiError extends Error {
  constructor(message, status = 0, details = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.details = details
  }
}

export function getApiBaseUrl() {
  return API_BASE_URL
}

function createCombinedSignal(externalSignal) {
  const controller = new AbortController()
  const timeoutId = setTimeout(() => {
    controller.abort(new DOMException('Request timeout', 'TimeoutError'))
  }, REQUEST_TIMEOUT_MS)

  const onExternalAbort = () => {
    controller.abort(externalSignal.reason)
  }

  if (externalSignal) {
    if (externalSignal.aborted) {
      clearTimeout(timeoutId)
      controller.abort(externalSignal.reason)
    } else {
      externalSignal.addEventListener('abort', onExternalAbort, { once: true })
    }
  }

  return {
    signal: controller.signal,
    cleanup() {
      clearTimeout(timeoutId)
      if (externalSignal) {
        externalSignal.removeEventListener('abort', onExternalAbort)
      }
    },
  }
}

async function requestJson(path, { method = 'GET', body, signal } = {}) {
  const { signal: combinedSignal, cleanup } = createCombinedSignal(signal)

  try {
    const headers = {
      Accept: 'application/json',
    }
    if (body !== undefined) {
      headers['Content-Type'] = 'application/json'
    }

    const response = await fetch(`${API_BASE_URL}${path}`, {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
      signal: combinedSignal,
    })

    let payload = null
    const contentType = response.headers.get('content-type') || ''
    if (contentType.includes('application/json')) {
      payload = await response.json()
    }

    if (!response.ok) {
      const errorMessage =
        payload?.error?.message || `Помилка API (HTTP ${response.status})`
      throw new ApiError(
        errorMessage,
        response.status,
        payload?.error?.details || null,
      )
    }

    return payload
  } catch (error) {
    if (error instanceof ApiError) {
      throw error
    }
    if (error?.name === 'AbortError' && signal?.aborted) {
      throw error
    }
    if (error?.name === 'TimeoutError' || error?.name === 'AbortError') {
      throw new ApiError(
        'Перевищено час очікування відповіді від PHP-бекенду.',
        408,
      )
    }
    throw new ApiError(
      'Не вдалося підключитися до PHP-бекенду. Переконайтеся, що сервер запущено на http://127.0.0.1:8000.',
      0,
    )
  } finally {
    cleanup()
  }
}

export async function fetchProducts(
  { category = 'Усі', search = '', sort = 'default' } = {},
  { signal } = {},
) {
  const params = new URLSearchParams()
  if (category && category !== 'Усі') {
    params.set('category', category)
  }
  if (search && search.trim() !== '') {
    params.set('search', search.trim())
  }
  if (sort && sort !== 'default') {
    params.set('sort', sort)
  }

  const query = params.toString()
  return requestJson(`/products${query ? `?${query}` : ''}`, { signal })
}

export async function fetchHealth() {
  return requestJson('/health')
}

export async function validatePromoCode(code) {
  return requestJson('/promo/validate', {
    method: 'POST',
    body: { code },
  })
}

export async function createOrder(orderPayload) {
  return requestJson('/orders', {
    method: 'POST',
    body: orderPayload,
  })
}

export async function fetchOrders(limit = 10) {
  return requestJson(`/orders?limit=${encodeURIComponent(limit)}`)
}
