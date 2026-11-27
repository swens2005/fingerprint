import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** "From month" and "to month", for reports and budgets. */
export function PeriodFields({ from, to }: { from: string; to: string }) {
    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="from">From month</Label>
                <Input
                    id="from"
                    name="from"
                    type="month"
                    defaultValue={from}
                    key={`from-${from}`}
                    required
                />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="to">To month</Label>
                <Input
                    id="to"
                    name="to"
                    type="month"
                    defaultValue={to}
                    key={`to-${to}`}
                    required
                />
            </div>
        </>
    );
}
