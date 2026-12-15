<?php

namespace App\Actions\Documents;

use RuntimeException;

class WhatsAppProviderFailure extends RuntimeException
{
    public const string Busy = 'PROVIDER_BUSY';

    public const string Rejected = 'PROVIDER_REJECTED';

    public const string Uncertain = 'OUTCOME_UNKNOWN';

    public const string Disabled = 'PROVIDER_DISABLED';
}
