import { type Lead } from './types';

// Edita este mensaje a tu gusto
function buildMessage(nombre: string): string {
    return `Hola, buen día. ¿Hablo con ${nombre}? Les escribo de AquaRutaTech (aquarutatech.com): tenemos un sistema para organizar rutas y reparto de agua en botellones y pacas. ¿Les puedo contar cómo funciona?`;
}

// 0991480433 -> 593991480433 | 99 428 7288 -> 593994287288
function toInternational(phone: string | null): string | null {
    if (!phone) return null;
    const digits = phone.replace(/\D/g, '');

    if (digits.startsWith('593')) return digits;
    if (digits.startsWith('09') && digits.length === 10) return `593${digits.slice(1)}`;
    if (digits.startsWith('9') && digits.length === 9) return `593${digits}`;

    return null; // fijos u otros formatos: WhatsApp normalmente no aplica
}

export function whatsappLink(lead: Pick<Lead, 'nombre' | 'telefono' | 'telefono_adicional'>): string | null {
    for (const phone of [lead.telefono, lead.telefono_adicional]) {
        const number = toInternational(phone);
        if (number) {
            return `https://wa.me/${number}?text=${encodeURIComponent(buildMessage(lead.nombre))}`;
        }
    }

    return null;
}
