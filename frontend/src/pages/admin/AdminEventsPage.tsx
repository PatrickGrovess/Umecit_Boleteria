import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { adminApi } from '../../api/admin.api'
import { Button } from '../../components/common/Button'
import { Loading, ErrorBox, EmptyState } from '../../components/common/States'
import { errorMessage, eventDate } from '../../utils/format'
import type { Event } from '../../types'
import { CalendarPlus, Edit3, Plus, Trash2, X } from 'lucide-react'

type Category = { name: string; price: string; capacity: string }
type Form = { title: string; category: string; location: string; starts_at: string; ends_at: string; capacity: string }
const initial: Form = { title: '', category: 'sports', location: '', starts_at: '', ends_at: '', capacity: '100' }
const initialCategories: Category[] = [{ name: 'General', price: '0.00', capacity: '100' }]
function toUtc(value: string) { return new Date(value + ':00-05:00').toISOString() }
function toInput(value: string) { const p = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Panama', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date(value)); const get = (type: string) => p.find(x => x.type === type)?.value || ''; return get('year') + '-' + get('month') + '-' + get('day') + 'T' + get('hour') + ':' + get('minute') }

export function AdminEventsPage() {
  const client = useQueryClient()
  const query = useQuery({ queryKey: ['admin-events'], queryFn: adminApi.events })
  const [editing, setEditing] = useState<Event | null>(null)
  const [form, setForm] = useState<Form>(initial)
  const [categories, setCategories] = useState<Category[]>(initialCategories)
  const [error, setError] = useState('')
  const reset = () => { setEditing(null); setForm(initial); setCategories(initialCategories); setError('') }
  const save = useMutation({
    mutationFn: () => {
      const body = { ...form, starts_at: toUtc(form.starts_at), ends_at: toUtc(form.ends_at), capacity: Number(form.capacity), status: editing?.status || 'draft', ticket_types: categories.map(type => ({ name: type.name, price: Number(type.price), capacity: Number(type.capacity), is_active: true })) }
      return editing ? adminApi.updateEvent(editing.id, body) : adminApi.createEvent(body)
    },
    onSuccess: async () => { reset(); await client.invalidateQueries({ queryKey: ['admin-events'] }) },
    onError: e => setError(errorMessage(e)),
  })
  const updateStatus = useMutation({ mutationFn: ({ id, status }: { id: number; status: string }) => adminApi.setEventStatus(id, status), onSuccess: () => client.invalidateQueries({ queryKey: ['admin-events'] }), onError: e => setError(errorMessage(e)) })
  const remove = useMutation({ mutationFn: (id: number) => adminApi.deleteEvent(id), onSuccess: () => client.invalidateQueries({ queryKey: ['admin-events'] }), onError: e => setError(errorMessage(e)) })
  const startEdit = (event: Event) => {
    setEditing(event)
    setForm({ title: event.title, category: event.category, location: event.location, starts_at: toInput(event.starts_at), ends_at: toInput(event.ends_at), capacity: String(event.capacity) })
    setCategories(event.ticket_types.length ? event.ticket_types.map(type => ({ name: type.name, price: String(type.price), capacity: String(type.capacity) })) : initialCategories)
  }
  const field = (label: string, value: string, onChange: (next: string) => void, type = 'text') => <label className="block text-xs font-bold text-navy">{label}<input type={type} value={value} onChange={event => onChange(event.target.value)} className="form-input mt-1" required /></label>
  if (query.isLoading) return <Loading />
  if (query.isError) return <ErrorBox message="No se pudieron cargar los eventos." />
  const events = query.data?.items || []
  return <div>
    <p className="eyebrow">Programación</p><h1 className="section-title">GESTIÓN DE EVENTOS</h1>
    <p className="mt-2 text-sm text-slate-500">Crea, edita, publica o cancela actividades deportivas, académicas y culturales.</p>
    <section className="mt-6 border border-slate-200 bg-white p-5">
      <div className="flex items-center justify-between"><h2 className="font-display text-2xl uppercase text-navy">{editing ? 'Editar evento' : 'Crear evento'}</h2><CalendarPlus className="text-cyan" /></div>
      {error && <div className="mt-4"><ErrorBox message={error} /></div>}
      <form onSubmit={event => { event.preventDefault(); save.mutate() }} className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {field('Nombre del evento', form.title, value => setForm({ ...form, title: value }))}
        <label className="block text-xs font-bold text-navy">Categoría<select value={form.category} onChange={event => setForm({ ...form, category: event.target.value })} className="form-input mt-1"><option value="sports">Deporte</option><option value="academic">Académico</option><option value="cultural">Cultural</option><option value="other">Otro</option></select></label>
        {field('Lugar', form.location, value => setForm({ ...form, location: value }))}
        {field('Inicio', form.starts_at, value => setForm({ ...form, starts_at: value }), 'datetime-local')}
        {field('Fin', form.ends_at, value => setForm({ ...form, ends_at: value }), 'datetime-local')}
        {field('Aforo global', form.capacity, value => setForm({ ...form, capacity: value }), 'number')}
        <div className="sm:col-span-2 xl:col-span-4">
          <div className="flex items-center justify-between"><h3 className="text-xs font-black uppercase tracking-wider text-navy">Categorías de entrada</h3><button type="button" onClick={() => setCategories([...categories, { name: '', price: '0.00', capacity: '1' }])} className="inline-flex items-center gap-1 text-xs font-bold text-cyan"><Plus size={14} /> Agregar categoría</button></div>
          <div className="mt-2 grid gap-2">{categories.map((type, index) => <div key={index} className="grid gap-2 rounded-sm bg-slate-50 p-3 sm:grid-cols-[1fr_140px_140px_auto]">
            <input aria-label="Nombre de categoría" placeholder="Nombre (General, VIP…)" value={type.name} onChange={event => setCategories(categories.map((item, i) => i === index ? { ...item, name: event.target.value } : item))} className="form-input" required />
            <input aria-label="Precio de categoría" type="number" min="0" step="0.01" placeholder="Precio B/." value={type.price} onChange={event => setCategories(categories.map((item, i) => i === index ? { ...item, price: event.target.value } : item))} className="form-input" required />
            <input aria-label="Aforo de categoría" type="number" min="1" placeholder="Cupos" value={type.capacity} onChange={event => setCategories(categories.map((item, i) => i === index ? { ...item, capacity: event.target.value } : item))} className="form-input" required />
            <button type="button" aria-label="Quitar categoría" disabled={categories.length <= 1} onClick={() => setCategories(categories.filter((_, i) => i !== index))} className="flex items-center justify-center p-2 text-rose-600 disabled:opacity-30"><X size={16} /></button>
          </div>)}</div>
        </div>
        <div className="flex items-end gap-2 sm:col-span-2 xl:col-span-4"><Button disabled={save.isPending}>{save.isPending ? 'Guardando…' : editing ? 'Guardar cambios' : 'Crear borrador'}</Button>{editing && <Button type="button" variant="outline" onClick={reset}>Cancelar edición</Button>}<p className="text-xs text-slate-500">No se procesan pagos en línea. Documenta cobros manuales en la descripción del evento.</p></div>
      </form>
    </section>
    <section className="mt-7"><h2 className="font-display text-2xl uppercase text-navy">Eventos registrados</h2>{events.length ? <div className="mt-3 grid gap-3">{events.map(event => <article key={event.id} className="flex flex-wrap items-center justify-between gap-4 border border-slate-200 bg-white p-4"><div className="min-w-56 flex-1"><strong className="font-display text-xl uppercase text-navy">{event.title}</strong><p className="text-xs text-slate-500">{eventDate(event.starts_at)} · {event.location} · {event.available_capacity}/{event.capacity} cupos disponibles</p><p className="mt-1 text-xs text-slate-500">{event.ticket_types.map(type => type.name).join(' · ')}</p></div><span className={'rounded-full px-3 py-1 text-[10px] font-black uppercase ' + (event.status === 'published' ? 'bg-emerald-50 text-emerald-800' : event.status === 'cancelled' ? 'bg-rose-50 text-rose-800' : 'bg-slate-100 text-slate-600')}>{event.status}</span><div className="flex flex-wrap gap-2"><Button size="sm" variant="outline" onClick={() => startEdit(event)}><Edit3 size={13} /> Editar</Button>{event.status !== 'published' && <Button size="sm" onClick={() => updateStatus.mutate({ id: event.id, status: 'published' })}>Publicar</Button>}{event.status === 'published' && <Button size="sm" variant="outline" onClick={() => updateStatus.mutate({ id: event.id, status: 'cancelled' })}>Cancelar</Button>}{event.status === 'draft' && <button aria-label="Eliminar evento" className="p-2 text-rose-600" onClick={() => window.confirm('¿Eliminar este evento sin historial de entradas?') && remove.mutate(event.id)}><Trash2 size={16} /></button>}</div></article>)}</div> : <EmptyState title="Sin eventos" description="Crea el primer evento para publicarlo en el calendario." />}</section>
  </div>
}
