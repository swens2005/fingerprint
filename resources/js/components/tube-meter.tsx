export type Tube = {
    /** Thousandths of the tube's width. */
    fill: number;
    over: boolean;
    marks: { name: string; at: number }[];
    label: string;
    says: string;
};

const percent = (thousandths: number) => `${thousandths / 10}%`;

/** "Conservative" does not fit under a mark; "Cons." does. */
const short = (name: string) =>
    name.length > 6 ? `${name.slice(0, 4)}.` : name;

/**
 * A test tube lying on its side: the liquid is what was spent, the marks
 * are the budgets. The drawing has a text alternative, and the sentence
 * under it says the same in words, so nothing depends on color.
 */
export function TubeMeter({ tube }: { tube: Tube }) {
    return (
        <div className="flex min-w-0 flex-col gap-1">
            <div
                className="tube"
                data-over={tube.over ? '' : undefined}
                role="img"
                aria-label={tube.label}
            >
                <div
                    className="tube-fill"
                    style={{ width: percent(tube.fill) }}
                />
                {tube.marks.map((mark) => (
                    <i key={mark.name} style={{ left: percent(mark.at) }} />
                ))}
            </div>
            <div className="tube-marks" aria-hidden="true">
                {tube.marks.map((mark) => (
                    <span key={mark.name} style={{ left: percent(mark.at) }}>
                        {short(mark.name)}
                    </span>
                ))}
            </div>
            <p
                className={
                    tube.over
                        ? 'text-sm font-semibold text-alarm'
                        : 'text-sm text-lamp'
                }
            >
                {tube.says}
            </p>
        </div>
    );
}
