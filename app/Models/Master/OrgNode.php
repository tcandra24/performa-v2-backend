<?php

namespace App\Models\Master;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use InvalidArgumentException;

#[Table('master_org_nodes')]
#[Fillable(['company_id', 'branch_id', 'department_id', 'position_id', 'slot', 'parent_id', 'name', 'is_active'])]
class OrgNode extends Model
{
    use Auditable;
    use HasUuids;

    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OrgNode $node) {
            if (! $node->parent_id) {
                return;
            }

            if ($node->exists && $node->parent_id === $node->getKey()) {
                throw new InvalidArgumentException('Node tidak boleh menjadi atasan dirinya sendiri.');
            }

            $parent = static::query()->findOrFail($node->parent_id);

            if ($parent->company_id !== $node->company_id) {
                throw new InvalidArgumentException('Atasan harus berada pada company yang sama.');
            }

            // Telusuri ke atas: jika bertemu node ini sendiri, berarti membentuk siklus.
            if ($node->exists) {
                $cursor = $parent;
                $guard = 0;

                while ($cursor && $guard++ < 100) {
                    if ($cursor->getKey() === $node->getKey()) {
                        throw new InvalidArgumentException('Hierarki atasan membentuk siklus.');
                    }

                    $cursor = $cursor->parent_id ? static::query()->find($cursor->parent_id) : null;
                }
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function placements(): HasMany
    {
        return $this->hasMany(EmployeePlacement::class, 'org_node_id');
    }

    public function activePlacements(): HasMany
    {
        return $this->placements()->activeOn();
    }
}
