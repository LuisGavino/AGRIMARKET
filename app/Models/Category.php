<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'name', 'slug'])]
class Category extends Model
{
    use HasFactory;

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * Picture for the category tile, from public/images/categories. Categories are created by
     * admins with any name, so the picture is guessed from keywords in the name, then by type.
     */
    public function imageFile(): string
    {
        $keywords = [
            'fruit' => 'fresh-fruit.png',
            'vegetable' => 'fresh-vegetables.png',
            'meat' => 'meat-fish.png',
            'fish' => 'meat-fish.png',
            'poultry' => 'poultry.png',
            'chicken' => 'poultry.png',
            'seed' => 'seeds.png',
            'herb' => 'herbs-spices.png',
            'spice' => 'herbs-spices.png',
            'veterinar' => 'service-veterinary.png',
            'equipment' => 'service-equipment.png',
            'tractor' => 'service-equipment.png',
            'machin' => 'service-equipment.png',
            'pest' => 'service-pest-control.png',
            'transport' => 'service-transport.png',
            'haul' => 'service-transport.png',
            'crop' => 'service-crop-labor.png',
            'harvest' => 'service-crop-labor.png',
            'labor' => 'service-crop-labor.png',
            'livestock' => 'livestock.png',
        ];

        $name = strtolower($this->name);
        foreach ($keywords as $word => $file) {
            if (str_contains($name, $word)) {
                return $file;
            }
        }

        return match ($this->type) {
            Listing::TYPE_LIVESTOCK => 'livestock.png',
            Listing::TYPE_SERVICE => 'service-equipment.png',
            default => 'fresh-vegetables.png',
        };
    }
}
