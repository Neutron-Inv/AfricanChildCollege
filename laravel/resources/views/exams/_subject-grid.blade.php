{{-- Students x one subject. Needs: $term, $class, $subject, $roster, $scores, $registered, $bands, $view --}}
@php
    $fmt = fn ($v) => $v === null ? '' : (string) (int) round((float) $v);
    $elective = $subject && $subject->kind === \App\Services\AcademicsService::KIND_ELECTIVE;
    $limits = $limits ?? app(\App\Services\ExamsService::class)->limitsFor($class ?? null);
    $columns = \App\Services\ExamsService::markColumns($limits);
@endphp
@if (! $subject)
    <div class="card text-sm text-gray-500">This class has no subjects yet. Add them in Academics.</div>
@else
    <form method="POST" action="{{ route('exams.scores.store') }}" class="card space-y-4"
          x-data="{ bands: @js($bands->values()), grade(t) { if (t === null) return ''; t = Math.round(t); const b = this.bands.find(b => t >= b.min && t <= b.max); return b ? b.letter : ''; } }">
        @csrf
        <input type="hidden" name="term_id" value="{{ $term->id }}">
        <input type="hidden" name="view" value="{{ $view }}">
        <input type="hidden" name="class" value="{{ $class->id }}">
        <input type="hidden" name="subject" value="{{ $subject->id }}">

        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-black/5 pb-4">
            <div>
                <h3 class="text-xl font-semibold">{{ $subject->subject?->name }}</h3>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $className($class) }} · {{ $term->session?->name }} · {{ $term->name }}
                    · {{ $roster->count() }} {{ \Illuminate\Support\Str::plural('student', $roster->count()) }}
                    · {{ $subject->teacher?->full_name ?: 'No teacher assigned' }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $elective ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $elective ? 'Elective' : 'Compulsory' }}
                </span>
                <button class="btn-primary">Save scores</button>
            </div>
        </header>
        <p class="text-xs text-gray-500">
            @if ($elective)
                Elective. Only students registered for this subject are listed.
            @else
                Compulsory. Every active student in the class is listed.
            @endif
            Whole numbers only.
            @if ($limits['name']) {{ $limits['name'] }}. @endif
            @foreach ($columns as [$key, $col, $max, $label])
                {{ $label }} max {{ $max }}{{ $loop->last ? '' : ',' }}
            @endforeach
            , total max {{ $limits['total'] }}.
            Leave a row blank to skip that student. Select a student's name to see their details.
        </p>

        @if ($roster->isEmpty())
            <p class="text-sm text-gray-500">No students are enrolled in this class for this term.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-2 font-medium">Student</th>
                            @foreach ($columns as [$key, $col, $max, $label])
                                <th class="px-2 py-2 text-right font-medium">{{ $label }} <span class="font-normal normal-case text-gray-400">/{{ $max }}</span></th>
                            @endforeach
                            <th class="px-2 py-2 text-center font-medium">Absent</th>
                            <th class="px-2 py-2 text-right font-medium">Total</th>
                            <th class="px-4 py-2 text-center font-medium">Grade</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($roster as $e)
                            @php
                                $s = $scores->get($e->id);
                                $key = "scores.{$e->id}.{$subject->id}";
                                $v = fn ($f, $col) => old("$key.$f", $fmt($s?->{$col}));
                                $total = $s ? app(\App\Services\ExamsService::class)->totalOf($s) : null;
                                $grade = app(\App\Services\ExamsService::class)->gradeFor($total, $bands);
                                $name = "scores[{$e->id}][{$subject->id}]";
                            @endphp
                            <tr x-data="{
                                    @foreach ($columns as [$field, $col, $max, $label])
                                        {{ $field }}: @js((string) $v($field, $col)),
                                    @endforeach
                                    keys: @js(array_column($columns, 0)),
                                    absent: @js((bool) old("$key.absent", $s?->absent)),
                                    get total() { if (this.absent) return 0; const f = this.keys.map(k => this[k]); if (f.every(x => x === '' || x === null)) return null; return f.reduce((a, x) => a + (parseInt(x, 10) || 0), 0); }
                                 }">
                                <td class="px-4 py-2">
                                    @include('exams._student-name', ['enrolment' => $e])
                                    <div class="text-xs text-gray-500">
                                        {{ $e->student?->index_number }}
                                        @if ($view === 'marksheet')
                                            · <a href="{{ route('exams', ['view' => 'marksheet', 'term' => $term->id, 'class' => $class->id, 'student' => $e->id]) }}" class="font-medium hover:underline" style="color: var(--primary)">All subjects</a>
                                        @endif
                                        @if ($elective && ! in_array($e->id, $registered, true) && ! $s)
                                            <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] uppercase text-gray-500">elective not registered</span>
                                        @endif
                                    </div>
                                </td>
                                @foreach ($columns as [$f, $col, $max, $label])
                                    <td class="px-2 py-2">
                                        <input type="number" step="1" min="0" max="{{ $max }}" inputmode="numeric" pattern="[0-9]*"
                                               name="{{ $name }}[{{ $f }}]" x-model="{{ $f }}" :disabled="absent"
                                               value="{{ $v($f, $col) }}"
                                               aria-label="{{ $e->student?->full_name }} {{ strtoupper($f) }}"
                                               class="form-input !w-20 !py-1 text-right tabular-nums">
                                    </td>
                                @endforeach
                                <td class="px-2 py-2 text-center">
                                    <input type="checkbox" name="{{ $name }}[absent]" value="1" x-model="absent" @checked(old("$key.absent", $s?->absent))
                                           aria-label="{{ $e->student?->full_name }} absent">
                                </td>
                                <td class="px-2 py-2 text-right font-semibold tabular-nums" x-text="total === null ? '-' : total">{{ $total === null ? '-' : $fmt($total) }}</td>
                                <td class="px-2 py-2 text-center font-semibold" x-text="grade(total)">{{ $grade['letter'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-black/5 pt-4">
                <p class="text-sm text-gray-500">{{ $roster->count() }} {{ \Illuminate\Support\Str::plural('student', $roster->count()) }} on this sheet</p>
                <button class="btn-primary">Save scores</button>
            </div>
        @endif
    </form>
@endif
