<?php

namespace App\Http\Controllers\Client;

use App\Support\LiveTableSearch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Animal;
use App\Models\Customer;
use App\Models\CustomerStatement;
use App\Models\AnimalType;
use App\Models\Club;
use App\Models\NoteDetail;
use App\Services\CustomerStatementGenerator;
use App\Services\InventoryService;
use App\Services\TenantOnboardingService;
use App\Services\CustomerPortalAccessService;
use App\Services\MicrochipImageOptimizer;
use App\Services\MicrochipLetterPdfService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

use Exception;

class AnimalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    $tenantId = auth()->user()->tenant_id;
    $allowedPerPage = [15, 30, 50, 100];
    $requestedPerPage = $request->integer('per_page', 15);
    $perPage = in_array($requestedPerPage, $allowedPerPage, true)
        ? $requestedPerPage
        : 15;

    $tenantAnimals = Animal::query()->where('tenant_id', $tenantId);
    $totalAnimals = (clone $tenantAnimals)->count();
    $inactiveAnimals = (clone $tenantAnimals)->where('status', 'inactive')->count();

    // 1. Cargamos relaciones reales del modelo: customer y animalType
    $animals = Animal::with(['customer', 'animalType', 'club'])
        ->where('tenant_id', $tenantId)
        ->when($request->filled('q'), function ($query) use ($request) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%") // Usamos color o microchip de tu fillable
                  ->orWhere('microchip', 'like', "%{$search}%")
                  // Búsqueda por el nombre del tipo de animal (Especie)
                  ->orWhereHas('animalType', function ($typeQuery) use ($search) {
                      $typeQuery->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('club', function ($clubQuery) use ($search) {
                      $clubQuery->where('name', 'like', "%{$search}%");
                  })
                  // Búsqueda por el nombre del dueño
                  ->orWhereHas('customer', function ($customerQuery) use ($search) {
                      $customerQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        })
        ->latest()
        ->paginate($perPage)
        ->withQueryString();

    // 2. Clientes activos para el modal
    $customers = Customer::where('tenant_id', $tenantId)
        ->where('status', 'active')
        ->get();

    // 3. NUEVO: Cargamos los tipos de animales configurados y activos por el veterinario
    $animalTypes = \App\Models\AnimalType::where('tenant_id', $tenantId)
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    $clubs = Club::where('tenant_id', $tenantId)
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return LiveTableSearch::respond($request, view('client.animals.index', compact(
        'animals',
        'customers',
        'animalTypes',
        'clubs',
        'totalAnimals',
        'inactiveAnimals',
        'perPage'
    )));
}

    public function toggleStatus(Animal $animal)
    {
        if ($animal->tenant_id !== auth()->user()->tenant_id) {
            abort(403);
        }

        $animal->update([
            'status' => $animal->status === 'active' ? 'inactive' : 'active'
        ]);

        if ($animal->status === 'active') {
            app(TenantOnboardingService::class)->reconcileSafely(auth()->user()->tenant);
        }

        return back()->with('success', 'El estatus de la mascota ha sido actualizado.');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
  public function store(Request $request)
{
    // dd($request->all());
    $tenantId = auth()->user()->tenant_id;

    // 1. Validamos usando los campos EXACTOS de tu modelo Animal
    $data = $request->validate([
        'customer_id'    => [
            'required',
            Rule::exists('customers', 'id')->where(fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')),
        ],
        'club_id' => [
            'nullable',
            Rule::exists('clubs', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
        ],
        'animal_type_id' => [
            'required',
            Rule::exists('animal_types', 'id')->where(fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)),
        ],
        'name'           => ['required', 'string', 'max:255'],
        'sex'            => ['required', 'in:male,female,unknown'], // Campos de tu fillable
        'birthdate'      => ['nullable', 'date'],          // Sin guion bajo_
        'color'          => ['nullable', 'string', 'max:100'],
        'weight'         => ['nullable', 'numeric', 'between:0,999.99'],
        'microchip'      => ['nullable', 'string', 'regex:/^\d{15}$/'],
        'notes'          => ['nullable', 'string'],
        'allergies'      => ['nullable', 'string'],
    ], [
        'microchip.regex' => 'El microchip debe contener exactamente 15 digitos numericos.',
    ]);

    // 2. Inyectamos los datos obligatorios del sistema
    $data['tenant_id'] = $tenantId;
    $data['status']    = 'active'; 

    try {
    $animal = Animal::create($data);

    app(TenantOnboardingService::class)->reconcileSafely(auth()->user()->tenant);

    // Si viene desde el perfil de un cliente, regresamos a él
    if ($request->filled('redirect_to')) {
        return redirect()
            ->to($request->redirect_to)
            ->with('success', 'Paciente registrado con éxito!');
    }

    return redirect()
        ->route('client.animals.index')
        ->with('success', '¡Excelente! El paciente ha sido registrado con éxito.');
        
} catch (\Exception $e) {
    return redirect()
        ->back()
        ->withInput()
        ->with('error', 'Hubo un problema al guardar el paciente: ' . $e->getMessage());
}
}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Animal $animal)
    {
        $tenantId = auth()->user()->tenant_id;
        $tenant = auth()->user()->tenant;

        abort_unless($animal->tenant_id === $tenantId, 404);

        $animal->load([
            'customer',
            'animalType',
            'club',
            'shares.sharedWithTenant',
            'vaccinationLetters' => fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->orderBy('created_at')
                ->orderBy('id'),
            'videos' => fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->latest('video_date')
                ->latest('id'),
            'radiologyStudies' => fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->with(['images' => fn ($imageQuery) => $imageQuery->latest('id')])
                ->latest('study_date')
                ->latest('id'),
            'ultrasoundStudies' => fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->with(['images' => fn ($imageQuery) => $imageQuery->latest('id')])
                ->latest('study_date')
                ->latest('id'),
            'reports' => fn ($query) => $query
                ->where('tenant_id', $tenantId)
                ->with(['author', 'images'])
                ->latest('report_date')
                ->latest('id'),
        ]);

        $customers = Customer::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $animalTypes = AnimalType::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $clubs = Club::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $allowedServicePerPage = [10, 15, 30, 50, 100];
        $requestedServicePerPage = $request->integer('services_per_page', 15);
        $servicePerPage = in_array($requestedServicePerPage, $allowedServicePerPage, true)
            ? $requestedServicePerPage
            : 15;

        try {
            $serviceMonth = Carbon::createFromFormat('Y-m', $request->input('service_month', now()->format('Y-m')))->startOfMonth();
        } catch (Exception $exception) {
            $serviceMonth = now()->startOfMonth();
        }

        $serviceSearch = trim((string) $request->input('services_q', ''));
        $usesMonthlyCutoffBilling = (bool) $tenant?->usesMonthlyCutoffBilling();

        $serviceHistory = NoteDetail::query()
            ->where('note_details.tenant_id', $tenantId)
            ->where('note_details.animal_id', $animal->id)
            ->join('notes', 'notes.id', '=', 'note_details.note_id')
            ->whereNull('notes.deleted_at')
            ->whereBetween('notes.date_at', [
                $serviceMonth->copy()->startOfMonth(),
                $serviceMonth->copy()->endOfMonth(),
            ])
            ->with(['note.customer', 'catalogItem'])
            ->when($serviceSearch !== '', function ($query) use ($serviceSearch) {
                $query->where(function ($searchQuery) use ($serviceSearch) {
                    $searchQuery
                        ->where('notes.folio', 'like', "%{$serviceSearch}%")
                        ->orWhereHas('catalogItem', function ($catalogQuery) use ($serviceSearch) {
                            $catalogQuery->where('name', 'like', "%{$serviceSearch}%");
                        });
                });
            })
            ->select('note_details.*')
            ->orderByDesc('notes.date_at')
            ->orderByDesc('note_details.id')
            ->paginate($servicePerPage, ['*'], 'services_page')
            ->withQueryString();

        if ($request->header('X-Row-Removal-Fragment') === '1') {
            return response()->view('client.animals.partials.service-history-table', compact(
                'animal', 'serviceHistory', 'usesMonthlyCutoffBilling'
            ))->header('Cache-Control', 'private, no-store');
        }

        $portalUserIds = $animal->customer?->portalAccesses()
            ->where('status', 'active')
            ->pluck('user_id') ?? collect();
        $hasActivePortalAccess = $portalUserIds->isNotEmpty();
        $isVisibleInPortal = $hasActivePortalAccess && $animal->finalUserPatientAssignments()
            ->whereIn('user_id', $portalUserIds)
            ->whereNull('revoked_at')
            ->exists();

        return view('client.animals.edit', compact(
            'animal',
            'customers',
            'animalTypes',
            'clubs',
            'serviceHistory',
            'serviceSearch',
            'serviceMonth',
            'servicePerPage',
            'allowedServicePerPage',
            'usesMonthlyCutoffBilling',
            'hasActivePortalAccess',
            'isVisibleInPortal'
        ));
    }

    public function destroyServiceDetail(Animal $animal, NoteDetail $detail)
    {
        $tenant = auth()->user()->tenant;

        abort_unless($tenant?->usesMonthlyCutoffBilling(), 403);
        abort_unless($animal->tenant_id === $tenant->id, 404);
        abort_unless($detail->tenant_id === $tenant->id && $detail->animal_id === $animal->id, 404);

        $detail->load(['note.details', 'catalogItem.inventory']);
        $note = $detail->note;

        DB::transaction(function () use ($tenant, $detail, $note) {
            $catalogItem = $detail->catalogItem;

            if ($catalogItem?->has_inventory && $catalogItem->inventory) {
                app(InventoryService::class)->recordMovement(
                    $tenant,
                    $catalogItem->inventory,
                    'return',
                    (float) $detail->quantity,
                    $note,
                    auth()->id(),
                    'Reversion de servicio monthly',
                    "Reversion por eliminacion de renglon en nota {$note->folio}.",
                    "monthly-detail-delete:{$detail->id}"
                );
            }

            $detail->delete();

            $note->update([
                'total' => (float) $note->details()
                    ->where('tenant_id', $tenant->id)
                    ->sum('subtotal'),
            ]);
        });

        $recalculationFailed = false;
        if ($note?->date_at && $note?->customer_id) {
            $generator = app(CustomerStatementGenerator::class);

            CustomerStatement::query()
                ->where('tenant_id', $tenant->id)
                ->where('customer_id', $note->customer_id)
                ->whereDate('period_start', '<=', $note->date_at->toDateString())
                ->whereDate('period_end', '>=', $note->date_at->toDateString())
                ->get()
                ->each(function (CustomerStatement $statement) use ($generator, $note, &$recalculationFailed) {
                    try {
                        $generator->generateStoredForRange(
                            $note->customer,
                            $statement->period_start->copy()->startOfDay(),
                            $statement->period_end->copy()->endOfDay()
                        );
                    } catch (\Throwable $exception) {
                        report($exception);
                        $recalculationFailed = true;
                    }
                });
        }

        $warning = $recalculationFailed
            ? 'El servicio se eliminó. No se pudieron actualizar todos los cortes. Revisa las cuentas del cliente.'
            : null;

        if (request()->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'message' => 'Servicio eliminado del historial.',
                'warning' => $warning,
            ]);
        }

        if ($warning) {
            return back()->with('error', $warning);
        }

        return back()->with('success', 'Servicio eliminado del historial correctamente.');
    }

    public function togglePortalVisibility(Animal $animal, CustomerPortalAccessService $portalAccessService)
    {
        abort_unless($animal->tenant_id === auth()->user()->tenant_id, 404);

        try {
            $isVisible = $portalAccessService->toggleAnimalVisibility($animal, auth()->user());

            return redirect()
                ->route('client.animals.edit', $animal)
                ->with('success', $isVisible
                    ? 'El paciente ahora es visible en la app del cliente.'
                    : 'El paciente se oculto de la app del cliente.')
                ->with('animalTab', 'datos');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('client.animals.edit', $animal)
                ->with('error', $exception->getMessage())
                ->with('animalTab', 'datos');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        Animal $animal,
        MicrochipImageOptimizer $imageOptimizer,
        MicrochipLetterPdfService $microchipPdfService
    )
    {
        $tenantId = auth()->user()->tenant_id;

        abort_unless($animal->tenant_id === $tenantId, 404);

        $data = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'club_id' => [
                'nullable',
                Rule::exists('clubs', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'animal_type_id' => [
                'required',
                Rule::exists('animal_types', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sex' => ['required', 'in:male,female,unknown'],
            'birthdate' => ['nullable', 'date'],
            'color' => ['nullable', 'string', 'max:100'],
            'weight' => ['nullable', 'numeric', 'between:0,999.99'],
            'microchip' => ['nullable', 'string', 'regex:/^\d{15}$/'],
            'microchip_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
            'status' => ['required', 'in:active,inactive,deceased,transferred'],
            'notes' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
        ], [
            'microchip.regex' => 'El microchip debe contener exactamente 15 digitos numericos.',
        ]);

        $newImagePath = null;

        try {
            $oldImagePath = null;

            if ($request->hasFile('microchip_image')) {
                $path = "tenants/{$tenantId}/animals/{$animal->id}/microchip/".Str::uuid().'.webp';
                $contents = $imageOptimizer->optimize($request->file('microchip_image'));
                Storage::disk('r2')->put($path, $contents, ['mimetype' => 'image/webp']);

                $newImagePath = $path;
                $oldImagePath = $animal->microchip_image_path;
                $data['microchip_image_path'] = $path;
                $data['microchip_print_token'] = $animal->microchip_print_token ?: (string) Str::uuid();
                $data['microchip_issued_by'] = auth()->id();
            } elseif ($animal->microchip_image_path && ! $animal->microchip_issued_by) {
                $data['microchip_issued_by'] = auth()->id();
            }

            unset($data['microchip_image']);

            $animal->update($data);

            if ($oldImagePath) {
                try {
                    Storage::disk('r2')->delete($oldImagePath);
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }

            $microchipDocumentFields = [
                'name', 'customer_id', 'animal_type_id', 'birthdate', 'color', 'sex',
                'microchip', 'microchip_image_path', 'microchip_issued_by',
            ];
            if ($animal->microchip_image_path
                && (! $animal->microchip_pdf_path || $animal->wasChanged($microchipDocumentFields))) {
                $microchipPdfService->finalize($animal);
            }

            if ($animal->status === 'active') {
                app(TenantOnboardingService::class)->reconcileSafely(auth()->user()->tenant);
            }

            return redirect()
                ->route('client.animals.edit', $animal)
                ->with('success', 'Paciente actualizado correctamente.');
        } catch (Exception $e) {
            if ($newImagePath && $animal->microchip_image_path !== $newImagePath) {
                try {
                    Storage::disk('r2')->delete($newImagePath);
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Hubo un problema al actualizar la mascota: ' . $e->getMessage());
        }
    }

    public function destroyMicrochipImage(Animal $animal)
    {
        abort_unless($animal->tenant_id === auth()->user()->tenant_id, 404);

        if ($animal->microchip_image_path) {
            Storage::disk('r2')->delete($animal->microchip_image_path);
            if ($animal->microchip_pdf_path) {
                Storage::disk($animal->microchip_pdf_disk ?: 'r2')->delete($animal->microchip_pdf_path);
            }
            $animal->update([
                'microchip_image_path' => null,
                'microchip_print_token' => null,
                'microchip_issued_by' => null,
                'microchip_pdf_disk' => null,
                'microchip_pdf_path' => null,
                'microchip_finalized_at' => null,
            ]);
        }

        return redirect()
            ->route('client.animals.edit', $animal)
            ->with('success', 'La foto del microchip fue eliminada.')
            ->with('animalTab', 'datos');
    }

    public function showMicrochipImage(Animal $animal)
    {
        abort_unless($animal->tenant_id === auth()->user()->tenant_id, 404);
        abort_unless($animal->microchip_image_path, 404);
        abort_unless(Storage::disk('r2')->exists($animal->microchip_image_path), 404);

        return redirect()->away(
            Storage::disk('r2')->temporaryUrl($animal->microchip_image_path, now()->addMinutes(30))
        );
    }

    public function publicMicrochipLetter(string $token, MicrochipLetterPdfService $pdfService)
    {
        $animal = Animal::query()
            ->where('microchip_print_token', $token)
            ->whereNotNull('microchip_image_path')
            ->firstOrFail();

        return redirect()->away($pdfService->temporaryUrl($animal));
    }

    public function microchipLetter(Animal $animal, MicrochipLetterPdfService $pdfService)
    {
        abort_unless($animal->tenant_id === auth()->user()->tenant_id, 404);
        abort_unless($animal->microchip_image_path, 404);

        return redirect()->away($pdfService->temporaryUrl($animal));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
