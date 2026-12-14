<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TagParserService
{
    /**
     * Ek hi template parse karte waqt DB queries bachane ke liye row cache
     */
    protected array $rowCache = [];

    /**
     * Main function: Template string me se saare tags ko replace karta hai
     *
     * @param string     $template   Raw HTML ya text template
     * @param int|string $recordId   Primary table ki row ID (e.g. receipt ID, letterhead ID)
     * @param string     $primaryKey Primary table ka ID column (default 'id')
     * @return string
     */
    public function parse(string $template, int|string $recordId, string $primaryKey = 'id'): string
    {
        // 1. Pehle Relation Tags ko parse karein:
        // Format: [main_table][fallback_col][[main_table]fk_col][[target_table]target_id_col]
        $relationPattern = '/\[([a-zA-Z0-9_]+)\]\[([a-zA-Z0-9_]+)\]\[\[\1\]([a-zA-Z0-9_]+)\]\[\[([a-zA-Z0-9_]+)\]([a-zA-Z0-9_]+)\]/';

        $template = preg_replace_callback($relationPattern, function ($matches) use ($recordId, $primaryKey) {
            $mainTable   = $matches[1];
            $fallbackCol = $matches[2];
            $fkCol       = $matches[3];
            $targetTable = $matches[4];
            $targetIdCol = $matches[5];

            return $this->resolveRelationValue(
                $mainTable,
                $primaryKey,
                $recordId,
                $fkCol,
                $targetTable,
                $targetIdCol,
                $fallbackCol
            );
        }, $template);

        // 2. Phir Simple Normal Tags ko parse karein:
        // Format: [table_name][column_name]
        $simplePattern = '/\[([a-zA-Z0-9_]+)\]\[([a-zA-Z0-9_]+)\]/';

        $template = preg_replace_callback($simplePattern, function ($matches) use ($recordId, $primaryKey) {
            $table  = $matches[1];
            $column = $matches[2];

            return $this->resolveSimpleValue($table, $primaryKey, $recordId, $column);
        }, $template);

        return $template;
    }

    /**
     * Simple [table][column] tag ki value nikalta hai
     */
    protected function resolveSimpleValue(string $table, string $primaryKey, int|string $recordId, string $column): string
    {
        if ($this->isBlockedColumn($column)) {
            return '[BLOCKED]';
        }

        $row = $this->getMainRow($table, $primaryKey, $recordId);

        if (!$row || !isset($row->$column)) {
            return '';
        }

        return (string) $row->$column;
    }

    /**
     * Relation tag ko resolve karke target table se Name nikalta hai
     */
    protected function resolveRelationValue(
        string $mainTable,
        string $primaryKey,
        int|string $recordId,
        string $fkCol,
        string $targetTable,
        string $targetIdCol,
        string $fallbackCol
    ): string {
        if ($this->isBlockedColumn($fkCol) || $this->isBlockedColumn($fallbackCol)) {
            return '[BLOCKED]';
        }

        $mainRow = $this->getMainRow($mainTable, $primaryKey, $recordId);
        if (!$mainRow) {
            return '';
        }

        $fallbackValue = isset($mainRow->$fallbackCol) ? (string) $mainRow->$fallbackCol : '';
        $foreignValue  = $mainRow->$fkCol ?? null;

        // Agar FK column blank/null hai toh fallback column ki value return karein
        if (empty($foreignValue)) {
            return $fallbackValue;
        }

        // 1. Pehle bracket me diye gaye exact target table me search karein
        $resolvedName = $this->lookupEntityName($targetTable, $targetIdCol, $foreignValue);
        if ($resolvedName !== null) {
            return $resolvedName;
        }

        // 2. Polymorphic Fallback: Agar ID kisi aur entity table (jaise Agent/Vendor/Member) ki nikle
        $entities = config('tag_parser.entities', []);
        foreach ($entities as $entityTable => $cols) {
            if ($entityTable === $targetTable) {
                continue;
            }

            $name = $this->lookupEntityName($entityTable, $cols['id_col'], $foreignValue);
            if ($name !== null) {
                return $name;
            }
        }

        // Agar kahin match na mile toh fallback value return karein
        return $fallbackValue;
    }

    /**
     * Target table se ID match karke config ke hisab se Name column return karta hai
     */
    protected function lookupEntityName(string $table, string $idCol, mixed $idValue): ?string
    {
        $nameCol = config("tag_parser.entities.{$table}.name_col");

        if (!$nameCol || !Schema::hasTable($table)) {
            return null;
        }

        $record = DB::table($table)
            ->select($nameCol)
            ->where($idCol, $idValue)
            ->first();

        return $record && !empty($record->$nameCol) ? (string) $record->$nameCol : null;
    }

    /**
     * Main table ki row fetch aur cache karta hai
     */
    protected function getMainRow(string $table, string $primaryKey, int|string $recordId): ?object
    {
        $cacheKey = "{$table}:{$primaryKey}:{$recordId}";

        if (!array_key_exists($cacheKey, $this->rowCache)) {
            if (!Schema::hasTable($table)) {
                $this->rowCache[$cacheKey] = null;
            } else {
                $this->rowCache[$cacheKey] = DB::table($table)
                    ->where($primaryKey, $recordId)
                    ->first();
            }
        }

        return $this->rowCache[$cacheKey];
    }

    /**
     * Sensitive columns check karta hai
     */
    protected function isBlockedColumn(string $column): bool
    {
        $blocked = config('tag_parser.blocked_columns', []);
        return in_array(strtolower($column), $blocked, true);
    }
}
