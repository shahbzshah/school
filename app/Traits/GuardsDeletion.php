<?php

namespace App\Traits;

use App\Support\tableList;

trait GuardsDeletion
{
    /**
     * Returns an error message when the record is referenced elsewhere, or null
     * when deletion is allowed. Replaces the repeated `tableList::getTableList()`
     * guard block in controller delete() methods.
     *
     * @param  string  $allowedTables  exact table-list string that is still deletable (e.g. "Chat groups, Class sections, ")
     */
    protected function deletionBlockedMessage(string $column, $id, string $allowedTables = ''): ?string
    {
        $tables = tableList::getTableList($column, $id);

        if (empty($tables) || ($allowedTables !== '' && $tables === $allowedTables)) {
            return null;
        }

        return 'This data already used in  : '.$tables.' Please remove those data first';
    }
}