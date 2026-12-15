<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Documents\PrintPdf;
use App\Actions\Inventory\InventoryTimestamp;
use App\Actions\Reporting\CommercialReport;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ReportController extends Controller
{
    public function show(Request $request, CommercialReport $reports): View
    {
        $report = $this->report($request);
        if (Gate::allows('preview-metis')) {
            return view('admin.reports.preview', ['report' => $report]);
        }

        [$start, $end, $top] = $this->period($request, $report);
        $data = $reports->handle($report, $start, $end, $top);

        return view('admin.reports.index', [
            'report' => $report, 'title' => $this->title($report), 'starts' => $start->toDateString(),
            'ends' => $end->toDateString(), 'top' => $top, ...$data,
        ]);
    }

    public function export(Request $request, CommercialReport $reports, PrintPdf $pdf): Response
    {
        $report = $this->report($request);
        [$start, $end, $top] = $this->period($request, $report);
        $data = $reports->handle($report, $start, $end, $top);
        $title = $this->title($report);
        $lines = [$start->toDateString().' a '.$end->toDateString(), ''];
        foreach ($data['tables'] as $table) {
            $lines[] = $table['title'];
            $lines[] = implode(' | ', $table['headers']);
            foreach ($table['rows'] as $row) {
                $lines[] = implode(' | ', $row);
            }
            if ($table['rows'] === []) {
                $lines[] = 'Sin datos para este periodo.';
            }
            $lines[] = '';
        }

        $bytes = $pdf->render($title, $lines, $data['activity']);
        $filename = "reporte-$report-".$start->toDateString().'.pdf';
        $this->archive($request, $report, $start, $end, $top, $bytes);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function report(Request $request): string
    {
        $report = $request->route('report');
        abort_unless(is_string($report) && in_array($report, ['daily', 'monthly', 'rotation'], true), 404);

        return $report;
    }

    /** @return array{CarbonImmutable, CarbonImmutable, int} */
    private function period(Request $request, string $report): array
    {
        $request->validate(match ($report) {
            'daily' => ['date' => ['nullable', 'date_format:Y-m-d']],
            'monthly' => ['month' => ['nullable', 'date_format:Y-m']],
            default => [
                'from' => ['nullable', 'date_format:Y-m-d'],
                'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
                'top' => ['nullable', 'integer', 'between:1,100'],
            ],
        });

        $today = CarbonImmutable::today();
        if ($report === 'daily') {
            $day = $request->filled('date') ? CarbonImmutable::parse($request->string('date')->toString())->startOfDay() : $today;

            return [$day, $day, 10];
        }

        if ($report === 'monthly') {
            $month = $request->filled('month') ? CarbonImmutable::parse($request->string('month')->toString().'-01') : $today->startOfMonth();

            return [$month, $month->endOfMonth()->startOfDay(), 10];
        }

        $end = $request->filled('to') ? CarbonImmutable::parse($request->string('to')->toString())->startOfDay() : $today;
        $start = $request->filled('from') ? CarbonImmutable::parse($request->string('from')->toString())->startOfDay() : $end->startOfMonth();

        return [$start, $end, $request->integer('top') ?: 10];
    }

    private function title(string $report): string
    {
        return match ($report) {
            'daily' => 'Reporte diario',
            'monthly' => 'Reporte mensual',
            default => 'Reporte de rotación',
        };
    }

    private function archive(Request $request, string $report, CarbonImmutable $start, CarbonImmutable $end, int $top, string $bytes): void
    {
        /** @var User $user */
        $user = $request->user();
        $path = 'reports/'.Str::uuid().'.pdf';
        if (! Storage::disk('local')->put($path, $bytes)) {
            throw new RuntimeException('No fue posible guardar el reporte en el almacenamiento privado.');
        }

        $time = InventoryTimestamp::format(now('UTC'));
        try {
            DB::table('reports')->insert([
                'type' => ucfirst($report), 'status' => 'Available', 'user_id' => $user->id,
                'starts_on' => $start->toDateString(), 'ends_on' => $end->toDateString(),
                'filters' => json_encode($report === 'rotation' ? ['top' => $top] : new \stdClass, JSON_THROW_ON_ERROR),
                'disk' => 'local', 'path' => $path, 'sha256' => hash('sha256', $bytes), 'bytes' => strlen($bytes),
                'generated_at' => $time, 'created_at' => $time, 'updated_at' => $time,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }
}
