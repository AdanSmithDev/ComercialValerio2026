<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterAccessLogRequest;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AccessLogController extends Controller
{
    public function __invoke(FilterAccessLogRequest $request): View
    {
        $logs = AccessLog::query()
            ->when($request->filled('user_id'), static fn (Builder $query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('result'), static fn (Builder $query) => $query->where('result', $request->string('result')->toString()));

        if ($request->filled('from')) {
            $logs->where('created_at', '>=', Carbon::parse($request->string('from')->toString())->startOfDay());
        }

        if ($request->filled('to')) {
            $logs->where('created_at', '<', Carbon::parse($request->string('to')->toString())->addDay()->startOfDay());
        }

        return view('admin.access-log.index', [
            'accounts' => User::query()->orderBy('name')->get(['id', 'name', 'username']),
            'logs' => $logs->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(15, ['id', 'attempted_username', 'result', 'ip_address', 'created_at'])
                ->withQueryString(),
        ]);
    }
}
