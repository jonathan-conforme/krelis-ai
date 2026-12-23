import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';

interface SearchResult {
    nuevos: number;
    repetidos: number;
    sin_contacto: number;
    llamadas: number;
}

const SUGGESTIONS = [
    'venta de botellones de agua',
    'agua en pacas',
    'purificadora de agua',
    'distribuidora de agua embotellada',
    'embotelladora de agua',
];

export function SearchLeadsDialog() {
    const [open, setOpen] = useState(false);
    const [result, setResult] = useState<SearchResult | null>(null);

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        keyword: SUGGESTIONS[0],
        ciudad: '',
    });

    const searchError = (errors as Record<string, string | undefined>).search;

    function submit(e: FormEvent) {
        e.preventDefault();
        setResult(null);

        post('/leads/buscar', {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = page.props.flash as { search?: SearchResult | null } | undefined;
                setResult(flash?.search ?? null);
            },
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (!value) {
                    clearErrors();
                    setResult(null);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button variant="outline">
                    <Search className="size-4" />
                    Buscar empresas
                </Button>
            </DialogTrigger>

            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Buscar empresas de agua</DialogTitle>
                    <DialogDescription>
                        Cada búsqueda trae hasta 60 empresas y gasta hasta 3 de tus 250 búsquedas gratis del mes.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="keyword">Qué buscar</Label>
                        <Input
                            id="keyword"
                            list="keyword-suggestions"
                            value={data.keyword}
                            onChange={(e) => setData('keyword', e.target.value)}
                        />
                        <datalist id="keyword-suggestions">
                            {SUGGESTIONS.map((s) => (
                                <option key={s} value={s} />
                            ))}
                        </datalist>
                        <InputError message={errors.keyword} />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="ciudad">Ciudad</Label>
                        <Input
                            id="ciudad"
                            value={data.ciudad}
                            onChange={(e) => setData('ciudad', e.target.value)}
                            placeholder="Cuenca"
                        />
                        <InputError message={errors.ciudad} />
                    </div>

                    <InputError message={searchError} />

                    {result && (
                        <div className="rounded-md border bg-muted/50 p-3 text-sm">
                            <p className="font-medium">
                                Búsqueda lista ({result.llamadas} {result.llamadas === 1 ? 'llamada' : 'llamadas'})
                            </p>
                            <p className="text-muted-foreground">
                                {result.nuevos} nuevas · {result.repetidos} repetidas · {result.sin_contacto} sin teléfono ni web (descartadas)
                            </p>
                        </div>
                    )}

                    <Button type="submit" disabled={processing} className="w-full">
                        {processing ? 'Buscando… (puede tardar unos segundos)' : 'Buscar'}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
