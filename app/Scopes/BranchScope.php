<?php

namespace App\Scopes;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * BranchScope - auto-filters every model by the current branch.
 *
 * When Branch is active, applies the selected branch context. When inactive,
 * keeps only the school's default branch plus legacy NULL/0 rows visible.
 *
 * All columns are table-qualified (`{$table}.branch_id`) to avoid ambiguous
 * column errors when the query joins other branch-aware tables.
 */
class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (BranchContext::isExcludedModel($model)) {
            return;
        }

        $table = $model->getTable();

        if (BranchContext::isExcludedTable($table) || ! BranchContext::tableHasBranchId($table)) {
            return;
        }

        $column = $table.'.branch_id';

        // If Branch is disabled, keep only the default branch and legacy
        // unassigned rows visible instead of exposing every branch's data.
        if (! BranchContext::enabled()) {
            $defaultBranchId = BranchContext::defaultBranchId();

            $builder->where(function (Builder $query) use ($column, $defaultBranchId): void {
                if ($defaultBranchId) {
                    $query->where($column, $defaultBranchId);
                }

                $query->orWhereNull($column)
                    ->orWhere($column, 0);
            });

            return;
        }

        $ids = BranchContext::ids();

        // null = all branches, no filter needed.
        if ($ids === null || $ids === []) {
            return;
        }

        $includeDefault = BranchContext::includesDefault();

        $builder->where(function (Builder $query) use ($column, $ids, $includeDefault): void {
            $query->whereIn($column, $ids);

            if ($includeDefault) {
                $query->orWhereNull($column)
                    ->orWhere($column, 0);
            }
        });
    }
}
