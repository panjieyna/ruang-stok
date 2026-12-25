<?php

namespace App\Features\Stock\Models;

use App\Features\Stock\Enums\StockStatus;
use App\Models\Concerns\ResolvesUploadUrls;
use App\Models\User;
use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'sku', 'description', 'quantity', 'unit', 'price', 'min_stock', 'status', 'cover_image_path'])]
class Stock extends Model
{
    /** @use HasFactory<StockFactory> */
    use HasFactory, ResolvesUploadUrls;

    protected $attributes = ['quantity' => 0, 'unit' => 'pcs', 'min_stock' => 5, 'status' => 'out_of_stock'];

    protected static function booted(): void
    {
        static::saving(function (Stock $stock): void {
            $stock->status = StockStatus::fromQuantity($stock->quantity, $stock->min_stock)->value;
        });
    }

    /**
     * Get the public URL for the cover image.
     */
    public function coverImageUrl(): ?string
    {
        return $this->uploadUrl($this->cover_image_path);
    }

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'stocks';

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'min_stock' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the user that owns the stock.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): StockFactory
    {
        return StockFactory::new();
    }
}
