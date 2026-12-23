<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Nutrient catalogue keyed by FAO/INFOODS tagname, in EU/TGK declaration order.
 * Rows are reference data inserted by the create_menu_tables migration.
 */
class Nutrient extends Model
{
    use HasTranslations;

    /** @var array<int, string> */
    public array $translatable = ['name'];

    protected $fillable = ['code', 'name', 'unit', 'group', 'nrv_eu', 'nrv_codex', 'is_mandatory', 'column', 'display_order'];

    protected function casts(): array
    {
        return [
            'nrv_eu' => 'float',
            'nrv_codex' => 'float',
            'is_mandatory' => 'boolean',
        ];
    }

    /**
     * The whole catalogue (about 40 rows), loaded once per request. It is not put in the
     * cache store because the cache only unserializes allowed classes (config/cache.php).
     *
     * @return Collection<int, Nutrient>
     */
    public static function catalogue(): Collection
    {
        return once(fn () => static::orderBy('display_order')->get());
    }

    /** Nutrients that are stored in menu_item_nutrients rather than on the item itself. */
    public function isOptional(): bool
    {
        return $this->column === null;
    }
}
