<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;

/**
 * « Courses alimentaires » : maintient les sous-catégories demandées et reclasse les produits
 * provenant des anciennes catégories connues, sans toucher aux catégories personnalisées.
 */
class FoodCatalogSeeder extends Seeder
{
    /** Sous-catégorie => mots-clés, testés dans cet ordre pour éviter les classements ambigus. */
    private const TARGETS = [
        'Conserves' => ['conserve', 'boîte', 'boite', 'concentr', 'sardine'],
        'Poissons et fruits de mer' => ['poisson', 'crevette', 'crabe', 'fruits de mer', 'tilapia', 'carpe', 'calamar'],
        'Viandes et charcuterie' => ['viande', 'charcuterie', 'saucisse', 'jambon', 'poulet', 'bœuf', 'boeuf', 'mouton', 'chèvre', 'porc', 'volaille', 'œuf', 'oeuf'],
        'Eaux et boissons' => ['eau', 'boisson', 'jus', 'soda', 'limonade'],
        'Épices, sauce,huile' => ['épice', 'epice', 'sauce', 'huile', 'poivre', 'sel', 'curry', 'gingembre', 'ail', 'vinaigre', 'moutarde', 'mayonnaise', 'miel'],
        'Fruits' => ['fruit', 'ananas', 'banane', 'mangue', 'papaye', 'orange', 'avocat', 'coco'],
        'Légumes' => ['légume', 'tomate', 'oignon', 'piment', 'gombo', 'gboma', 'adémè', 'chou', 'carotte', 'laitue',
            'tubercule', 'igname', 'manioc', 'patate', 'pomme de terre'],
        'Céréales' => ['céréale', 'cereal', 'gari', 'farine', 'riz', 'maïs', 'mil', 'sorgho', 'fonio', 'haricot', 'soja', 'arachide'],
    ];

    private const ORDER = [
        'Poissons et fruits de mer',
        'Légumes',
        'Céréales',
        'Conserves',
        'Épices, sauce,huile',
        'Fruits',
        'Viandes et charcuterie',
        'Eaux et boissons',
    ];

    private const MANAGED_NAMES = [
        'Céréales & légumineuses',
        'Tubercules',
        'Œufs, volaille & poisson',
        'Huiles & transformés',
        'Céréales et conserves',
        'Viandes',
        ...self::ORDER,
    ];

    private const DEFAULT = 'Céréales';

    private const BE = ['Marché de Bè', 6.1365, 1.2470];

    private const ADAWLATO = ['Grand Marché de Lomé (Adawlato)', 6.1287, 1.2238];

    private const AGOE = ['Marché d\'Agoè-Assiyéyé', 6.2055, 1.2190];

    /** Nouveaux produits : nom, description, prix, unité, vendeur, lieu de retrait. */
    private const NEW_PRODUCTS = [
        ['Poisson frais (carpe)', 'Poisson · frais du jour', 2500, 'kg', 'Marché de Bè', self::BE],
        ['Tilapia frais', 'Poisson · frais du jour', 2000, 'kg', 'Marché de Bè', self::BE],
        ['Crevettes fraîches', 'Fruits de mer', 4500, 'kg', 'Marché de Bè', self::BE],
        ['Viande de bœuf', 'Viande · fraîche', 3500, 'kg', 'Boucherie Adawlato', self::ADAWLATO],
        ['Viande de mouton', 'Viande · fraîche', 4000, 'kg', 'Boucherie Adawlato', self::ADAWLATO],
        ['Poulet de chair découpé', 'Viande · volaille', 3000, 'kg', 'Ferme avicole Agoè', self::AGOE],
        ['Tomate concentrée (boîte 400 g)', 'Conserve', 600, 'boîte', 'Boutique Adawlato', self::ADAWLATO],
        ['Sardines à l\'huile (boîte)', 'Conserve', 500, 'boîte', 'Boutique Adawlato', self::ADAWLATO],
    ];

    public function run(): void
    {
        $this->retireShopping();

        if (Setting::get('food_catalog_v3')) {
            return;
        }

        // Crée/réordonne les huit onglets, puis reclasse les articles des catégories standard précédentes.
        $subs = [];
        foreach (self::ORDER as $position => $name) {
            $sub = Subcategory::firstOrCreate(['category' => 'agro', 'name' => $name], ['position' => $position]);
            $sub->update(['position' => $position]);
            $subs[$name] = $sub;
        }

        // 2. Nouveaux produits (poissons, viandes, conserves).
        foreach (self::NEW_PRODUCTS as [$name, $description, $price, $unit, $vendor, [$address, $lat, $lng]]) {
            Product::firstOrCreate(['name' => $name], [
                'category' => 'agro', 'type' => 'product', 'description' => $description, 'price' => $price,
                'unit' => $unit, 'vendor_name' => $vendor, 'pickup_address' => $address,
                'pickup_lat' => $lat, 'pickup_lng' => $lng, 'is_active' => true,
            ]);
        }

        $managedIds = Subcategory::where('category', 'agro')->whereIn('name', self::MANAGED_NAMES)->pluck('id');
        Product::where('category', 'agro')->where('type', 'product')
            ->where(fn ($q) => $q->whereNull('subcategory_id')->orWhereIn('subcategory_id', $managedIds))
            ->get()
            ->each(fn (Product $p) => $p->update(['subcategory_id' => $subs[$this->classify($p)]->id]));

        Subcategory::where('category', 'agro')
            ->whereIn('name', self::MANAGED_NAMES)
            ->whereNotIn('name', self::ORDER)
            ->delete();

        Setting::put(['food_catalog_v3' => '1']);
    }

    /**
     * Shopping retiré de l'app et du panneau admin (une seule fois) : les produits sont masqués,
     * pas supprimés, car d'anciennes livraisons peuvent y faire référence.
     */
    private function retireShopping(): void
    {
        if (Setting::get('shopping_retired')) {
            return;
        }

        Product::where('category', 'shopping')->update(['is_active' => false]);
        Subcategory::where('category', 'shopping')->delete();

        Setting::put(['shopping_retired' => '1']);
    }

    private function classify(Product $product): string
    {
        $text = mb_strtolower($product->name.' '.$product->description);
        foreach (self::TARGETS as $name => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return $name;
                }
            }
        }

        return self::DEFAULT;
    }
}
