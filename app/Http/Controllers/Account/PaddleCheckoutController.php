<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StartPaddleCheckoutRequest;
use App\Models\SubscriptionPackage;
use App\Services\Payments\Paddle\Exceptions\PaddleCheckoutException;
use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;
use App\Services\Payments\Paddle\PaddleCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PaddleCheckoutController extends Controller
{
    public function store(
        StartPaddleCheckoutRequest $request,
        PaddleCheckoutService $checkoutService
    ): JsonResponse|RedirectResponse {
        $package = SubscriptionPackage::query()->findOrFail($request->validated('package_id'));

        try {
            $result = $checkoutService->start($request->user(), $package);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => collect($exception->errors())->flatten()->first(),
                ], 422);
            }

            return back()->withErrors($exception->errors())->withInput();
        } catch (PaddleCheckoutException|PaddleConfigurationException $exception) {
            Log::warning('Paddle checkout could not be started.', [
                'user_id' => $request->user()->getKey(),
                'package_id' => $package->getKey(),
                'exception' => $exception::class,
            ]);

            return $this->failure($request);
        } catch (Throwable $exception) {
            Log::error('Unexpected Paddle checkout failure.', [
                'user_id' => $request->user()->getKey(),
                'package_id' => $package->getKey(),
                'exception' => $exception::class,
            ]);

            return $this->failure($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'transaction_id' => $result['transaction_id'],
                'checkout_url' => $result['checkout_url'],
            ]);
        }

        if ($result['checkout_url'] === '') {
            return $this->failure($request);
        }

        return redirect()->away($result['checkout_url']);
    }

    public function result(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, ['completed', 'cancelled', 'error'], true)
            ? $status
            : 'pending';

        return view('checkout.result', [
            'status' => $status,
        ]);
    }

    private function failure(StartPaddleCheckoutRequest $request): JsonResponse|RedirectResponse
    {
        $message = 'We could not start the checkout. Please try again or request manual activation.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
