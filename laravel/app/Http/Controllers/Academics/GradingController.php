<?php

namespace App\Http\Controllers\Academics;

use App\Http\Controllers\Concerns\RunsAcademicsActions;
use App\Http\Controllers\Controller;
use App\Models\MarkingScheme;
use App\Services\AcademicsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GradingController extends Controller
{
    use RunsAcademicsActions;

    public function update(Request $request, AcademicsService $academics): RedirectResponse
    {
        $data = $request->validate([
            'bands' => ['required', 'array', 'min:1', 'max:20'],
            'bands.*.min_score' => ['required', 'integer', 'between:0,100'],
            'bands.*.max_score' => ['required', 'integer', 'between:0,100'],
            'bands.*.letter' => ['required', 'string', 'max:4'],
            'bands.*.remark' => ['required', 'string', 'max:40'],
        ]);

        return $this->attempt(fn () => $academics->replaceBands($data['bands']), 'Grading scale updated.');
    }

    public function storeScheme(Request $request, AcademicsService $academics): RedirectResponse
    {
        $data = $this->schemeData($request);

        return $this->attempt(
            fn () => $academics->createMarkingScheme($data['fields'], $data['classes'], $data['session']),
            'Marking scheme added.',
            ['tab' => 'grading', 'session' => $data['session']],
        );
    }

    public function updateScheme(Request $request, string $scheme, AcademicsService $academics): RedirectResponse
    {
        $data = $this->schemeData($request);
        $model = $this->scheme($scheme);

        return $this->attempt(
            fn () => $academics->updateMarkingScheme($model, $data['fields'], $data['classes'], $data['session']),
            'Marking scheme saved.',
            ['tab' => 'grading', 'session' => $data['session']],
        );
    }

    public function destroyScheme(Request $request, string $scheme, AcademicsService $academics): RedirectResponse
    {
        $model = $this->scheme($scheme);

        return $this->attempt(
            fn () => $academics->deleteMarkingScheme($model),
            'Marking scheme deleted.',
            ['tab' => 'grading', 'session' => $request->input('session_id')],
        );
    }

    private function scheme(string $id): MarkingScheme
    {
        return MarkingScheme::query()->find($id) ?? abort(404);
    }

    /** @return array{fields: array{name: string, ca1_max: int, ca2_max: int, ca3_max: int, ca4_max: int, exam_max: int}, classes: list<string>, session: ?string} */
    private function schemeData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'ca1_max' => ['required', 'integer', 'between:0,100'],
            'ca2_max' => ['required', 'integer', 'between:0,100'],
            'ca3_max' => ['required', 'integer', 'between:0,100'],
            'ca4_max' => ['sometimes', 'integer', 'between:0,100'],
            'exam_max' => ['required', 'integer', 'between:0,100'],
            'classes' => ['sometimes', 'array'],
            'classes.*' => ['string'],
            'session_id' => ['nullable', 'string'],
        ]);

        return [
            'fields' => [
                'name' => trim($data['name']),
                'ca1_max' => (int) $data['ca1_max'],
                'ca2_max' => (int) $data['ca2_max'],
                'ca3_max' => (int) $data['ca3_max'],
                'ca4_max' => (int) ($data['ca4_max'] ?? 0),
                'exam_max' => (int) $data['exam_max'],
            ],
            'classes' => array_values($data['classes'] ?? []),
            'session' => $data['session_id'] ?? null,
        ];
    }
}
