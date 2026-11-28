import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { adminApi } from '../../api/admin.api'
import { Loading, ErrorBox, EmptyState } from '../../components/common/States'
import { Button } from '../../components/common/Button'
import { errorMessage, money } from '../../utils/format'
import type { Order } from '../../types'

export function AdminOrdersPage() {
  const query = useQuery({ queryKey: ['admin-orders'], queryFn: adminApi.orders })
  const client = useQueryClient()
  const action = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'confirm' | 'mark-paid' | 'deliver' | 'cancel' }) => adminApi.orderAction(id, action),
    onSuccess: async () => { await client.invalidateQueries({ queryKey: ['admin-orders'] }); await client.invalidateQueries({ queryKey: ['admin-dashboard'] }) },
  })
  if (query.isLoading) return <Loading />
  if (query.isError) return <ErrorBox message="No se pudieron cargar las solicitudes." />
  const orders = query.data?.items || []
  const act = (order: Order, next: 'confirm' | 'mark-paid' | 'deliver' | 'cancel') => action.mutate({ id: order.id, action: next })
  return <div>
    <p className="eyebrow">Atención de solicitudes</p><h1 className="section-title">SOLICITUDES Y ENTREGAS</h1>
    <p className="mt-2 text-sm text-slate-500">Confirma inventario de merchandising, registra pagos manuales y cierra retiros. Las entradas se habilitan al confirmar el pago manual.</p>
    {action.isError && <div className="mt-5"><ErrorBox message={errorMessage(action.error)} /></div>}
    {orders.length ? <div className="mt-6 grid gap-4">{orders.map(order => {
      const hasMerchandise = order.items.some(item => item.type === 'product')
      const ticketCount = order.tickets?.length || 0
      return <article key={order.id} className="border border-slate-200 bg-white p-5">
        <div className="flex flex-wrap items-start justify-between gap-4"><div>
          <p className="text-[10px] font-black uppercase tracking-widest text-slate-400">{order.order_number}</p>
          <h2 className="mt-1 font-display text-2xl uppercase text-navy">{order.status} · {order.payment_status === 'paid_manual' ? 'Pago manual registrado' : order.payment_status === 'not_required' ? 'Sin pago requerido' : 'Pendiente de pago'}</h2>
        </div><div className="flex flex-wrap gap-2">
          {order.status === 'requested' && hasMerchandise && <Button size="sm" onClick={() => act(order, 'confirm')}>Confirmar inventario</Button>}
          {order.status === 'requested' && ticketCount > 0 && order.payment_status !== 'paid_manual' && order.payment_status !== 'not_required' && <Button size="sm" onClick={() => act(order, 'mark-paid')}>Registrar pago de entradas</Button>}
          {order.status === 'confirmed' && order.payment_status === 'unpaid' && <Button size="sm" onClick={() => act(order, 'mark-paid')}>Registrar pago manual</Button>}
          {order.status === 'confirmed' && order.payment_status === 'paid_manual' && hasMerchandise && <Button size="sm" onClick={() => act(order, 'deliver')}>Registrar retiro</Button>}
          {order.status !== 'delivered' && order.status !== 'cancelled' && order.payment_status !== 'paid_manual' && <Button size="sm" variant="outline" onClick={() => act(order, 'cancel')}>Cancelar</Button>}
        </div></div>
        <div className="mt-4 divide-y divide-slate-100">{order.items.map((item, index) => <div key={index} className="flex justify-between py-2 text-sm"><span>{item.quantity} × {item.name}{item.variant ? ' · ' + item.variant : ''}</span><strong>{money(Number(item.total))}</strong></div>)}</div>
        {ticketCount > 0 && <p className="mt-3 text-xs text-slate-500">Incluye {ticketCount} entrada(s). Los QR con pago pendiente no admiten acceso.</p>}
        {!hasMerchandise && ticketCount > 0 && order.payment_status === 'paid_manual' && <p className="mt-3 text-xs font-semibold text-emerald-700">Pago confirmado: los QR de este grupo están habilitados para el ingreso.</p>}
      </article>
    })}</div> : <EmptyState title="No hay solicitudes" description="Las reservas y pedidos aparecerán aquí cuando la comunidad los registre." />}
  </div>
}
