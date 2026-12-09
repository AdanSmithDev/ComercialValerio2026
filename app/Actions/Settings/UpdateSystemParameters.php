<?php

namespace App\Actions\Settings;

use App\Models\SystemParameter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateSystemParameters
{
    /**
     * RF-045 / CU-45. Update existing parameters and record the author.
     *
     * @param  array<string, string>  $values
     */
    public function handle(User $administrator, array $values): void
    {
        DB::transaction(static function () use ($administrator, $values): void {
            $parameters = SystemParameter::query()->whereIn('key', array_keys($values))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('key');

            foreach ($values as $key => $value) {
                $parameter = $parameters->get($key);

                if ($parameter === null || ! isset(SystemParameter::EDITABLE[$key])) {
                    throw ValidationException::withMessages(['values' => 'No se encontró uno de los parámetros predefinidos.']);
                }

                if (SystemParameter::EDITABLE[$key]['decimal']) {
                    [$whole, $fraction] = explode('.', $value, 2) + [1 => ''];
                    $value = (ltrim($whole, '0') ?: '0').'.'.str_pad($fraction, 2, '0');
                } else {
                    $value = (string) (int) $value;
                }

                if ($parameter->value !== $value) {
                    $parameter->forceFill(['value' => $value, 'updated_by' => $administrator->getKey()])->save();
                }
            }
        }, 3);
    }
}
