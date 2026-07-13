<?php

namespace App\Services;

use App\Models\SerialNumber;
use App\Models\SerialReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SerialReservationService
{
    public const TTL_SECONDS = 75;
    private bool $cleanedExpired = false;

    public function reserve(array $serialTexts, string $context, int $userId, string $tabToken, ?int $warehouseId = null, ?int $productId = null, ?int $documentId = null): array
    {
        return DB::transaction(function () use ($serialTexts, $context, $userId, $tabToken, $warehouseId, $productId, $documentId): array {
            $this->claim($serialTexts, $context, $userId, $tabToken, $warehouseId, $productId, $documentId);

            return [
                'reserved' => array_values($serialTexts),
                'expires_at' => now()->addSeconds(self::TTL_SECONDS)->toIso8601String(),
                'ttl_seconds' => self::TTL_SECONDS,
            ];
        }, 3);
    }

    public function claimForCommit(array $serialTexts, string $context, int $userId, ?string $tabToken = null): string
    {
        $token = trim((string) $tabToken) ?: 'server-' . bin2hex(random_bytes(16));
        $this->claim($serialTexts, $context, $userId, $token);

        return $token;
    }

    public function release(array $serialTexts, int $userId, string $tabToken): void
    {
        $keys = collect($serialTexts)->map(fn ($serial) => $this->key((string) $serial))->unique()->values();
        if ($keys->isEmpty()) return;

        SerialReservation::query()
            ->whereIn('serial_key', $keys)
            ->where('user_id', $userId)
            ->where('session_key', $this->sessionKey())
            ->where('tab_token', $tabToken)
            ->delete();
    }

    public function statuses(array $serialTexts, int $userId, string $tabToken): array
    {
        $sessionKey = $this->sessionKey();
        $texts = collect($serialTexts)->map(fn ($serial) => trim((string) $serial))->filter()->unique()->values();
        $reservations = SerialReservation::query()
            ->whereIn('serial_key', $texts->map(fn ($serial) => $this->key($serial)))
            ->where('expires_at', '>', now())
            ->get()
            ->keyBy('serial_key');

        return $texts->mapWithKeys(function (string $serial) use ($reservations, $userId, $sessionKey, $tabToken): array {
            $reservation = $reservations->get($this->key($serial));
            return [$serial => [
                'reserved' => (bool) $reservation,
                'mine' => $reservation
                    && (int) $reservation->user_id === $userId
                    && hash_equals($reservation->session_key, $sessionKey)
                    && hash_equals($reservation->tab_token, $tabToken),
                'expires_at' => $reservation?->expires_at?->toIso8601String(),
            ]];
        })->all();
    }

    private function claim(array $serialTexts, string $context, int $userId, string $tabToken, ?int $warehouseId = null, ?int $productId = null, ?int $documentId = null): void
    {
        if (! $this->cleanedExpired) {
            DB::table('serial_reservations')->where('expires_at', '<=', now()->subMinutes(5))->limit(200)->delete();
            $this->cleanedExpired = true;
        }
        $sessionKey = $this->sessionKey();
        $texts = collect($serialTexts)
            ->map(fn ($serial) => trim((string) $serial))
            ->filter()
            ->unique(fn ($serial) => $this->key($serial))
            ->sortBy(fn ($serial) => $this->key($serial))
            ->values();

        foreach ($texts as $serialText) {
            $serial = SerialNumber::query()->with('saleItem:id,document_id')->where('serial', $serialText)->lockForUpdate()->first();
            if ($context === 'sale') {
                $valid = $serial
                    && ($serial->status === 'available' || ($documentId && (int) $serial->saleItem?->document_id === $documentId))
                    && (! $warehouseId || (int) $serial->warehouse_id === $warehouseId)
                    && (! $productId || (int) $serial->product_id === $productId);
                if (! $valid) $this->unavailable($serialText);
            } elseif ($serial && $serial->status !== 'sold') {
                $this->unavailable($serialText);
            }

            $key = $this->key($serialText);
            $now = now();
            DB::table('serial_reservations')->insertOrIgnore([
                'serial_number_id' => $serial?->id,
                'serial_key' => $key,
                'serial_text' => $serialText,
                'user_id' => $userId,
                'session_key' => $sessionKey,
                'tab_token' => $tabToken,
                'context' => $context,
                'expires_at' => $now->copy()->addSeconds(self::TTL_SECONDS),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $reservation = SerialReservation::query()->where('serial_key', $key)->lockForUpdate()->firstOrFail();
            $mine = (int) $reservation->user_id === $userId
                && hash_equals($reservation->session_key, $sessionKey)
                && hash_equals($reservation->tab_token, $tabToken);
            if (! $mine && $reservation->expires_at->isFuture()) {
                throw ValidationException::withMessages([
                    'serials' => __('ui.serial_reservations.in_use', ['serial' => $serialText]),
                ]);
            }

            $reservation->update([
                'serial_number_id' => $serial?->id,
                'serial_text' => $serialText,
                'user_id' => $userId,
                'session_key' => $sessionKey,
                'tab_token' => $tabToken,
                'context' => $context,
                'expires_at' => now()->addSeconds(self::TTL_SECONDS),
            ]);
        }
    }

    private function unavailable(string $serial): never
    {
        throw ValidationException::withMessages([
            'serials' => __('ui.serial_reservations.unavailable', ['serial' => $serial]),
        ]);
    }

    private function key(string $serial): string
    {
        return hash('sha256', mb_strtolower(trim($serial), 'UTF-8'));
    }

    private function sessionKey(): string
    {
        $sessionId = request()->hasSession() ? request()->session()->getId() : 'non-http-runtime';
        return hash('sha256', (string) $sessionId);
    }
}
