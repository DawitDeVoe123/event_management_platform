<?php

namespace App\Modules\Events\Models;

use App\Modules\Core\Base\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class EventCategory extends BaseModel
{
    use HasSlug;

    protected $table = 'event_categories';
    
    protected $fillable = [
        'name', 'slug', 'description', 'color', 'icon', 
        'is_active', 'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'category_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public static function ensureDefaultCategories(): void
    {
        $defaults = [
            ['name' => 'Conference', 'color' => '#0f4c81', 'icon' => 'fa-users', 'description' => 'Professional conferences and summits'],
            ['name' => 'Workshop', 'color' => '#0ea5a6', 'icon' => 'fa-tools', 'description' => 'Hands-on practical learning events'],
            ['name' => 'Seminar', 'color' => '#2563eb', 'icon' => 'fa-chalkboard', 'description' => 'Expert-led seminar sessions'],
            ['name' => 'Meetup', 'color' => '#1d4ed8', 'icon' => 'fa-people-group', 'description' => 'Community and networking meetups'],
            ['name' => 'Webinar', 'color' => '#0284c7', 'icon' => 'fa-video', 'description' => 'Online virtual event sessions'],
            ['name' => 'Festival', 'color' => '#f59e0b', 'icon' => 'fa-music', 'description' => 'Large-scale festival experiences'],
            ['name' => 'Expo', 'color' => '#16a34a', 'icon' => 'fa-building', 'description' => 'Exhibitions and trade expos'],
            ['name' => 'Networking', 'color' => '#7c3aed', 'icon' => 'fa-handshake', 'description' => 'Professional networking events'],
        ];

        foreach ($defaults as $index => $category) {
            $slug = Str::slug($category['name']);

            static::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'color' => $category['color'],
                    'icon' => $category['icon'],
                    'is_active' => true,
                    'sort_order' => $index,
                ]
            );
        }
    }
}
