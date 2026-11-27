import { FormField, selectClassName } from '@/components/form-field';
import { Input } from '@/components/ui/input';

type Props = {
    groups: { value: string; label: string }[];
    errors: Partial<Record<string, string>>;
    values?: { name: string; group: string; isOneOff: boolean };
};

/** The fields of a category, for the add and the edit form. */
export function CategoryFields({ groups, errors, values }: Props) {
    return (
        <>
            <FormField name="name" label="Name" error={errors.name}>
                {(field) => (
                    <Input
                        {...field}
                        defaultValue={values?.name}
                        maxLength={80}
                        autoComplete="off"
                    />
                )}
            </FormField>

            <FormField
                name="group"
                label="Group"
                hint="Income and transfers between your own accounts are kept out of spending."
                error={errors.group}
            >
                {(field) => (
                    <select
                        {...field}
                        defaultValue={values?.group ?? 'extras'}
                        className={selectClassName}
                    >
                        {groups.map((group) => (
                            <option key={group.value} value={group.value}>
                                {group.label}
                            </option>
                        ))}
                    </select>
                )}
            </FormField>

            <div className="flex items-start gap-3">
                <input type="hidden" name="is_one_off" value="0" />
                <input
                    id="field-is_one_off"
                    type="checkbox"
                    name="is_one_off"
                    value="1"
                    defaultChecked={values?.isOneOff ?? false}
                    className="mt-1 size-4 rounded border-input accent-primary"
                />
                <label htmlFor="field-is_one_off" className="text-sm">
                    <span className="font-medium">One-off</span>
                    <span className="block text-muted-foreground">
                        Spending that does not come back every month.
                    </span>
                </label>
            </div>
        </>
    );
}
