<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /** @var array<int, string> */
    private const OUTCOMES = [
        'success', 'succeeded', 'paid', 'completed', 'ok', 'approved',
        'failure', 'failed', 'fail', 'declined', 'decline', 'cancelled', 'canceled', 'cancel',
    ];

    public function store(Request $request, int $order, PaymentService $payments): JsonResponse
    {
        $this->ensureSandbox();

        $request->validate(array_merge([
            'outcome' => ['sometimes', 'string', Rule::in(self::OUTCOMES)],
            'status' => ['sometimes', 'string', Rule::in(self::OUTCOMES)],
            'result' => ['sometimes', 'string', Rule::in(self::OUTCOMES)],
            'success' => ['sometimes', 'boolean'],
            'simulate_failure' => ['sometimes', 'boolean'],
        ], $this->cardRules()));

        $outcome = $this->outcome($request);
        $payment = $payments->start($request->user(), $order);

        $params = [
            'order' => $payment['order_id'],
            'reference' => $payment['transaction_reference'],
            'amount' => $payment['amount'],
        ];

        if ($outcome === 'failure') {
            $params['outcome'] = 'failure';
        }

        $payment['confirmation_url'] = URL::temporarySignedRoute(
            'orders.payment.confirm',
            now()->addMinutes(15),
            $params,
        );

        return response()->json($payment, 201);
    }

    public function confirm(Request $request, int $order, PaymentService $payments): JsonResponse
    {
        $this->ensureSandbox();

        $request->validate(array_merge([
            'reference' => ['sometimes', 'nullable', 'string', 'max:255'],
            'amount' => ['sometimes', 'nullable', 'numeric'],
            'outcome' => ['sometimes', 'string', Rule::in(self::OUTCOMES)],
            'status' => ['sometimes', 'string', Rule::in(self::OUTCOMES)],
            'result' => ['sometimes', 'string', Rule::in(self::OUTCOMES)],
            'success' => ['sometimes', 'boolean'],
            'simulate_failure' => ['sometimes', 'boolean'],
        ], $this->cardRules()));

        $reference = $this->value($request, 'reference');
        $amount = $this->value($request, 'amount');

        if (! is_string($reference) || trim($reference) === '') {
            throw ValidationException::withMessages([
                'reference' => ['The payment reference is required.'],
            ]);
        }

        if ($amount === null || $amount === '') {
            throw ValidationException::withMessages([
                'amount' => ['The payment amount is required.'],
            ]);
        }

        $result = $payments->confirm(
            $request->user(),
            $order,
            trim($reference),
            is_numeric($amount) ? $amount : (string) $amount,
            $this->outcome($request) === 'failure',
        );

        return response()->json($result);
    }

    private function ensureSandbox(): void
    {
        abort_unless(config('sonic.sandbox') && app()->environment(['local', 'testing']), 404);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function cardRules(): array
    {
        // Card data is out of scope for the sandbox and must be rejected if sent.
        return [
            'card' => ['prohibited'],
            'card_number' => ['prohibited'],
            'cvv' => ['prohibited'],
            'cvc' => ['prohibited'],
            'expiry' => ['prohibited'],
        ];
    }

    private function outcome(Request $request): string
    {
        $body = $request->isJson() ? $request->json()->all() : $request->request->all();

        foreach ([$body, $request->query->all()] as $source) {
            foreach (['outcome', 'status', 'result'] as $key) {
                if (array_key_exists($key, $source) && is_string($source[$key]) && $source[$key] !== '') {
                    return in_array(strtolower($source[$key]), ['success', 'succeeded', 'paid', 'completed', 'ok', 'approved'], true)
                        ? 'success'
                        : 'failure';
                }
            }

            if (array_key_exists('success', $source)) {
                return filter_var($source['success'], FILTER_VALIDATE_BOOLEAN) ? 'success' : 'failure';
            }

            if (array_key_exists('simulate_failure', $source) && filter_var($source['simulate_failure'], FILTER_VALIDATE_BOOLEAN)) {
                return 'failure';
            }
        }

        return 'success';
    }

    private function value(Request $request, string $key): mixed
    {
        if ($request->isJson() && $request->json()->has($key)) {
            return $request->json()->get($key);
        }

        if ($request->request->has($key)) {
            return $request->request->get($key);
        }

        return $request->query($key);
    }
}
