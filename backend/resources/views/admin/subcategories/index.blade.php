@extends('layouts.admin')

@section('title', 'Sous-catégories')

@section('content')
    <h1 class="text-2xl font-bold mb-2">Sous-catégories</h1>
    <p class="text-gray-500 mb-6">Elles apparaissent comme onglets dans l'application. Modifiez leur nom et leur ordre, puis enregistrez.</p>

    @foreach ($groups as $category => $group)
        <section class="bg-white rounded-lg shadow-sm p-5 mb-6 max-w-3xl">
            <h2 class="font-semibold mb-3">{{ $group['label'] }}</h2>

            @if ($group['items']->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($group['items'] as $item)
                        <div class="flex flex-col sm:flex-row sm:items-end gap-3 rounded-lg border p-3">
                            <form method="POST" action="{{ route('admin.subcategories.update') }}" class="flex-1">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-1 sm:grid-cols-[5rem_minmax(0,1fr)] gap-2">
                                    <label class="text-xs font-medium text-gray-600">
                                        Ordre
                                        <input type="number" name="items[{{ $item->id }}][position]" value="{{ $item->position }}" min="0"
                                               class="mt-1 w-full border rounded px-2 py-2 text-sm" aria-label="Ordre">
                                    </label>
                                    <label class="text-xs font-medium text-gray-600">
                                        Nom de l’onglet
                                        <input name="items[{{ $item->id }}][name]" value="{{ $item->name }}" required maxlength="60"
                                               class="mt-1 w-full border rounded px-3 py-2 text-sm" aria-label="Nom de l’onglet">
                                    </label>
                                </div>
                                <div class="flex items-center justify-between gap-3 mt-2">
                                    <span class="text-xs text-gray-500">{{ $item->products_count }} produit(s)</span>
                                    <button class="bg-black text-voom font-semibold rounded-lg px-4 py-2">Enregistrer</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.subcategories.destroy', $item) }}"
                                  data-confirm="Supprimer « {{ $item->name }} » ? Les produits concernés ne seront pas supprimés."
                                  onsubmit="return confirm(this.dataset.confirm)">
                                @csrf @method('DELETE')
                                <button class="w-full sm:w-auto border border-red-300 text-red-700 hover:bg-red-50 font-semibold rounded-lg px-4 py-2">
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">Aucune sous-catégorie.</p>
            @endif

            <form method="POST" action="{{ route('admin.subcategories.store') }}" class="mt-5 border-t pt-4">
                @csrf
                <input type="hidden" name="category" value="{{ $category }}">
                <label class="block text-sm font-semibold mb-2" for="new-subcategory-{{ $category }}">Ajouter une sous-catégorie</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input id="new-subcategory-{{ $category }}" name="name" required maxlength="60"
                           placeholder="Ex. Épices, sauce,huile" class="min-w-0 flex-1 border rounded-lg px-3 py-2.5">
                    <button class="bg-black text-voom font-semibold rounded-lg px-5 py-2.5">Ajouter</button>
                </div>
                <p class="text-xs text-gray-500 mt-2">Le nouvel onglet sera ajouté en dernier. Vous pourrez ensuite le réordonner.</p>
            </form>
        </section>
    @endforeach
@endsection
