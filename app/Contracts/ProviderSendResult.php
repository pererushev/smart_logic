<?php

namespace App\Contracts;

readonly class ProviderSendResult
{
    public function __construct(
        public bool $success,
        public ?string $providerMessageId = null,
        public ?string $errorMessage = null,
        public bool $temporaryFailure = false,
        public bool $delivered = false,
    ) {
    }

    public static function delivered(string $providerMessageId): self
    {
        return new self(
            success: true,
            providerMessageId: $providerMessageId,
            delivered: true,
        );
    }

    public static function sent(string $providerMessageId): self
    {
        return new self(
            success: true,
            providerMessageId: $providerMessageId,
            delivered: false,
        );
    }

    public static function permanentFailure(string $errorMessage): self
    {
        return new self(
            success: false,
            errorMessage: $errorMessage,
            temporaryFailure: false,
        );
    }

    public static function temporaryFailure(string $errorMessage): self
    {
        return new self(
            success: false,
            errorMessage: $errorMessage,
            temporaryFailure: true,
        );
    }
}
