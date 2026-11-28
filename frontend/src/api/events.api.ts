import { api } from './client'
import type { ApiEnvelope, Event, Paginated, TicketType } from '../types'

export const eventsApi = {
  async list(params?: Record<string, string>) { return (await api.get<ApiEnvelope<Paginated<Event>>>('/events', { params })).data.data },
  async get(slug: string) { return (await api.get<ApiEnvelope<Event>>(`/events/${slug}`)).data.data },
  async ticketTypes(id: number) { return (await api.get<ApiEnvelope<Event>>(`/events/${id}/ticket-types`)).data.data.ticket_types as TicketType[] },
}
