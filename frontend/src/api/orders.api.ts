import { api } from './client'
import type { ApiEnvelope, Order, Paginated } from '../types'

export const ordersApi = {
  async list() { return (await api.get<ApiEnvelope<Paginated<Order>>>('/orders')).data.data },
  async get(id:number) { return (await api.get<ApiEnvelope<Order>>(`/orders/${id}`)).data.data },
  async cancel(id:number) { return (await api.patch<ApiEnvelope<Order>>(`/orders/${id}/cancel`)).data.data },
}
