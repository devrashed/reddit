<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;
use App\Services\Payments\Paddle\Exceptions\PaddleWebhookRejectedException;
use App\Services\Payments\Paddle\PaddleWebhookIngestor;
use App\Services\Payments\Paddle\PaddleWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaddleWebhookController extends Controller
{
    public function __invoke(Request $request, PaddleWebhookIngestor $ingestor, PaddleWebhookProcessor $processor): JsonResponse
    {
        try {
            $event = $ingestor->ingest($request->getContent(), $request->header('Paddle-Signature'));
        } catch (PaddleWebhookRejectedException $exception) {
            // Reason codes only: never the body, the signature header or the secret.
            Log::warning('Paddle webhook rejected.', ['reason' => $exception->reason]);

            return response()->json(['message' => 'Webhook rejected.'], $exception->status);
        } catch (PaddleConfigurationException) {
            Log::error('Paddle webhook endpoint is not configured.');

            return response()->json(['message' => 'Webhook unavailable.'], 503);
        } catch (Throwable $exception) {
            // Not stored: answer 5xx so Paddle redelivers instead of treating it as acknowledged.
            Log::error('Paddle webhook could not be stored.', ['exception' => $exception::class]);

            return response()->json(['message' => 'Webhook could not be processed.'], 500);
        }

        // Process after the response is sent so Paddle is acknowledged fast. Failures stay on the stored
        // event (retry fields) and `paddle:process-webhooks` picks them up, so nothing is lost if this is skipped.
        if ($event !== null && config('paddle.process_webhooks_after_response', true)) {
            app()->terminating(function () use ($processor, $event): void {
                try {
                    $processor->process($event);
                } catch (Throwable $exception) {
                    Log::error('Paddle webhook processing crashed.', ['exception' => $exception::class]);
                }
            });
        }

        // New and duplicate deliveries are both acknowledged.
        return response()->json(['status' => 'ok']);
    }
}
