<?php

namespace App\Core\Utilities\Traits;

trait HasStaticTable
{
    public static function tableName(): string
    {
        return (new static)->getTable();
    }

    public static function primaryKey(): string
    {
        return (new static)->primaryKey;
    }
}
