export type LeadEstado = 'nuevo' | 'contactado' | 'interesado' | 'descartado';

export interface Lead {
    id: number;
    nombre: string;
    telefono: string | null;
    telefono_adicional: string | null;
    correo: string | null;
    ciudad: string | null;
    direccion: string | null;
    website: string | null;
    facebook: string | null;
    estado: LeadEstado;
    notas: string | null;
}
