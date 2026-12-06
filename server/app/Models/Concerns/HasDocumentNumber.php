<?php

namespace App\Models\Concerns;

use App\Services\DocumentKeyIntegrity;
use Illuminate\Database\Eloquent\Model;

trait HasDocumentNumber
{
    /** Keep PostgreSQL's generated ID above imported document IDs. */
    public static function bootHasDocumentNumber(): void
    {
        static::creating(function (Model $document): void {
            if ($document->getKey() === null) {
                DocumentKeyIntegrity::syncSequence($document->getTable());
            }
        });
    }
}
