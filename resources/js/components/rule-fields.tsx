import { FormField, selectClassName } from '@/components/form-field';
import { Input } from '@/components/ui/input';

type Props = {
    categories: { id: number; name: string }[];
    errors: Partial<Record<string, string>>;
    values?: { matchText: string; categoryId: number | null };
};

/** The fields of a rule, for the add and the edit form. */
export function RuleFields({ categories, errors, values }: Props) {
    return (
        <>
            <FormField
                name="match_text"
                label="Text to look for"
                hint='Found in the name or the note, in capitals or not. End with " |" to match the end of a name: "SMITH |" finds Smith, not Smithson.'
                error={errors.match_text}
            >
                {(field) => (
                    <Input
                        {...field}
                        defaultValue={values?.matchText}
                        maxLength={120}
                        autoComplete="off"
                    />
                )}
            </FormField>

            <FormField
                name="category_id"
                label="Category"
                error={errors.category_id}
            >
                {(field) => (
                    <select
                        {...field}
                        defaultValue={values?.categoryId ?? ''}
                        className={selectClassName}
                    >
                        <option value="">Choose a category</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </select>
                )}
            </FormField>
        </>
    );
}
