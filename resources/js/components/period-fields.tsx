import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/**
 * "From month" and "to month", for reports and budgets. A page with two
 * periods gives the second pair a suffix ("from2", "to2").
 */
export function PeriodFields({
    from,
    to,
    suffix = '',
}: {
    from: string;
    to: string;
    suffix?: string;
}) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor={`from${suffix}`}>From month</Label>
                <Input
                    id={`from${suffix}`}
                    name={`from${suffix}`}
                    type="month"
                    defaultValue={from}
                    key={`from${suffix}-${from}`}
                    required
                />
            </div>
            <div className="grid gap-2">
                <Label htmlFor={`to${suffix}`}>To month</Label>
                <Input
                    id={`to${suffix}`}
                    name={`to${suffix}`}
                    type="month"
                    defaultValue={to}
                    key={`to${suffix}-${to}`}
                    required
                />
            </div>
        </>
    );
}
