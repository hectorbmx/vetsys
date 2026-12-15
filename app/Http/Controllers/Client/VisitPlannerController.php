<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\PlannedVisitResource;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\PlannedVisit;
use App\Services\VisitGoogleCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VisitPlannerController extends Controller
{
    public function index(Request $request, VisitGoogleCalendar $calendar)
    {
        $today = $this->today($request);
        $date = $this->selectedDate($request);
        $view = match ($request->query('vista')) {
            'dia' => 'dia',
            'mes' => 'mes',
            default => 'semana',
        };
        $dayView = $view === 'dia';
        $monthView = $view === 'mes';
        $start = match ($view) {
            'dia' => $date,
            'mes' => $date->startOfMonth(),
            default => $date->startOfWeek(CarbonImmutable::MONDAY),
        };
        $end = match ($view) {
            'dia' => $date,
            'mes' => $start->endOfMonth(),
            default => $start->addDays(6),
        };
        $previous = $monthView ? $start->subMonth() : $start->subDays($dayView ? 1 : 7);
        $next = $monthView ? $start->addMonth() : $start->addDays($dayView ? 1 : 7);

        $visitsByDate = $this->visits($request)
            ->with(['customer', 'animals'])
            // ->withCount(['tasks', 'tasks as completed_tasks_count' => fn ($tasks) => $tasks->whereNotNull('completed_at')])
            ->whereBetween('visit_date', [$start->toDateString(), $end->toDateString()])
            ->orderByRaw('cancelled_at IS NOT NULL, visit_time IS NULL')
            ->orderBy('visit_time')
            ->orderByRaw('day_position IS NULL')
            ->orderBy('day_position')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (PlannedVisit $visit) => $visit->visit_date->toDateString());

        if ($request->routeIs('api.v1.visit-planner.*')) {
            return PlannedVisitResource::collection($visitsByDate->flatten(1))
                ->additional(['meta' => [
                    'view' => $view,
                    'date' => $date->toDateString(),
                    'today' => $today->toDateString(),
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'previous' => $previous->toDateString(),
                    'next' => $next->toDateString(),
                    'timezone' => $today->getTimezone()->getName(),
                ]]);
        }

        $configured = $calendar->configured();
        $actor = $request->user();
        $connection = $configured ? $calendar->connection($actor) : null;
        $calendarStatus = [];
        if ($connection?->refresh_token) {
            $timezone = $calendar->timezone($actor);
            foreach ($visitsByDate->flatten(1) as $visit) {
                if ((int) $visit->created_by === (int) $actor->id && (! $visit->cancelled_at || $visit->google_calendar_hash)) {
                    $calendarStatus[$visit->id] = $visit->google_calendar_hash === $calendar->fingerprint($connection, $visit, $timezone)
                        ? 'Sincronizada'
                        : 'Pendiente de sincronizar';
                }
            }
        }

        return view('client.visit-planner.index', compact(
            'visitsByDate', 'today', 'date', 'view', 'dayView', 'monthView', 'start', 'end', 'previous', 'next', 'configured', 'connection', 'calendarStatus'
        ));
    }

    public function create(Request $request)
    {
        return $this->form($request, new PlannedVisit([
            'visit_date' => $this->selectedDate($request)->toDateString(),
        ]));
    }

    public function show(Request $request, int $visit): PlannedVisitResource
    {
        return new PlannedVisitResource($this->visits($request)
            ->with(['customer', 'animals'])->findOrFail($visit));
    }

    public function edit(Request $request, int $visit)
    {
        $visit = $this->visits($request)->findOrFail($visit);
        abort_if($visit->cancelled_at, 404);

        return $this->form($request, $visit);
    }

    public function customerAnimals(Request $request, int $customer)
    {
        $customer = $this->customers($request)->findOrFail($customer);

        return response()->json($customer->animals()
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name')
            ->get(['id', 'name']));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $visit = DB::transaction(function () use ($request, $data) {
            $visit = new PlannedVisit($data);
            $visit->tenant_id = $request->user()->tenant_id;
            $visit->created_by = $request->user()->id;
            $visit->save();
            $visit->animals()->sync($data['animal_ids'] ?? []);

            return $visit;
        });

        if ($request->routeIs('api.v1.visit-planner.*')) {
            return (new PlannedVisitResource($visit->load(['customer', 'animals'])))
                ->response()->setStatusCode(201);
        }

        return redirect()->route('client.visit-planner.index', ['fecha' => $data['visit_date']])
            ->with('success', 'Visita registrada.');
    }

    public function update(Request $request, int $visit)
    {
        $record = DB::transaction(function () use ($request, $visit) {
            $record = $this->visits($request)->lockForUpdate()->findOrFail($visit);
            abort_if($record->cancelled_at, 404);
            $data = $this->validated($request);
            $record->fill($data);
            if ($record->isDirty('customer_id') && $record->tasks()->exists()) {
                throw ValidationException::withMessages(['customer_id' => 'La visita ya tiene tareas y debe conservar su cliente.']);
            }
            if ($record->tasks()->whereNotNull('animal_id')->whereNotIn('animal_id', $data['animal_ids'] ?? [])->exists()) {
                throw ValidationException::withMessages(['animal_ids' => 'Conserva los caballos que ya tienen tareas en esta visita.']);
            }
            if ($record->isDirty(['visit_date', 'visit_time'])) {
                $record->day_position = null;
            }
            $record->save();
            $record->animals()->sync($data['animal_ids'] ?? []);

            return $record;
        });

        if ($request->routeIs('api.v1.visit-planner.*')) {
            return new PlannedVisitResource($record->load(['customer', 'animals']));
        }

        return redirect()->route('client.visit-planner.index', ['fecha' => $record->visit_date->toDateString()])
            ->with('success', 'Visita actualizada.');
    }

    public function cancel(Request $request, int $visit)
    {
        $record = $this->visits($request)->findOrFail($visit);
        $this->visits($request)->whereKey($record->id)->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);

        if ($request->routeIs('api.v1.visit-planner.*')) {
            return response()->noContent();
        }

        return redirect()->route('client.visit-planner.index', ['fecha' => $record->visit_date->toDateString()])
            ->with('success', 'Visita cancelada.');
    }

    public function reorder(Request $request, int $visit)
    {
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        $date = $this->visits($request)->whereNull('visit_time')->whereNull('cancelled_at')
            ->findOrFail($visit)->visit_date->toDateString();

        DB::transaction(function () use ($request, $date, $visit, $data) {
            $visits = $this->visits($request)->where('visit_date', $date)
                ->whereNull('visit_time')->whereNull('cancelled_at')
                ->orderBy('id')->lockForUpdate()->get()
                ->sortBy(fn (PlannedVisit $record) => $record->day_position ?? PHP_INT_MAX)->values();

            $index = $visits->search(fn (PlannedVisit $record) => $record->id === $visit);
            abort_if($index === false, 404);
            $neighbor = $index + ($data['direction'] === 'up' ? -1 : 1);

            if (! $visits->has($neighbor)) {
                return;
            }

            [$visits[$index], $visits[$neighbor]] = [$visits[$neighbor], $visits[$index]];
            foreach ($visits as $position => $record) {
                $record->day_position = $position + 1;
                $record->save();
            }
        }, 3);

        if ($request->routeIs('api.v1.visit-planner.*')) {
            return response()->noContent();
        }

        return redirect()->route('client.visit-planner.index', ['vista' => 'dia', 'fecha' => $date]);
    }

    public function tasks(Request $request, int $visit)
    {
        $visit = $this->visits($request)->with(['customer', 'animals', 'tasks.animal'])->findOrFail($visit);

        return view('client.visit-planner.tasks', compact('visit'));
    }

    public function storeTask(Request $request, int $visit)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'animal_id' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($request, $visit, $data) {
            $record = $this->activeVisitForUpdate($request, $visit);
            if (isset($data['animal_id']) && ! $record->animals()->whereKey($data['animal_id'])->exists()) {
                throw ValidationException::withMessages(['animal_id' => 'Selecciona un caballo de esta visita.']);
            }
            $record->tasks()->create($data);
        });

        return redirect()->route('client.visit-planner.tasks', $visit)->with('success', 'Tarea agregada.');
    }

    public function updateTask(Request $request, int $visit, int $task)
    {
        $data = $request->validate(['completed' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $visit, $task, $data) {
            $record = $this->activeVisitForUpdate($request, $visit)->tasks()->findOrFail($task);
            $record->completed_at = $data['completed'] ? ($record->completed_at ?? now()) : null;
            $record->save();
        });

        return redirect()->route('client.visit-planner.tasks', $visit);
    }

    public function rescheduleTasks(Request $request, int $visit)
    {
        $data = $request->validate(['new_date' => ['required', 'date_format:Y-m-d']]);

        $newVisit = DB::transaction(function () use ($request, $visit, $data) {
            $original = $this->activeVisitForUpdate($request, $visit);
            $pending = $original->tasks()->whereNull('completed_at');

            if ($original->visit_date->toDateString() === $data['new_date'] || ! $pending->exists()) {
                throw ValidationException::withMessages(['new_date' => 'Elige otro día para las tareas pendientes.']);
            }

            if (! $original->tasks()->whereNotNull('completed_at')->exists()) {
                $original->visit_date = $data['new_date'];
                $original->visit_time = null;
                $original->day_position = null;
                $original->save();

                return $original;
            }

            $followUp = new PlannedVisit([
                'customer_id' => $original->customer_id,
                'visit_date' => $data['new_date'],
                'location' => $original->location,
            ]);
            $followUp->tenant_id = $original->tenant_id;
            $followUp->created_by = $original->created_by;
            $followUp->save();
            $followUp->animals()->sync($original->animals()->pluck('animals.id')->all());
            $pending->update(['planned_visit_id' => $followUp->id]);

            return $followUp;
        });

        return redirect()->route('client.visit-planner.tasks', $newVisit)->with('success', 'Tareas pendientes reprogramadas.');
    }

    private function activeVisitForUpdate(Request $request, int $visit): PlannedVisit
    {
        return $this->visits($request)->whereNull('cancelled_at')->lockForUpdate()->findOrFail($visit);
    }

    private function today(Request $request): CarbonImmutable
    {
        return CarbonImmutable::today($request->user()->tenant->appointmentSetting?->timezone ?: 'America/Mexico_City');
    }

    private function selectedDate(Request $request): CarbonImmutable
    {
        $data = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']]);
        $today = $this->today($request);

        return isset($data['fecha']) ? CarbonImmutable::parse($data['fecha'], $today->getTimezone()) : $today;
    }

    private function form(Request $request, PlannedVisit $visit)
    {
        $customerId = old('customer_id', $visit->customer_id);
        $selectedCustomer = filter_var($customerId, FILTER_VALIDATE_INT) !== false
            ? $this->customers($request)->find($customerId, ['id', 'name', 'last_name'])
            : null;
        $animalIds = $visit->exists ? $visit->animals()->pluck('animals.id')->all() : [];

        return view('client.visit-planner.form', compact('visit', 'selectedCustomer', 'animalIds'));
    }

    private function visits(Request $request)
    {
        return PlannedVisit::query()->where('tenant_id', $request->user()->tenant_id);
    }

    private function customers(Request $request)
    {
        return Customer::query()->where('tenant_id', $request->user()->tenant_id);
    }

    private function validated(Request $request): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'customer_id' => ['bail', 'required', 'integer', Rule::exists(Customer::class, 'id')
                ->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'visit_date' => ['required', 'date_format:Y-m-d'],
            'visit_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'animal_ids' => ['nullable', 'array', 'max:100'],
            'animal_ids.*' => ['bail', 'integer', 'distinct', Rule::exists(Animal::class, 'id')
                ->where('tenant_id', $tenantId)
                ->where('customer_id', is_numeric($request->input('customer_id')) ? (int) $request->input('customer_id') : 0)
                ->whereNull('deleted_at')],
        ]);
    }
}
