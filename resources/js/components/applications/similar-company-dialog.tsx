import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { SimilarCompany } from '@/types/application';

/**
 * BR-54 warning for the application form: the same company may already exist
 * under a slightly different name. The student picks the existing row instead
 * of creating a duplicate.
 */
export function SimilarCompanyDialog({
    open,
    onOpenChange,
    companies,
    onPick,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    companies: SimilarCompany[];
    onPick: (company: SimilarCompany) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Nama perusahaan mirip</DialogTitle>
                    <DialogDescription>
                        Sistem menemukan perusahaan yang sudah terdaftar dengan
                        nama atau alamat mirip. Gunakan data yang ada agar tidak
                        terjadi duplikat.
                    </DialogDescription>
                </DialogHeader>

                <ul className="space-y-2">
                    {companies.map((company) => (
                        <li
                            key={company.id}
                            className="flex items-center justify-between gap-3 rounded-md border p-2"
                        >
                            <div className="min-w-0">
                                <p className="truncate text-body-sm font-medium">
                                    {company.name}
                                </p>
                                <p className="truncate text-body-sm text-muted-foreground">
                                    {company.address ?? 'Alamat belum diisi'}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => onPick(company)}
                            >
                                Gunakan
                            </Button>
                        </li>
                    ))}
                </ul>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                    >
                        Tutup
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
