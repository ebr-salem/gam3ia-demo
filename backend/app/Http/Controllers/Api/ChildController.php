<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateChildRequest;
use App\Http\Resources\ChildResource;
use App\Models\Child;
use Illuminate\Http\Response;

class ChildController extends Controller
{
    public function update(UpdateChildRequest $request, Child $child): ChildResource
    {
        $this->authorize('update', $child->family);

        $validated = $request->validated();

        $child->fill($validated);

        if ($child->isDirty('status')) {
            $child->status_changed_at = now();
            $child->status_changed_by = $request->user()?->id;
        }

        $child->save();

        return new ChildResource($child->refresh());
    }

    public function destroy(Child $child): Response
    {
        $this->authorize('update', $child->family);

        $child->delete();

        return response()->noContent();
    }
}
