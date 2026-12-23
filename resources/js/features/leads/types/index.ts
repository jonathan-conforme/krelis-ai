export interface LeadEstado {
    id: number;
    nombre: string;
    slug: string;
    color?: string;
}

export interface Lead {
    id: number;
    nombre_empresa: string;
    ruc_identificacion?: string;
    contacto_nombre?: string;
    email?: string;
    telefono?: string;
    direccion?: string;
    estado_id: number;
    estado?: LeadEstado;
    created_at: string;
}
