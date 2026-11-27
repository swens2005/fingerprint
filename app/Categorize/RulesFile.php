<?php

namespace App\Categorize;

use App\Models\Category;
use App\Models\Rule;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

/**
 * A person's own categories and rules as a JSON file, so they can be kept
 * outside the app and loaded again, without ever being in the repo
 * (docs/decisions/0003-personal-settings-are-data.md).
 *
 *     {
 *       "categories": [{"name": "Rent", "group": "bills", "one_off": false}],
 *       "rules": [{"category": "Rent", "match": "LANDLORD LTD"}]
 *     }
 *
 * Rules are listed in the order they are tried.
 */
class RulesFile
{
    /**
     * @return array{categories: list<array{name: string, group: string, one_off: bool}>, rules: list<array{category: string, match: string}>}
     */
    public function export(): array
    {
        $categories = [];
        $rules = [];

        foreach (Category::query()->ordered()->get() as $category) {
            $categories[] = [
                'name' => $category->name,
                'group' => $category->group->value,
                'one_off' => $category->is_one_off,
            ];
        }

        foreach (Rule::query()->with('category')->orderBy('position')->orderBy('id')->get() as $rule) {
            $rules[] = ['category' => $rule->category->name, 'match' => $rule->match_text];
        }

        return ['categories' => $categories, 'rules' => $rules];
    }

    /**
     * Loads a file's categories and rules. Categories that exist (by name)
     * are updated; rules are added after the ones already here, or instead
     * of them with $replace. All or nothing.
     *
     * @return array{categories: int, rules: int}
     *
     * @throws InvalidArgumentException when the file is not in the format
     */
    public function import(string $json, bool $replace = false): array
    {
        $data = $this->validated($json);

        return DB::transaction(function () use ($data, $replace): array {
            if ($replace) {
                Rule::query()->delete();
            }

            $ids = [];

            foreach ($data['categories'] as $entry) {
                $category = Category::query()->where('name', $entry['name'])->first();

                if ($category === null) {
                    $category = Category::query()->create([
                        'name' => $entry['name'],
                        'group' => $entry['group'],
                        'is_one_off' => $entry['one_off'],
                        'position' => Category::nextPosition(),
                    ]);
                } else {
                    $category->update(['group' => $entry['group'], 'is_one_off' => $entry['one_off']]);
                }

                $ids[$entry['name']] = $category->id;
            }

            $position = (int) Rule::query()->max('position');

            foreach ($data['rules'] as $entry) {
                Rule::query()->create([
                    'category_id' => $ids[$entry['category']] ?? Category::query()->where('name', $entry['category'])->valueOrFail('id'),
                    'match_text' => $entry['match'],
                    'position' => ++$position,
                ]);
            }

            return ['categories' => count($data['categories']), 'rules' => count($data['rules'])];
        });
    }

    /**
     * @return array{categories: list<array{name: string, group: Group, one_off: bool}>, rules: list<array{category: string, match: string}>}
     */
    private function validated(string $json): array
    {
        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('The file is not valid JSON.');
        }

        if (! is_array($data) || ! is_array($data['categories'] ?? null) || ! is_array($data['rules'] ?? null)) {
            throw new InvalidArgumentException('The file needs a "categories" list and a "rules" list.');
        }

        $categories = [];
        $names = Category::query()->pluck('name')->flip()->all();

        foreach (array_values($data['categories']) as $index => $entry) {
            $number = $index + 1;
            $name = is_array($entry) && is_string($entry['name'] ?? null) ? trim($entry['name']) : '';
            $group = is_array($entry) && is_string($entry['group'] ?? null) ? Group::tryFrom($entry['group']) : null;

            if ($name === '' || mb_strlen($name) > 80) {
                throw new InvalidArgumentException("Category {$number} needs a name of at most 80 characters.");
            }

            if ($group === null) {
                throw new InvalidArgumentException("Category {$number} needs a group: ".implode(', ', array_column(Group::cases(), 'value')).'.');
            }

            $categories[] = ['name' => $name, 'group' => $group, 'one_off' => ($entry['one_off'] ?? false) === true];
            $names[$name] = true;
        }

        $rules = [];

        foreach (array_values($data['rules']) as $index => $entry) {
            $number = $index + 1;
            $category = is_array($entry) && is_string($entry['category'] ?? null) ? trim($entry['category']) : '';
            $match = is_array($entry) && is_string($entry['match'] ?? null) ? trim($entry['match']) : '';

            if ($match === '' || mb_strlen($match) > 120) {
                throw new InvalidArgumentException("Rule {$number} needs a text of at most 120 characters.");
            }

            if (! isset($names[$category])) {
                throw new InvalidArgumentException("Rule {$number} names a category that does not exist.");
            }

            $rules[] = ['category' => $category, 'match' => $match];
        }

        return ['categories' => $categories, 'rules' => $rules];
    }
}
