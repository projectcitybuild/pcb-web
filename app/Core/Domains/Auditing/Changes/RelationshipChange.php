<?php

namespace App\Core\Domains\Auditing\Changes;

use App\Core\Domains\Auditing\Changes\Tokens\NotInAudit;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use Illuminate\Database\Eloquent\Model;

/**
 * A change to a foreign key column
 */
class RelationshipChange extends Change
{
    /**
     * @param  class-string<Model&LinkableAuditModel>  $model
     */
    public function __construct(private string $model) {}

    public function setValues(mixed $oldValue, mixed $newValue): self
    {
        $oldValue = $this->findModel($oldValue);
        $newValue = $this->findModel($newValue);

        return parent::setValues($oldValue, $newValue);
    }

    private function findModel(mixed $fromValue): LinkableAuditModel|NotInAudit|null
    {
        if ($fromValue instanceof NotInAudit || $fromValue == null) {
            return $fromValue;
        }

        /** @var (Model&LinkableAuditModel)|null $model */
        $model = $this->model::find($fromValue);

        return $model;
    }
}
