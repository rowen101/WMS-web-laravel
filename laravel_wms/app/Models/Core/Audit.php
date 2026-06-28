<?php

namespace App\Models\Core;

use App\Models\MainModel;

class Audit extends MainModel
{
    /**
     * Disable auditing on the Audit model itself to prevent double-logging
     */
    public static $auditingDisabled = true;

    /**
     * {@inheritdoc}
     */
    protected $guarded = [];

    /**
     * {@inheritdoc}
     */
    protected $casts = [
        'old_values'   => 'json',
        'new_values'   => 'json',
        // Note: Please do not add 'auditable_id' in here, as it will break non-integer PK models
    ];
}
