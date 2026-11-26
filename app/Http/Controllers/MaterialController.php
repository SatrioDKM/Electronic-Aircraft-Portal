<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ['Consumable', 'Rotable', 'Tools'];
        $query = Material::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $search = $request->input('search', $request->input('q'));
        if (!empty($search)) {
            $query->where(function ($sub) use ($search) {
                $sub->where('part_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $materials = $query->orderBy('name')->get();

        return view('engineering.materials', compact('materials', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'part_number' => 'required|string|max:100|unique:materials,part_number',
            'name' => 'required|string|max:255',
            'category' => 'required|in:Consumable,Rotable,Tools',
            'stock_qty' => 'required|integer|min:0',
            'unit' => 'required|string|max:20',
            'min_stock' => 'required|integer|min:0',
        ]);

        $material = Material::create($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'CREATE_MATERIAL',
            'target_table' => 'materials',
            'target_id' => $material->id,
            'description' => "Registered new material {$material->part_number} ({$material->name}) with initial stock {$material->stock_qty} {$material->unit}.",
            'created_at' => now(),
        ]);

        return redirect()->route('engineering.materials')
            ->with('success', "Material {$material->part_number} ({$material->name}) berhasil ditambahkan ke inventori.");
    }

    public function updateStock(Request $request, Material $material): RedirectResponse
    {
        $type = $request->input('action', $request->input('type', 'in'));
        $qty = (int) $request->input('quantity', 1);
        $remarks = $request->input('notes', $request->input('remarks', ''));

        if (!in_array($type, ['in', 'out'])) {
            return back()->with('error', 'Aksi stok tidak valid.');
        }

        if ($qty < 1) {
            return back()->with('error', 'Jumlah kuantitas minimal 1.');
        }

        $oldStock = $material->stock_qty;

        if ($type === 'out') {
            if ($material->stock_qty < $qty) {
                return back()->with('error', "Gagal Stock Out: Jumlah pengeluaran ({$qty}) melebihi stok yang tersedia saat ini ({$material->stock_qty} {$material->unit}).");
            }
            $material->stock_qty -= $qty;
            $actionText = "Stock Out (-{$qty})";
        } else {
            $material->stock_qty += $qty;
            $actionText = "Stock In (+{$qty})";
        }

        $material->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPDATE_MATERIAL_STOCK',
            'target_table' => 'materials',
            'target_id' => $material->id,
            'description' => "{$actionText} for {$material->part_number} ({$material->name}). Stock: {$oldStock} -> {$material->stock_qty} {$material->unit}. Remarks: " . ($remarks ?: 'No remarks'),
            'created_at' => now(),
        ]);

        $warning = '';
        if ($material->stock_qty <= $material->min_stock) {
            $warning = " [Peringatan: Stok berada di bawah atau sama dengan batas minimum ({$material->min_stock})!]";
        }

        return redirect()->route('engineering.materials')
            ->with('success', "Stok material {$material->part_number} berhasil diperbarui menjadi {$material->stock_qty} {$material->unit}.{$warning}");
    }
}
