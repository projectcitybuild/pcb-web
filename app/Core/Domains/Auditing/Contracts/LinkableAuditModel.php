<?php

namespace App\Core\Domains\Auditing\Contracts;

/**
 * A model which can be linked to in audits. The HTTP layer decides where the link goes.
 */
interface LinkableAuditModel
{
    /**
     * Get the display name of this model instance, or null if not applicable
     */
    public function getActivitySubjectName(): ?string;
}
