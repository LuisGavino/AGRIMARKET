<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'type', 'name', 'description', 'price', 'quantity', 'unit', 'harvest_date',
    'weight', 'purpose', 'service_area', 'availability', 'location', 'image_path',
    'is_featured', 'status',
])]
class Listing extends Model
{
    use HasFactory;

    public const TYPE_PRODUCE = 'produce';

    public const TYPE_LIVESTOCK = 'livestock';

    public const TYPE_SERVICE = 'service';

    public const STATUSES = ['active', 'inactive', 'sold'];

    /**
     * Per-type settings: admin page title, the admin route-name prefix (these names already
     * exist in the sidebar) and the two type-specific fields of the shared listing form.
     */
    public const TYPES = [
        self::TYPE_PRODUCE => [
            'label' => 'Produce',
            'route' => 'admin.produce',
            'fields' => ['unit' => 'Unit', 'harvest_date' => 'Harvest Date'],
        ],
        self::TYPE_LIVESTOCK => [
            'label' => 'Livestock',
            'route' => 'admin.livestock',
            'fields' => ['weight' => 'Weight', 'purpose' => 'Purpose'],
        ],
        self::TYPE_SERVICE => [
            'label' => 'Service Provider',
            'route' => 'admin.service-providers',
            'fields' => ['service_area' => 'Service Area', 'availability' => 'Availability'],
        ],
    ];

    /** Optional context for the next stock movement (not database columns). */
    public ?string $stockReason = null;

    public ?int $stockOrderId = null;

    /** At or below this quantity the product page shows "Only N left". */
    public const LOW_STOCK_THRESHOLD = 5;

    /** Placeholder used when a listing has no image. */
    public const PLACEHOLDER_IMAGE = 'images/products/product-green-apple.png';

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'weight' => 'decimal:2',
            'harvest_date' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    /** Every change of quantity is recorded, wherever it comes from. */
    protected static function booted(): void
    {
        static::created(function (Listing $listing) {
            if ((int) $listing->quantity > 0) {
                $listing->recordStock((int) $listing->quantity, 'initial stock');
            }
        });

        static::updated(function (Listing $listing) {
            if ($listing->wasChanged('quantity')) {
                $listing->recordStock((int) $listing->quantity - (int) $listing->getOriginal('quantity'), 'manual update');
            }
        });
    }

    private function recordStock(int $change, string $defaultReason): void
    {
        $this->stockMovements()->create([
            'user_id' => auth()->id(),
            'order_id' => $this->stockOrderId,
            'change' => $change,
            'quantity_after' => (int) $this->quantity,
            'reason' => $this->stockReason ?? $defaultReason,
        ]);

        $this->stockReason = $this->stockOrderId = null;
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    /** Views and wishlist / cart additions (see ListingEvent). */
    public function events(): HasMany
    {
        return $this->hasMany(ListingEvent::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === ''
            ? $query
            : $query->where(function (Builder $q) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where('name', 'like', $like)->orWhere('description', 'like', $like);
            });
    }

    /** True when the image is a file we uploaded (not a bundled design asset). */
    public function hasUploadedImage(): bool
    {
        return $this->image_path !== null && ! str_starts_with($this->image_path, 'images/');
    }

    /** Public URL of the image. Bundled design assets live in public/, uploads on the public disk. */
    public function imageUrl(): string
    {
        if ($this->image_path === null) {
            return asset(self::PLACEHOLDER_IMAGE);
        }

        return $this->hasUploadedImage()
            ? Storage::disk('public')->url($this->image_path)
            : asset($this->image_path);
    }

    /** Deletes the uploaded file (never bundled assets) from storage. */
    public function deleteImageFile(): void
    {
        if ($this->hasUploadedImage()) {
            Storage::disk('public')->delete($this->image_path);
        }
    }
}
