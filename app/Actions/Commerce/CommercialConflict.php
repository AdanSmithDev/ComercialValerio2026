<?php

namespace App\Actions\Commerce;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CommercialConflict extends ValidationException
{
    public function __construct(public readonly string $errorCode, string $field, string $message)
    {
        $validator = Validator::make([], []);
        $validator->errors()->add($field, $message);

        parent::__construct($validator);
    }
}
