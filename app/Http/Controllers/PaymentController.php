<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentException;
use App\Http\Requests\PaymentRequest;
use App\Models\Rental;
use App\Services\PaymentService;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $service)
    {
    }

    public function store(PaymentRequest $request, string $rental)
    {
        $rental = Rental::findOrFail($rental);

        try {
            $payment = $this->service->bayar(
                $rental,
                $request->validated('metode'),
                (int) $request->validated('jumlah'),
                $request->validated('referensi'),
                auth()->id(),
            );
        } catch (PaymentException $e) {
            return redirect()->route('rentals.show', $rental->id)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('rentals.show', $rental->id)->with('success', $payment->keterangan);
    }
}
