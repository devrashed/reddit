<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use RuntimeException;

trait FakesFailingMail
{
    /**
     * Swap in a notification fake that throws like a down mail server.
     * Pass a notification class to fail only that one; others are recorded normally.
     */
    protected function failMail(?string $only = null, string $message = 'smtp down'): NotificationFake
    {
        return $this->swapMail($only, $message, null);
    }

    /**
     * Swap in a fake that runs $hook while a notification is "in flight" (before delivery completes),
     * then fails (or delivers) as requested. Used to simulate another process acting mid-send.
     */
    protected function hookMail(callable $hook, bool $fail = false): NotificationFake
    {
        return $this->swapMail($fail ? null : '', 'smtp down', $hook, $fail);
    }

    private function swapMail(?string $only, string $message, ?callable $hook, bool $alwaysFail = false): NotificationFake
    {
        $fake = new class($only, $message, $hook, $alwaysFail) extends NotificationFake
        {
            public int $attempts = 0;

            public function __construct(
                private readonly ?string $only,
                private readonly string $message,
                private readonly mixed $hook,
                private readonly bool $alwaysFail
            ) {}

            public function sendNow($notifiables, $notification, ?array $channels = null): void
            {
                if ($this->hook !== null) {
                    ($this->hook)();
                }

                $fails = $this->alwaysFail || ($this->hook === null && ($this->only === null || $notification instanceof $this->only));

                if ($fails) {
                    $this->attempts++;

                    throw new RuntimeException($this->message);
                }

                parent::sendNow($notifiables, $notification, $channels);
            }
        };

        Notification::swap($fake);

        return $fake;
    }
}
