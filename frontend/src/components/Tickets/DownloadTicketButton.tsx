import {Download} from 'lucide-react'
import {useState} from 'react'
import {Button} from '../common/Button'
import {ticketsApi} from '../../api/tickets.api'
export function DownloadTicketButton({uuid,enabled}:{uuid:string;enabled:boolean}){const [busy,setBusy]=useState(false);return <Button variant="outline" disabled={!enabled||busy} onClick={async()=>{setBusy(true);try{await ticketsApi.download(uuid)}finally{setBusy(false)}}}><Download size={16}/>{busy?'Preparando…':'Descargar boleto PDF'}</Button>}
