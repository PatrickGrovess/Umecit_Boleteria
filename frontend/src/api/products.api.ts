import { api } from './client'
import type { ApiEnvelope, Paginated, Product } from '../types'

export const productsApi = {
  async list(params?: Record<string, string>) { return (await api.get<ApiEnvelope<Paginated<Product>>>('/products', { params })).data.data },
  async get(slug:string) { return (await api.get<ApiEnvelope<Product>>(`/products/${slug}`)).data.data },
}
