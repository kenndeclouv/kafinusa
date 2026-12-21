<?php

namespace App\Livewire\OrderBooks;

use App\Models\OrderBook;
use App\Models\Order;
use Livewire\Component;

class PrintNotas extends Component
{
    public OrderBook $orderBook;

    public function mount(OrderBook $orderBook)
    {
        abort_unless(
            auth()->user() && auth()->user()->can('order_books:manage-shipments'),
            403
        );

        if (auth()->user()->can('order_books:read-self') && !auth()->user()->can('order_books:read')) {
            abort_if(
                $orderBook->employee_id !== (auth()->user()->employee->id ?? 0),
                403,
                'Anda tidak memiliki akses ke buku order ini.'
            );
        }

        $this->orderBook = $orderBook->load(['market', 'employee']);

        if ($this->orderBook->status === 'draft') {
            \Flux\Flux::toast(
                heading: 'Belum Selesai Order',
                text: 'Klik tombol "Selesai Order" terlebih dahulu sebelum mencetak nota.',
                variant: 'warning'
            );
            $this->redirect(route('order-books.shipments', $this->orderBook), navigate: true);
        }
    }

    public function render()
    {
        $orders = Order::where('order_book_id', $this->orderBook->id)
            ->with(['customer.category', 'orderItems.item'])
            ->get();

        $plan = $this->orderBook->shipmentPlan()->with('items.orderItem')->first();
        $orderBatches = [];

        if ($plan) {
            foreach ($plan->items as $planItem) {
                if ($planItem->quantity > 0 && $planItem->orderItem) {
                    $orderId = $planItem->orderItem->order_id;
                    if (!isset($orderBatches[$orderId])) {
                        $orderBatches[$orderId] = [];
                    }
                    if (!in_array($planItem->batch_number, $orderBatches[$orderId])) {
                        $orderBatches[$orderId][] = $planItem->batch_number;
                    }
                }
            }
        }

        return view('livewire.order-books.print-notas', [
            'orders' => $orders,
            'orderBatches' => $orderBatches
        ])->title("Nota Penjualan — {$this->orderBook->market->name}");
    }
}
