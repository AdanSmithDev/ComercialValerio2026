<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Settings\UpdateSystemParameters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\SystemParameter;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'definitions' => SystemParameter::EDITABLE,
            'parameters' => SystemParameter::query()->whereIn('key', array_keys(SystemParameter::EDITABLE))
                ->pluck('value', 'key'),
        ]);
    }

    public function update(UpdateSettingsRequest $request, UpdateSystemParameters $update): RedirectResponse
    {
        $administrator = $request->user();
        abort_unless($administrator instanceof User, 403);

        $values = [];
        foreach (array_keys(SystemParameter::EDITABLE) as $key) {
            $values[$key] = $request->string("values.{$key}")->toString();
        }

        $update->handle($administrator, $values);

        return redirect()->route('admin.settings.index')->with('status', 'Parámetros actualizados.');
    }
}
