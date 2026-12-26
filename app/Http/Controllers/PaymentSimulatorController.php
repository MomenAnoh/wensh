<?php

namespace App\Http\Controllers;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Events\OrderCreated;
use App\Models\Order;
use App\Services\OfferAcceptanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class PaymentSimulatorController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $locale = $this->locale($request);
        app()->setLocale($locale);

        abort_unless($order->payment_methods === 'online', 404);

        return view('payments.simulator', [
            'order' => $order,
            'locale' => $locale,
            'successAction' => URL::temporarySignedRoute(
                'payment-simulator.complete',
                now()->addMinutes(15),
                ['order' => $order->getKey(), 'result' => 'success', 'locale' => $locale],
            ),
            'failureAction' => URL::temporarySignedRoute(
                'payment-simulator.complete',
                now()->addMinutes(15),
                ['order' => $order->getKey(), 'result' => 'failure', 'locale' => $locale],
            ),
        ]);
    }

    public function complete(
        Request $request,
        Order $order,
        string $result,
        OfferAcceptanceService $offerAcceptanceService,
    ): RedirectResponse {
        app()->setLocale($this->locale($request));

        abort_unless($order->payment_methods === 'online', 404);

        [$offer, $wasProcessed] = DB::transaction(function () use ($order, $result, $offerAcceptanceService): array {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::PendingForPayed) {
                return [null, false];
            }

            $offer = $lockedOrder->offers()
                ->where('status', OfferStatus::PendingForPayed)
                ->lockForUpdate()
                ->first();

            if ($offer === null) {
                return [null, false];
            }

            $status = $result === 'success' ? OrderStatus::Accepted : OrderStatus::Pending;
            $offerStatus = $result === 'success' ? OfferStatus::Accepted : OfferStatus::Pending;

            $lockedOrder->update(['status' => $status]);
            $offer->update(['status' => $offerStatus]);
            $offerAcceptanceService->recordPayment($lockedOrder, $result === 'success');

            return [$offer, true];
        });

        if ($wasProcessed && $result === 'failure' && $offer !== null) {
            OrderCreated::dispatch($offer);
        }

        $paymentUrl = URL::temporarySignedRoute(
            'payment-simulator.show',
            now()->addMinutes(15),
            ['order' => $order->getKey(), 'locale' => $this->locale($request)],
        );

        return redirect()->to($paymentUrl)
            ->with('payment_result', $wasProcessed ? $result : 'already_processed');
    }

    private function locale(Request $request): string
    {
        $locale = $request->query('locale', 'en');

        return in_array($locale, ['ar', 'en'], true) ? $locale : 'en';
    }
}
