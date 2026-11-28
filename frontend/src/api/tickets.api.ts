import { api } from './client'
import type { ApiEnvelope, Paginated, Ticket } from '../types'

export const ticketsApi = {
  async list() { return (await api.get<ApiEnvelope<Paginated<Ticket>>>('/tickets')).data.data },
  async reserve(eventId: number, items: {ticket_type_id:number;quantity:number}[]) {
    return (await api.post<ApiEnvelope<{order_number:string; tickets:Ticket[]; replayed:boolean}>>(`/events/${eventId}/reservations`, { items, idempotency_key: crypto.randomUUID() })).data.data
  },
  async checkout(tickets: {ticket_type_id:number;quantity:number}[], products: {variant_id:number;quantity:number}[]) {
    return (await api.post<ApiEnvelope<{order: import('../types').Order; replayed:boolean}>>('/checkout/reservations', { tickets, products, idempotency_key: crypto.randomUUID() })).data.data
  },
  async get(uuid:string) { return (await api.get<ApiEnvelope<Ticket>>(`/tickets/${uuid}`)).data.data },
  async cancel(uuid:string) { return (await api.patch<ApiEnvelope<Ticket>>(`/tickets/${uuid}/cancel`)).data.data },
  async download(uuid:string) {
    const response = await api.get(`/tickets/${uuid}/download`, { responseType: 'blob' })
    const url = URL.createObjectURL(response.data); const anchor = document.createElement('a'); anchor.href = url; anchor.download = `umecit-experience-${uuid}.pdf`; anchor.click(); URL.revokeObjectURL(url)
  },
  async checkIn(qr_payload:string) { return (await api.post<ApiEnvelope<Ticket>>('/admin/tickets/check-in', { qr_payload })).data.data },
}
