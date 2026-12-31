<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Meal;
use App\Models\Order;
use App\Services\InventoryService;
use App\Services\MemberDiscountService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        [$normalizedItems, $total] = $this->normalizeItems($data['items'] ?? []);

        $data['items'] = $normalizedItems;
        $code = $data['member_code'] ?? null;
        unset($data['member_code']);

        // A discount already given stays, even if the membership ends later.
        $discount = app(MemberDiscountService::class);

        return [...$data, ...(filled($code)
            ? $discount->forOrder($total, $code)
            : $discount->apply($total, $this->record->membership_id, (int) $this->record->discount_percent))];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $oldItems = $record->items ?? [];

            $record->update($data);

            $this->syncOrderItems($record);

            app(InventoryService::class)->processOrderStockAdjustment(
                $record,
                $oldItems,
                $record->items ?? [],
                auth()->id()
            );

            return $record;
        });
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: float} */
    private function normalizeItems(array $items): array
    {
        $normalized = [];
        $total = 0;

        foreach ($items as $item) {
            $mealId = (int) ($item['meal_id'] ?? 0);
            $meal = $mealId > 0 ? Meal::query()->find($mealId) : null;

            if (!$meal) {
                $name = trim((string) ($item['meal_name'] ?? ''));

                if ($name !== '') {
                    $meal = Meal::query()->firstOrCreate(
                        ['name' => $name],
                        [
                            'price' => (float) ($item['unit_price'] ?? 0),
                            'category' => 'Uncategorized',
                        ]
                    );
                }
            }

            if (!$meal) {
                continue;
            }

            $quantity = max(1, (int) ($item['quantity'] ?? 1));

            $unitPrice = (float) ($item['unit_price'] ?? $meal->price ?? 0);
            if ($unitPrice <= 0) {
                $unitPrice = (float) $meal->price;
            }

            $lineTotal = $unitPrice * $quantity;

            $normalized[] = [
                'meal_id' => $meal->id,
                'meal_name' => $meal->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $lineTotal,
                'total' => $lineTotal,
            ];

            $total += $lineTotal;
        }

        return [$normalized, $total];
    }

    private function syncOrderItems(Order $order): void
    {
        $order->orderItems()->delete();

        $payload = collect($order->items ?? [])
            ->map(fn (array $item): array => [
                'meal_id' => $item['meal_id'] ?? null,
                'meal_name' => $item['meal_name'] ?? '',
                'quantity' => (int) ($item['quantity'] ?? 1),
                'unit_price' => (float) ($item['unit_price'] ?? 0),
                'subtotal' => (float) ($item['subtotal'] ?? $item['total'] ?? 0),
                'total' => (float) ($item['total'] ?? 0),
            ])
            ->filter(fn (array $item): bool => $item['meal_name'] !== '')
            ->values()
            ->all();

        if (!empty($payload)) {
            $order->orderItems()->createMany($payload);
        }
    }
}
