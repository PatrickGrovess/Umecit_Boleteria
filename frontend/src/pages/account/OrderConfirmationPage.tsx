import {useQuery} from '@tanstack/react-query'
import {useParams,Link} from 'react-router-dom'
import {ordersApi} from '../../api/orders.api'
import {Loading,ErrorBox} from '../../components/common/States'
import {TicketConfirmation} from '../../components/Tickets/TicketConfirmation'
import {Button} from '../../components/common/Button'
import {PackageCheck} from 'lucide-react'
export function OrderConfirmationPage(){const {orderId='0'}=useParams();const query=useQuery({queryKey:['order',orderId],queryFn:()=>ordersApi.get(Number(orderId))});if(query.isLoading)return <Loading/>;if(query.isError||!query.data)return <ErrorBox message="No se pudo consultar la solicitud."/>;const order=query.data;return <div className="mx-auto max-w-6xl px-4 py-10 sm:px-8">{order.tickets?.length?<TicketConfirmation tickets={order.tickets}/>:<div className="border border-slate-200 bg-white p-8"><div className="grid h-12 w-12 place-items-center rounded-full bg-cyan/20 text-navy"><PackageCheck/></div><p className="eyebrow mt-5">Solicitud {order.order_number}</p><h1 className="font-display text-4xl uppercase text-navy">Solicitud registrada</h1><p className="mt-2 text-sm text-slate-600">Pendiente de revisión de inventario. No se ha procesado ningún pago.</p></div>}<div className="mt-6 flex gap-3"><Link to="/account/orders"><Button variant="outline">Ver solicitudes</Button></Link><Link to="/account/tickets"><Button>Mis entradas</Button></Link></div></div>}
