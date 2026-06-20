<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EnergyProduction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class EnergyProductionController extends Controller
{
    /**
     * Режим 6: список + упорядочение результатов запроса по полю.
     * GET /api/energy?sort_by=country&order=asc
     */
    public function index(Request $request)
    {
        $sortBy = $request->get('sort_by', 'id');
        $order = $request->get('order', 'asc');

        $allowedSort = ['id', 'region', 'country', 'year_2000', 'year_2005', 'year_2010'];
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'id';
        }
        $order = $order === 'desc' ? 'desc' : 'asc';

        return EnergyProduction::orderBy($sortBy, $order)->get();
    }

    /**
     * Режим 3: добавление записи в БД.
     * POST /api/energy
     */
    public function store(Request $request)
    {
        $validated = $this->validateRow($request);
        $row = EnergyProduction::create($validated);

        return response()->json($row, 201);
    }

    /**
     * Режим 4: корректировка записи в БД.
     * PUT /api/energy/{id}
     */
    public function update(Request $request, EnergyProduction $energy)
    {
        $validated = $this->validateRow($request);
        $energy->update($validated);

        return response()->json($energy);
    }

    /**
     * Режим 5: удаление нескольких записей в БД.
     * DELETE /api/energy   body: { "ids": [1,2,3] }
     */
    public function destroyMany(Request $request)
    {
        $ids = $request->input('ids', []);
        $deleted = EnergyProduction::whereIn('id', $ids)->delete();

        return response()->json(['deleted' => $deleted]);
    }

    /**
     * Режим 7: расчет итоговых показателей (суммы и средние по каждому году).
     * GET /api/energy/totals
     */
    public function totals()
    {
        $rows = EnergyProduction::all();

        return response()->json([
            'sum' => [
                'year_2000' => round($rows->sum('year_2000'), 2),
                'year_2005' => round($rows->sum('year_2005'), 2),
                'year_2010' => round($rows->sum('year_2010'), 2),
            ],
            'avg' => [
                'year_2000' => round($rows->avg('year_2000'), 2),
                'year_2005' => round($rows->avg('year_2005'), 2),
                'year_2010' => round($rows->avg('year_2010'), 2),
            ],
        ]);
    }

    /**
     * Режим 2 / 8: сохранение (и печать) результатов запроса в файл.
     * GET /api/energy/export?sort_by=country&order=asc
     */
    public function export(Request $request)
    {
        $rows = $this->index($request);

        // Excel с русской локалью ждёт запятую как разделитель дробной части,
        // иначе значения вида "12.3" распознаются как даты.
        $fmt = fn ($v) => str_replace('.', ',', (string) $v);

        $csv = "Регион;Страна;2000;2005;2010\n";
        foreach ($rows as $row) {
            $csv .= "{$row->region};{$row->country};{$fmt($row->year_2000)};{$fmt($row->year_2005)};{$fmt($row->year_2010)}\n";
        }

        // BOM нужен, чтобы Excel сразу определил кодировку UTF-8 и не показывал кракозябры.
        $bom = "\xEF\xBB\xBF";

        return Response::make($bom . $csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="energy_export.csv"',
        ]);
    }

    /**
     * Задание 1: страна с максимальным абсолютным приростом за 2000-2005.
     * GET /api/energy/task1
     */
    public function task1()
    {
        $row = EnergyProduction::all()
            ->sortByDesc(fn ($r) => $r->growth_2000_2005)
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Нет данных'], 404);
        }

        return response()->json([
            'country' => $row->country,
            'region' => $row->region,
            'growth_2000_2005' => $row->growth_2000_2005,
        ]);
    }

    /**
     * Задание 2: страны, где производство ни в один год не превысило Z.
     * GET /api/energy/task2?z=10
     */
    public function task2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'z' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $z = (float) $request->get('z');

        $rows = EnergyProduction::all()->filter(function ($r) use ($z) {
            return $r->year_2000 <= $z && $r->year_2005 <= $z && $r->year_2010 <= $z;
        })->values();

        return response()->json($rows);
    }

    /**
     * Задание 3: страны с приростом производства электроэнергии (2000->2010) более 30%.
     * GET /api/energy/task3
     */
    public function task3()
    {
        $rows = EnergyProduction::all()
            ->filter(fn ($r) => $r->growth_percent_2000_2010 !== null && $r->growth_percent_2000_2010 > 30)
            ->map(fn ($r) => [
                'country' => $r->country,
                'region' => $r->region,
                'growth_percent' => $r->growth_percent_2000_2010,
            ])
            ->values();

        return response()->json($rows);
    }

    private function validateRow(Request $request): array
    {
        return $request->validate([
            'region' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'year_2000' => 'required|numeric',
            'year_2005' => 'required|numeric',
            'year_2010' => 'required|numeric',
        ]);
    }
}