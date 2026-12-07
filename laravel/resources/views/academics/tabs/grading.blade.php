@php
    $bands = $scale?->bands ?? collect();
    $rows = old('bands', $bands->map(fn ($b) => [
        'min_score' => $b->min_score, 'max_score' => $b->max_score, 'letter' => $b->letter, 'remark' => $b->remark,
    ])->values()->all());
@endphp

@if (! $scale)
    <div class="card text-sm text-gray-500">No default grading scale has been set up for this school.</div>
@else
    <div class="card max-w-3xl">
        <h3 class="text-base font-semibold">{{ $scale->name }} grading scale</h3>
        <p class="mb-4 text-xs text-gray-500">Scores outside every band receive no grade. Bands cannot overlap.</p>

        @if ($canEditGrading)
            <form method="POST" action="{{ route('academics.grading.update') }}"
                  x-data="{ rows: @js($rows) }" class="space-y-3">
                @csrf @method('PUT')

                <div class="hidden grid-cols-12 gap-2 text-xs font-medium uppercase tracking-wide text-gray-500 sm:grid">
                    <span class="col-span-2">Min</span><span class="col-span-2">Max</span>
                    <span class="col-span-2">Letter</span><span class="col-span-5">Remark</span>
                </div>

                <template x-for="(row, i) in rows" :key="i">
                    <div class="grid grid-cols-12 items-center gap-2">
                        <input type="number" min="0" max="100" :name="`bands[${i}][min_score]`" x-model="row.min_score" class="form-input col-span-3 sm:col-span-2" aria-label="Minimum score" required>
                        <input type="number" min="0" max="100" :name="`bands[${i}][max_score]`" x-model="row.max_score" class="form-input col-span-3 sm:col-span-2" aria-label="Maximum score" required>
                        <input maxlength="4" :name="`bands[${i}][letter]`" x-model="row.letter" class="form-input col-span-3 sm:col-span-2" aria-label="Letter" required>
                        <input maxlength="40" :name="`bands[${i}][remark]`" x-model="row.remark" class="form-input col-span-9 sm:col-span-5" aria-label="Remark" required>
                        <button type="button" @click="rows.splice(i, 1)" class="col-span-3 inline-flex h-8 w-8 items-center justify-center justify-self-start rounded-md text-red-700 hover:bg-red-50 disabled:opacity-40 sm:col-span-1" :disabled="rows.length === 1" aria-label="Remove band" title="Remove band">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </template>

                <div class="flex items-center gap-3 pt-2">
                    <button type="button" class="btn-secondary" @click="rows.push({ min_score: '', max_score: '', letter: '', remark: '' })">Add band</button>
                    <button class="btn-primary" onclick="return confirm('Replace all grading bands? New scores will be graded with this scale.')">Save bands</button>
                </div>
            </form>
        @else
            <table class="w-full text-left text-sm">
                <thead class="border-b border-black/10 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="py-2 pr-3 font-medium">Score range</th>
                        <th class="py-2 pr-3 font-medium">Letter</th>
                        <th class="py-2 font-medium">Remark</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @foreach ($bands as $b)
                        <tr>
                            <td class="py-2 pr-3">{{ $b->min_score }} – {{ $b->max_score }}</td>
                            <td class="py-2 pr-3 font-semibold">{{ $b->letter }}</td>
                            <td class="py-2 text-gray-600">{{ $b->remark }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="mt-3 text-xs text-gray-500">Only administrators can change the grading scale.</p>
        @endif
    </div>
@endif

<div class="card mt-5 max-w-3xl">
    <h3 class="text-base font-semibold">Marking schemes</h3>
    <p class="mt-1 text-sm text-gray-500">Set the highest mark for each CA and the exam. Leave CA4 at 0 to keep three CAs. A number above 0 adds a fourth CA for the classes you check in this session. A class in another session is unchanged unless that session’s own class is checked here. Classes with no scheme keep CA 10, CA 10, CA 10 and exam 70. Saved scores stay as they are until a CA4 mark is entered. The marks together still cannot pass 100.</p>

    @if ($sessions->isNotEmpty())
        <form method="GET" action="{{ route('academics') }}" class="mt-4 max-w-xs">
            <input type="hidden" name="tab" value="grading">
            <label for="scheme-session" class="text-xs font-medium text-gray-500">Session</label>
            <select id="scheme-session" name="session" class="form-input mt-1" onchange="this.form.submit()">
                @foreach ($sessions as $s)
                    <option value="{{ $s->id }}" @selected($selectedSession && $s->id === $selectedSession->id)>{{ $s->name }}@if ($s->is_current) · current @endif</option>
                @endforeach
            </select>
        </form>
    @endif

    @php
        $schemeOf = [];
        foreach ($schemes as $existing) {
            foreach ($existing->classes as $linked) {
                $schemeOf[$linked->id] = $existing;
            }
        }
    @endphp

    <div class="mt-5 space-y-4">
        @forelse ($schemes as $scheme)
            @php $checked = $scheme->classes->pluck('id')->all(); @endphp
            <form method="POST" action="{{ route('academics.marking-schemes.update', $scheme) }}" class="rounded-md border border-black/10 p-4">
                @csrf @method('PUT')
                <input type="hidden" name="session_id" value="{{ $selectedSession?->id }}">
                <div class="grid gap-3 sm:grid-cols-6">
                    <div class="sm:col-span-6">
                        <label class="text-xs font-medium text-gray-500" for="scheme-name-{{ $scheme->id }}">Name</label>
                        <input id="scheme-name-{{ $scheme->id }}" name="name" value="{{ $scheme->name }}" maxlength="80" class="form-input mt-1" @disabled(! $canEditGrading) required>
                    </div>
                    @foreach (['ca1_max' => 'CA1', 'ca2_max' => 'CA2', 'ca3_max' => 'CA3', 'ca4_max' => 'CA4', 'exam_max' => 'Exam'] as $field => $label)
                        <div>
                            <label class="text-xs font-medium text-gray-500" for="{{ $field }}-{{ $scheme->id }}">{{ $label }}</label>
                            <input id="{{ $field }}-{{ $scheme->id }}" type="number" min="0" max="100" name="{{ $field }}" value="{{ $scheme->{$field} }}" class="form-input mt-1" @disabled(! $canEditGrading) required>
                        </div>
                    @endforeach
                </div>
                @if ($schemeClasses->isEmpty())
                    <p class="mt-3 text-xs text-gray-500">No classes in this session yet.</p>
                @else
                    <fieldset class="mt-3">
                        <legend class="text-xs font-medium text-gray-500">Classes</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach ($schemeClasses as $class)
                                @php $other = $schemeOf[$class->id] ?? null; @endphp
                                <label class="flex items-start gap-2 text-sm">
                                    <input type="checkbox" name="classes[]" value="{{ $class->id }}" class="mt-0.5 rounded border-gray-300" @checked(in_array($class->id, $checked, true)) @disabled(! $canEditGrading)>
                                    <span>
                                        {{ $class->display_name }}
                                        @if ($other && $other->id !== $scheme->id)
                                            <span class="block text-xs text-gray-500">Moves from {{ $other->name }}</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
                @if ($canEditGrading)
                    <div class="mt-4 flex items-center gap-3">
                        <button class="btn-primary">Save scheme</button>
                        <button type="submit" form="delete-scheme-{{ $scheme->id }}" class="text-sm font-medium text-red-700 hover:underline" onclick="return confirm('Delete this marking scheme? Its classes go back to CA 10 and exam 70.')">Delete</button>
                    </div>
                @endif
            </form>
            @if ($canEditGrading)
                <form id="delete-scheme-{{ $scheme->id }}" method="POST" action="{{ route('academics.marking-schemes.destroy', $scheme) }}" class="hidden">
                    @csrf @method('DELETE')
                    <input type="hidden" name="session_id" value="{{ $selectedSession?->id }}">
                </form>
            @endif
        @empty
            <p class="text-sm text-gray-500">No marking schemes yet. Classes use CA 10, CA 10, CA 10 and exam 70.</p>
        @endforelse
    </div>

    @if ($canEditGrading)
        <form method="POST" action="{{ route('academics.marking-schemes.store') }}" class="mt-6 border-t border-black/5 pt-5">
            @csrf
            <input type="hidden" name="session_id" value="{{ $selectedSession?->id }}">
            <h4 class="text-sm font-semibold">Add a marking scheme</h4>
            <div class="mt-3 grid gap-3 sm:grid-cols-6">
                <div class="sm:col-span-6">
                    <label class="text-xs font-medium text-gray-500" for="new-scheme-name">Name</label>
                    <input id="new-scheme-name" name="name" value="{{ old('name') }}" maxlength="80" class="form-input mt-1" placeholder="e.g. Junior classes" required>
                </div>
                @foreach (['ca1_max' => 'CA1', 'ca2_max' => 'CA2', 'ca3_max' => 'CA3', 'ca4_max' => 'CA4', 'exam_max' => 'Exam'] as $field => $label)
                    <div>
                        <label class="text-xs font-medium text-gray-500" for="new-{{ $field }}">{{ $label }}</label>
                        <input id="new-{{ $field }}" type="number" min="0" max="100" name="{{ $field }}" value="{{ old($field, $field === 'exam_max' ? 70 : ($field === 'ca4_max' ? 0 : 10)) }}" class="form-input mt-1" required>
                    </div>
                @endforeach
            </div>
            @if ($schemeClasses->isNotEmpty())
                <fieldset class="mt-3">
                    <legend class="text-xs font-medium text-gray-500">Classes</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($schemeClasses as $class)
                            @php $other = $schemeOf[$class->id] ?? null; @endphp
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" name="classes[]" value="{{ $class->id }}" class="mt-0.5 rounded border-gray-300">
                                <span>
                                    {{ $class->display_name }}
                                    @if ($other)
                                        <span class="block text-xs text-gray-500">Moves from {{ $other->name }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <button class="btn-primary mt-4">Add scheme</button>
        </form>
    @endif
</div>
