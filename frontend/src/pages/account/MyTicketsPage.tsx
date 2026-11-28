import {useQuery,useQueryClient} from '@tanstack/react-query'
import {ticketsApi} from '../../api/tickets.api'
import {Loading,ErrorBox,EmptyState} from '../../components/common/States'
import {DigitalTicket} from '../../components/Tickets/DigitalTicket'
import {Button} from '../../components/common/Button'
import {useState} from 'react'
import {errorMessage} from '../../utils/format'
export function MyTicketsPage(){const q=useQuery({queryKey:['tickets'],queryFn:()=>ticketsApi.list()});const client=useQueryClient();const [error,setError]=useState('');if(q.isLoading)return <Loading/>;if(q.isError)return <ErrorBox message="No se pudieron cargar tus entradas."/>;const tickets=q.data?.items||[];return <div className="mx-auto max-w-6xl px-4 py-10 sm:px-8"><p className="eyebrow">Mi cuenta</p><h1 className="section-title">MIS ENTRADAS</h1>{error&&<div className="my-4"><ErrorBox message={error}/></div>}{tickets.length?<div className="mt-6 grid gap-5">{tickets.map(t=><div key={t.uuid}><DigitalTicket ticket={t}/>{t.status==='reserved'&&<Button variant="ghost" size="sm" className="mt-2 text-rose-700" onClick={async()=>{try{await ticketsApi.cancel(t.uuid);await client.invalidateQueries({queryKey:['tickets']})}catch(e){setError(errorMessage(e))}}}>Cancelar esta entrada</Button>}</div>)}</div>:<EmptyState title="Todavía no tienes entradas" description="Explora el calendario y registra una reserva para un evento."/>}</div>}
