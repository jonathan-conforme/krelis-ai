import { type ColumnDef } from '@tanstack/react-table';
import { MessageCircle } from 'lucide-react';
import { ESTADO_LABELS, ESTADO_STYLES } from '../constants';
import { leadTableFeatures } from '../table-features';
import { type Lead, type LeadEstado } from '../types';
import { whatsappLink } from '../utils';

interface Options {
    estados: LeadEstado[];
    onEstadoChange: (lead: Lead, estado: LeadEstado) => void;
}

export function getColumns({ estados, onEstadoChange }: Options): ColumnDef<typeof leadTableFeatures, Lead>[] {
    return [
        {
            accessorKey: 'nombre',
            header: 'Empresa',
            sortFn: 'text',
            cell: ({ row }) => <span className="font-medium">{row.original.nombre}</span>,
        },
        {
            id: 'telefono',
            header: 'Teléfono',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span>{row.original.telefono ?? '—'}</span>
                    {row.original.telefono_adicional && (
                        <span className="text-xs text-muted-foreground">{row.original.telefono_adicional}</span>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'direccion',
            header: 'Dirección',
            enableSorting: false,
            cell: ({ row }) => row.original.direccion ?? '—',
        },
        {
            accessorKey: 'ciudad',
            header: 'Ciudad',
            sortFn: 'text',
            cell: ({ row }) => row.original.ciudad ?? '—',
        },
         {
            accessorKey: 'website',
            header: 'Website',
            sortFn: 'text',
            cell: ({ row }) => row.original.website ?? '—',
        },
        {
             accessorKey: 'facebook',
            header: 'Facebook',
            sortFn: 'text',
            cell: ({ row }) => row.original.facebook ?? '—',
        },
        {
            accessorKey: 'estado',
            header: 'Estado',
            sortFn: 'text',
            cell: ({ row }) => (
                <select
                    value={row.original.estado}
                    onChange={(e) => onEstadoChange(row.original, e.target.value as LeadEstado)}
                    className={`h-8 rounded-md border px-2 text-sm outline-none ${ESTADO_STYLES[row.original.estado]}`}
                >
                    {estados.map((estado) => (
                        <option key={estado} value={estado}>
                            {ESTADO_LABELS[estado]}
                        </option>
                    ))}
                </select>
            ),
        },
        {
            id: 'acciones',
            header: 'acciones',
            enableSorting: false,
            cell: ({ row }) => {
                const url = whatsappLink(row.original);

                if (!url) return <span className="text-xs text-muted-foreground">Sin celular</span>;

                return (
                    <a
                        href={url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1.5 rounded-md bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-700"
                    >
                        <MessageCircle className="size-4" />
                        WhatsApp
                    </a>
                );
            },
        },
    ];
}
