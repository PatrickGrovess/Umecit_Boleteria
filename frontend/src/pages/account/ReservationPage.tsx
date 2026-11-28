import {useQuery} from '@tanstack/react-query'
import {useParams,Link} from 'react-router-dom'
import {ticketsApi} from '../../api/tickets.api'
import {Loading,ErrorBox,EmptyState} from '../../components/common/States'
import {TicketConfirmation} from '../../components/Tickets/TicketConfirmation'
export function ReservationPage(){const {group=''}=useParams();const query=useQuery({queryKey:['tickets'],queryFn:()=>ticketsApi.list()});if(query.isLoading)return <Loading/>;if(query.isError)return <ErrorBox message="No se pudo consultar la reserva."/>;const tickets=(query.data?.items||[]).filter(ticket=>ticket.booking_group===group);return <div className="mx-auto max-w-6xl px-4 py-10 sm:px-8">{tickets.length?<TicketConfirmation tickets={tickets}/>:<EmptyState title="No encontramos esta reserva" description="Revisa tus entradas desde tu cuenta."><Link to="/account/tickets">Ir a mis entradas</Link></EmptyState>}</div>}
