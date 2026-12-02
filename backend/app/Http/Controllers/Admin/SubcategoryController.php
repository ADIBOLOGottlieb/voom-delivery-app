<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Sous-catégories de la marketplace (onglets verticaux dans l'app). */
class SubcategoryController extends Controller
{
    public function index(): View
    {
        $groups = [];
        foreach (Product::CATEGORIES as $key => $label) {
            $groups[$key] = [
                'label' => $label,
                'items' => Subcategory::where('category', $key)->withCount('products')->orderBy('position')->orderBy('id')->get(),
            ];
        }

        return view('admin.subcategories.index', compact('groups'));
    }

    /** Renomme et réordonne les sous-catégories envoyées. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.name' => ['required', 'string', 'max:60'],
            'items.*.position' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $updates = [];
        foreach ($data['items'] as $id => $values) {
            // Clé non numérique (formulaire trafiqué) : ignorée plutôt qu'une erreur SQL.
            if (! ctype_digit((string) $id)) {
                continue;
            }

            $subcategory = Subcategory::find((int) $id);
            if ($subcategory) {
                $name = trim($values['name']);
                if ($name === '') {
                    throw ValidationException::withMessages(["items.{$id}.name" => 'Le nom ne peut pas être vide.']);
                }
                $updates[$subcategory->id] = [
                    'category' => $subcategory->category,
                    'name' => $name,
                    'position' => $values['position'],
                ];
            }
        }

        $this->ensureUniqueNames($updates);
        DB::transaction(function () use ($updates) {
            foreach ($updates as $id => $values) {
                Subcategory::whereKey($id)->update(['name' => $values['name'], 'position' => $values['position']]);
            }
        });

        return back()->with('success', 'Sous-catégories enregistrées.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Product::CATEGORIES))],
            'name' => ['required', 'string', 'max:60'],
        ]);
        $data['name'] = trim($data['name']);
        if ($data['name'] === '') {
            throw ValidationException::withMessages(['name' => 'Le nom ne peut pas être vide.']);
        }
        $this->ensureUniqueNames([0 => ['category' => $data['category'], 'name' => $data['name']]]);

        Subcategory::create([...$data, 'position' => Subcategory::where('category', $data['category'])->max('position') + 1]);

        return back()->with('success', 'Sous-catégorie ajoutée.');
    }

    public function destroy(Subcategory $subcategory): RedirectResponse
    {
        // Les produits restent en vente, simplement sans sous-catégorie.
        $subcategory->delete();

        return back()->with('success', 'Sous-catégorie supprimée.');
    }

    /**
     * Vérifie les noms finaux afin que plusieurs onglets ne puissent pas partager le même nom
     * (sans tenir compte des espaces de début/fin ni de la casse, y compris les accents).
     *
     * @param  array<int, array{category: string, name: string, position?: int}>  $updates
     */
    private function ensureUniqueNames(array $updates): void
    {
        $updatedIds = array_keys(array_filter($updates, fn ($id) => $id !== 0, ARRAY_FILTER_USE_KEY));
        $existing = Subcategory::query()
            ->when($updatedIds !== [], fn ($query) => $query->whereNotIn('id', $updatedIds))
            ->get(['id', 'category', 'name'])
            ->map(fn (Subcategory $subcategory) => [
                'id' => $subcategory->id,
                'category' => $subcategory->category,
                'name' => $subcategory->name,
                'updated' => false,
            ]);

        $rows = $existing->concat(collect($updates)->map(fn ($values, $id) => [
            'id' => $id,
            'category' => $values['category'],
            'name' => $values['name'],
            'updated' => true,
        ]));

        foreach ($rows->groupBy(fn ($row) => $row['category'].'|'.mb_strtolower(trim($row['name'])))->filter(fn ($group) => $group->count() > 1) as $duplicates) {
            $changed = $duplicates->firstWhere('updated', true);
            if ($changed) {
                $field = $changed['id'] === 0 ? 'name' : "items.{$changed['id']}.name";
                throw ValidationException::withMessages([$field => 'Une sous-catégorie porte déjà ce nom.']);
            }
        }
    }
}
