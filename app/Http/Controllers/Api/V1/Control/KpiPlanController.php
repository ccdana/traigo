<?php

namespace App\Http\Controllers\Api\V1\Control;

use App\Http\Controllers\Controller;
use App\Services\Control\KpiPlans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KpiPlanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => DB::table('kpi_plans')->orderByDesc('starts_on')->orderBy('user_id')->get()->map(KpiPlans::view(...)),
            'members' => DB::table('team_profiles as p')->join('users as u', 'u.id_user', '=', 'p.user_id')
                ->where('u.is_active', true)->orderBy('p.sort_order')->get(['u.id_user as id', 'u.name'])->map(fn ($m) => ['id' => (string) $m->id, 'name' => $m->name]),
            'weeks' => DB::table('bonus_weeks')->where('starts_on', '>', today()->toDateString())->orderBy('starts_on')
                ->get(['label', 'starts_on', 'ends_on']),
        ]);
    }

    public function mine(Request $request): JsonResponse
    {
        return response()->json(['data' => DB::table('kpi_plans')->where('user_id', $request->user()->getKey())
            ->orderByDesc('starts_on')->get()->map(KpiPlans::view(...))]);
    }

    public function store(Request $request, KpiPlans $plans): JsonResponse
    {
        return response()->json(['data' => $plans->save($request->user(), $this->validated($request))], 201);
    }

    public function update(Request $request, string $plan, KpiPlans $plans): JsonResponse
    {
        return response()->json(['data' => $plans->save($request->user(), $this->validated($request), $plan)]);
    }

    private function validated(Request $request): array
    {
        $indicators = $request->input('indicators');
        if (is_array($indicators)) {
            $request->merge(['indicators' => array_map(function ($indicator) {
                if (! is_array($indicator)) {
                    return $indicator;
                }
                foreach (['name', 'how_verified'] as $field) {
                    if (isset($indicator[$field]) && is_string($indicator[$field])) {
                        $indicator[$field] = trim($indicator[$field]);
                    }
                }

                return $indicator;
            }, $indicators)]);
        }
        $data = $request->validate([
            'member_id' => ['required', 'integer', Rule::exists('team_profiles', 'user_id')],
            'label' => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:today'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'minimum_percent' => ['required', 'numeric', 'min:0.01', 'max:100', 'decimal:0,2'],
            'indicators' => ['required', 'array', 'min:1', 'max:30'],
            'indicators.*.name' => ['required', 'string', 'max:200', 'distinct:ignore_case'],
            'indicators.*.how_verified' => ['required', 'string', 'max:1000'],
            'indicators.*.unit' => ['required', Rule::in(['count', 'percent'])],
            'indicators.*.target' => ['required', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'indicators.*.weight_percent' => ['required', 'numeric', 'min:0.01', 'max:100', 'decimal:0,2'],
        ]);
        $sum = array_sum(array_map(fn ($i) => (int) round((float) $i['weight_percent'] * 100), $data['indicators']));
        if ($sum !== 10000) {
            throw ValidationException::withMessages(['indicators' => 'Los pesos de los indicadores deben sumar exactamente 100 %.']);
        }
        foreach ($data['indicators'] as $index => $indicator) {
            if ($indicator['unit'] === 'percent' && (float) $indicator['target'] > 100) {
                throw ValidationException::withMessages(["indicators.{$index}.target" => 'Una meta porcentual no puede superar el 100 %.']);
            }
        }

        return $data;
    }
}
