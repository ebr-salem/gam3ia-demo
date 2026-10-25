<?php

namespace App\Http\Controllers\Api;

use App\Enums\EligibilityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChildRequest;
use App\Http\Requests\StoreDeathCertificateRequest;
use App\Http\Requests\StoreFamilyRequest;
use App\Http\Requests\UpdateFamilyRequest;
use App\Http\Resources\ChildResource;
use App\Http\Resources\DeathCertificateResource;
use App\Http\Resources\FamilyResource;
use App\Models\Child;
use App\Models\Family;
use App\Services\ArabicDigits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FamilyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $query = Family::query()
            ->withCount([
                'children as children_total',
                'children as eligible_children_total' => fn ($builder) => $builder->where('status', EligibilityStatus::Eligible->value),
            ])
            ->withCount('deathCertificates');

        $search = trim((string) $request->input('search'));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('mother_name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', '%'.ArabicDigits::normalize($search).'%')
                    ->orWhere('phone', 'like', '%'.ArabicDigits::normalize($search).'%')
                    ->orWhere('guardian_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('program')) {
            $query->where('program', $request->input('program'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('family_condition')) {
            $query->where('family_condition', $request->input('family_condition'));
        }

        $sortField = match ($request->input('sort')) {
            'national_id' => 'national_id',
            'status' => 'status',
            'program' => 'program',
            'created_at' => 'created_at',
            default => 'mother_name',
        };

        $direction = strtolower((string) $request->input('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $query->orderBy($sortField, $direction);

        return FamilyResource::collection($query->paginate($perPage));
    }

    public function store(StoreFamilyRequest $request): FamilyResource
    {
        $this->authorize('create', Family::class);

        $validated = $request->validated();

        return DB::transaction(function () use ($validated, $request): FamilyResource {
            $family = Family::create($this->familyPayload($validated));

            $certificateIds = $this->syncCertificates($family, $validated['death_certificates'] ?? null);
            $this->syncChildren($family, $validated['children'] ?? null, $certificateIds, $request->user());

            return new FamilyResource($family->load(['children', 'deathCertificates']));
        });
    }

    public function show(Family $family): FamilyResource
    {
        $this->authorize('view', $family);

        return new FamilyResource($family->load(['children', 'deathCertificates']));
    }

    public function update(UpdateFamilyRequest $request, Family $family): FamilyResource
    {
        $this->authorize('update', $family);

        $validated = $request->validated();

        return DB::transaction(function () use ($family, $validated, $request): FamilyResource {
            $family->update($this->familyPayload($validated));

            $certificateIds = $this->syncCertificates($family, $validated['death_certificates'] ?? null);
            $this->syncChildren($family, $validated['children'] ?? null, $certificateIds, $request->user());

            return new FamilyResource($family->load(['children', 'deathCertificates'])->fresh());
        });
    }

    public function destroy(Family $family): Response
    {
        $this->authorize('delete', $family);

        $family->delete();

        return response()->noContent();
    }

    public function addChild(StoreChildRequest $request, Family $family): JsonResponse
    {
        $this->authorize('update', $family);

        $validated = $request->validated();

        $child = DB::transaction(fn () => $this->makeChild($family, $validated, [], $request->user()));

        return response()->json([
            'child' => new ChildResource($child->load('family')),
        ], 201);
    }

    public function addDeathCertificate(StoreDeathCertificateRequest $request, Family $family): JsonResponse
    {
        $this->authorize('update', $family);

        $certificate = $family->deathCertificates()->create($request->validated());

        return response()->json([
            'death_certificate' => new DeathCertificateResource($certificate),
        ], 201);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function familyPayload(array $validated): array
    {
        return collect($validated)
            ->except(['children', 'death_certificates'])
            ->all();
    }

    /**
     * Create, update and remove nested death certificates.
     *
     * @param  array<int|string, array<string, mixed>>|null  $certificates
     * @return array<int|string, int> submitted index => certificate id
     */
    private function syncCertificates(Family $family, ?array $certificates): array
    {
        if ($certificates === null) {
            return [];
        }

        $submittedIds = [];
        $map = [];

        foreach (array_values($certificates) as $index => $payload) {
            $data = collect($payload)->except(['id', 'family_id'])->all();

            $certificate = isset($payload['id'])
                ? $family->deathCertificates()->findOrFail((int) $payload['id'])
                : $family->deathCertificates()->create($data);

            if (isset($payload['id'])) {
                $certificate->update($data);
            }

            $submittedIds[] = $certificate->id;
            $map[$index] = $certificate->id;
        }

        $family->deathCertificates()->whereNotIn('id', $submittedIds)->delete();

        return $map;
    }

    /**
     * Create, update and soft delete nested children.
     *
     * @param  array<int|string, array<string, mixed>>|null  $children
     * @param  array<int|string, int>  $certificateIds
     */
    private function syncChildren(Family $family, ?array $children, array $certificateIds, $user): void
    {
        if ($children === null) {
            return;
        }

        $submittedIds = [];

        foreach (array_values($children) as $payload) {
            $data = $this->childPayload($payload, $certificateIds);

            $child = isset($payload['id'])
                ? $family->children()->findOrFail((int) $payload['id'])
                : null;

            if ($child === null) {
                $child = $this->createChild($family, $data, $user);
                $submittedIds[] = $child->id;

                continue;
            }

            $child->fill($data);

            if ($child->isDirty('status')) {
                $child->status_changed_at = now();
                $child->status_changed_by = $user?->id;
            }

            $child->save();

            $submittedIds[] = $child->id;
        }

        $family->children()->whereNotIn('id', $submittedIds)->delete();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int|string, int>  $certificateIds
     * @return array<string, mixed>
     */
    private function childPayload(array $payload, array $certificateIds): array
    {
        $data = collect($payload)->except(['id', 'family_id', 'status_changed_at', 'status_changed_by'])->all();

        if (array_key_exists('death_certificate_index', $data)) {
            $index = $data['death_certificate_index'];
            $data['death_certificate_id'] = $certificateIds[$index] ?? $certificateIds[(string) $index] ?? null;

            unset($data['death_certificate_index']);
        }

        if (isset($data['death_certificate_id']) && $data['death_certificate_id'] !== null) {
            $data['death_certificate_id'] = (int) $data['death_certificate_id'];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeChild(Family $family, array $data, array $certificateIds, $user): Child
    {
        return DB::transaction(function () use ($family, $data, $certificateIds, $user) {
            $payload = $this->childPayload($data, $certificateIds);

            return $this->createChild($family, $payload, $user);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createChild(Family $family, array $payload, $user): Child
    {
        $payload['family_id'] = $family->id;

        if (($payload['status'] ?? null) === EligibilityStatus::Ineligible->value) {
            $payload['status_changed_at'] = now();
            $payload['status_changed_by'] = $user?->id;
        } else {
            unset($payload['status_changed_at'], $payload['status_changed_by']);
        }

        $certificateId = $payload['death_certificate_id'] ?? null;

        if ($certificateId !== null && ! $family->deathCertificates()->whereKey($certificateId)->exists()) {
            throw ValidationException::withMessages([
                'death_certificate_id' => 'شهادة الوفاة المحددة لا تنتمي إلى هذه الأسرة.',
            ]);
        }

        return $family->children()->create($payload);
    }
}
