import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState, type FormEvent } from 'react';

const FIELDS = [
    { name: 'nombre', label: 'Empresa *', placeholder: 'Agua Fuente Virgen', required: true },
    { name: 'telefono', label: 'Celular', placeholder: '0991234567' },
    { name: 'telefono_adicional', label: 'Número adicional', placeholder: '0979871276' },
    { name: 'correo', label: 'Correo', placeholder: 'ventas@empresa.com', type: 'email' },
    { name: 'ciudad', label: 'Ciudad', placeholder: 'Cuenca' },
    { name: 'direccion', label: 'Dirección', placeholder: 'Av. 24 de Mayo y Piedrahita' },
    { name: 'facebook', label: 'Facebook (enlace)', placeholder: 'https://facebook.com/...' },
    { name: 'website', label: 'Sitio web', placeholder: 'https://...' },
] as const;

export function CreateLeadDialog() {
    const [open, setOpen] = useState(false);

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        nombre: '',
        telefono: '',
        telefono_adicional: '',
        correo: '',
        ciudad: '',
        direccion: '',
        facebook: '',
        website: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();

        post('/leads', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (!value) clearErrors();
            }}
        >
            <DialogTrigger asChild>
                <Button>
                    <Plus className="size-4" />
                    Agregar empresa
                </Button>
            </DialogTrigger>

            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Agregar empresa</DialogTitle>
                    <DialogDescription>Solo el nombre es obligatorio. El resto lo puedes completar después.</DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        {FIELDS.map((field) => (
                            <div key={field.name} className="grid gap-1.5">
                                <Label htmlFor={field.name}>{field.label}</Label>
                                <Input
                                    id={field.name}
                                    type={'type' in field ? field.type : 'text'}
                                    value={data[field.name]}
                                    onChange={(e) => setData(field.name, e.target.value)}
                                    placeholder={field.placeholder}
                                    required={'required' in field}
                                />
                                <InputError message={errors[field.name]} />
                            </div>
                        ))}
                    </div>

                    <DialogFooter>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Guardando…' : 'Guardar'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
