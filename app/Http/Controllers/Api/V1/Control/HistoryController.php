<?php

namespace App\Http\Controllers\Api\V1\Control;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\BonusWeek;
use App\Services\Cash\CashDay;
use App\Services\Control\AuditHistory;
use App\Services\Control\SystemStatus;
use App\Services\Reports\CashReport;
use App\Services\Reports\CommissionReport;
use App\Services\Reports\WeekReport;
use App\Services\Reports\Workbook;
use App\Support\Responses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** El historial, los reportes en Excel y el estado de los respaldos. */
class HistoryController extends Controller
{
    public function audit(Request $request, AuditHistory $history): JsonResponse
    {
        $data = $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);

        return Responses::paginated(AuditHistory::page((int) ($data['page'] ?? 1)), $history->entry(...));
    }

    public function report(Request $request, string $type): BinaryFileResponse|JsonResponse
    {
        $options = $request->validate([
            'period' => ['nullable', 'string'],
            'preview' => ['sometimes', 'boolean'],
            'summary' => ['sometimes', 'boolean'],
            'include_deliverables' => ['sometimes', 'boolean'],
            'only_differences' => ['sometimes', 'boolean'],
            'separate_adjustments' => ['sometimes', 'boolean'],
        ]);
        $period = $options['period'] ?? '';
        $summary = $request->boolean('summary');
        $preview = $request->boolean('preview');

        return match ($type) {
            'week' => $this->week($period, $summary, $request->boolean('include_deliverables', true), $preview),
            'cash' => $this->cash($period, $summary, $request->boolean('only_differences'), $preview),
            'commissions' => $this->commissions($period, $summary, $request->boolean('separate_adjustments'), $preview),
        };
    }

    public function status(): JsonResponse
    {
        return response()->json(['data' => SystemStatus::toApi()]);
    }

    private function week(string $period, bool $summary, bool $includeDeliverables, bool $preview): BinaryFileResponse|JsonResponse
    {
        if (! ctype_digit($period) || strlen($period) > 3) {
            throw ApiException::invalid('Falta el número de semana.');
        }

        $week = BonusWeek::started((int) $period);

        if ($preview) {
            return $this->preview(WeekReport::summaryRows($week));
        }

        return WeekReport::of($week, $summary, $includeDeliverables)->download("traigo-semana-{$week->number}.xlsx");
    }

    private function cash(string $period, bool $summary, bool $onlyDifferences, bool $preview): BinaryFileResponse|JsonResponse
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $period, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw ApiException::invalid('Falta la fecha (AAAA-MM-DD).');
        }

        CashDay::requireCashDay($period);

        if ($preview) {
            return $this->preview(CashReport::summaryRows($period));
        }

        return CashReport::of($period, $summary, $onlyDifferences)->download("traigo-caja-{$period}.xlsx");
    }

    private function commissions(string $period, bool $summary, bool $separateAdjustments, bool $preview): BinaryFileResponse|JsonResponse
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw ApiException::invalid('Falta el mes (AAAA-MM).');
        }

        if ($preview) {
            return $this->preview(CommissionReport::preview($period));
        }

        return CommissionReport::of($period, $summary, $separateAdjustments)->download("traigo-comisiones-{$period}.xlsx");
    }

    private function preview(array $rows): JsonResponse
    {
        return response()->json(['data' => array_map(fn (array $row) => [
            'label' => $row[0], 'value' => $row[1],
            'unit' => Workbook::summaryUnit($row[0]),
        ], $rows)])->header('Cache-Control', 'private, no-store');
    }
}
