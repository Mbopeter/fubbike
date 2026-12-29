<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Hierarchical catalog category supporting top-level vehicle departments,
 * gear categories, and 3-level nested spare-parts taxonomies.
 */
class Category extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'type',
        'description',
        'image_path',
        'sort_order',
        'is_active',
        'show_in_mega_menu',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_mega_menu' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Parent category (null for top-level departments).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Direct child subcategories ordered for menu display.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Products directly assigned to this category.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
