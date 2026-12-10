<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\RawMaterialTransferLine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RawMaterialController extends Controller
{
    public function index(): View
    {
        $materials = RawMaterial::query()->orderBy('name')->get();

        return view('raw-materials.index', compact('materials'));
    }

    public function create(): View
    {
        return view('raw-materials.create', [
            'material' => new RawMaterial([
                'is_active' => true,
                'unit' => 'kg',
                'quantity' => 0,
                'alert_quantity' => 0,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        RawMaterial::create($this->validated($request));

        return redirect()->route('raw-materials.index')->with('success', 'Raw material created.');
    }

    public function edit(RawMaterial $raw_material): View
    {
        return view('raw-materials.edit', [
            'material' => $raw_material,
        ]);
    }

    public function update(Request $request, RawMaterial $raw_material): RedirectResponse
    {
        $data = $this->validated($request, false);
        // Keep stock quantity editable for adjustments on edit.
        $raw_material->update($data);

        return redirect()->route('raw-materials.index')->with('success', 'Raw material updated.');
    }

    public function destroy(RawMaterial $raw_material): RedirectResponse
    {
        if (RawMaterialTransferLine::query()->where('raw_material_id', $raw_material->id)->exists()) {
            return back()->with('error', 'This raw material has send/receive transfers. Remove those first.');
        }

        $raw_material->delete();

        return redirect()->route('raw-materials.index')->with('success', 'Raw material deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating = true): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:30'],
            'quantity' => [$creating ? 'required' : 'nullable', 'numeric'],
            'alert_quantity' => ['nullable', 'numeric', 'gte:0'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['alert_quantity'] = (float) ($data['alert_quantity'] ?? 0);
        if ($creating || array_key_exists('quantity', $data)) {
            $data['quantity'] = (float) ($data['quantity'] ?? 0);
        }

        return $data;
    }
}
