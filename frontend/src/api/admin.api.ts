import { api } from './client'
import type { ApiEnvelope, Event, Order, Paginated, Product } from '../types'

export const adminApi = {
  async dashboard() { return (await api.get<ApiEnvelope<Record<string, any>>>('/admin/dashboard')).data.data },
  async events() { return (await api.get<ApiEnvelope<Paginated<Event>>>('/admin/events')).data.data },
  async products() { return (await api.get<ApiEnvelope<Paginated<Product>>>('/admin/products')).data.data },
  async updateProduct(id:number,data:FormData) { data.append('_method','PUT'); return (await api.post<ApiEnvelope<Product>>(`/admin/products/${id}`,data)).data.data },
  async deleteProduct(id:number) { return api.delete(`/admin/products/${id}`) },
  async orders() { return (await api.get<ApiEnvelope<Paginated<Order>>>('/admin/orders')).data.data },
  async createEvent(data:Record<string,unknown>) { return (await api.post<ApiEnvelope<Event>>('/admin/events', data)).data.data },
  async updateEvent(id:number,data:Record<string,unknown>) { return (await api.put<ApiEnvelope<Event>>(`/admin/events/${id}`, data)).data.data },
  async deleteEvent(id:number) { return api.delete(`/admin/events/${id}`) },
  async setEventStatus(id:number,status:string) { return (await api.patch<ApiEnvelope<Event>>(`/admin/events/${id}/status`,{status})).data.data },
  async createProduct(data:FormData) { return (await api.post<ApiEnvelope<Product>>('/admin/products',data)).data.data },
  async orderAction(id:number, action:'confirm'|'mark-paid'|'deliver'|'cancel') { return (await api.patch<ApiEnvelope<Order>>(`/admin/orders/${id}/${action}`)).data.data },
  async users() { return (await api.get<ApiEnvelope<Paginated<import('../types').User>>>('/admin/users')).data.data },
  async updateUser(id:number,data:{role?:string;is_active?:boolean}) { return (await api.patch<ApiEnvelope<import('../types').User>>(`/admin/users/${id}`,data)).data.data },
}
