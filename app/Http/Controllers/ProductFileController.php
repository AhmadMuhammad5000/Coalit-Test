<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductFileController extends Controller
{
    private string $filePath = 'products.json';

    public function index()
    {
        $payload = $this->buildPayload();

        return view('products.index', $payload);
    }

    public function data()
    {
        return response()->json($this->buildPayload());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $items = $this->readItems();

        $items[] = [
            'id' => (string) Str::uuid(),
            'product_name' => $validated['product_name'],
            'quantity' => (int) $validated['quantity'],
            'price' => (float) $validated['price'],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ];

        $this->writeItems($items);

        return response()->json($this->buildPayload());
    }

    public function update(string $id, Request $request)
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $items = $this->readItems();
        $found = false;

        foreach ($items as &$item) {
            if (($item['id'] ?? null) !== $id) {
                continue;
            }

            $item['product_name'] = $validated['product_name'];
            $item['quantity'] = (int) $validated['quantity'];
            $item['price'] = (float) $validated['price'];
            $item['updated_at'] = now()->toIso8601String();
            $found = true;
            break;
        }
        unset($item);

        if (!$found) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        $this->writeItems($items);

        return response()->json($this->buildPayload());
    }

    private function buildPayload(): array
    {
        $items = $this->readItems();

        usort($items, function (array $a, array $b) {
            return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
        });

        $rows = array_map(function (array $item) {
            $quantity = (int) ($item['quantity'] ?? 0);
            $price = (float) ($item['price'] ?? 0);

            return [
                'id' => (string) ($item['id'] ?? ''),
                'product_name' => (string) ($item['product_name'] ?? ''),
                'quantity' => $quantity,
                'price' => $price,
                'created_at' => (string) ($item['created_at'] ?? ''),
                'total_value' => $quantity * $price,
            ];
        }, $items);

        $grandTotal = array_reduce($rows, function ($carry, array $row) {
            return $carry + ($row['total_value'] ?? 0);
        }, 0);

        return [
            'rows' => $rows,
            'grandTotal' => $grandTotal,
        ];
    }

    private function readItems(): array
    {
        if (!Storage::disk('local')->exists($this->filePath)) {
            return [];
        }

        $raw = Storage::disk('local')->get($this->filePath);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        // Support either a plain array or { items: [...] }
        if (array_key_exists('items', $decoded) && is_array($decoded['items'])) {
            return $decoded['items'];
        }

        return $decoded;
    }

    private function writeItems(array $items): void
    {
        Storage::disk('local')->put($this->filePath, json_encode(['items' => array_values($items)], JSON_PRETTY_PRINT));
    }
}
