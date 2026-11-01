<?php

namespace App\Exceptions;

use App\Enums\GrpcStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

class HeadscaleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?GrpcStatus $status = null,
        public readonly ?int $httpStatus = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * Build the exception from a failed response, which carries an rpcStatus
     * body, or plain text when the failure happened before reaching gRPC.
     */
    public static function fromResponse(Response $response): self
    {
        $status = GrpcStatus::tryFrom($response->json('code') ?? -1) ?? match (true) {
            $response->unauthorized() => GrpcStatus::Unauthenticated,
            $response->serverError() => GrpcStatus::Unavailable,
            default => null,
        };

        $message = $response->json('message');

        return new self(
            is_string($message) && $message !== '' ? $message : "Headscale responded with HTTP {$response->status()}.",
            $status,
            $response->status(),
        );
    }

    public static function fromConnectionFailure(ConnectionException $exception): self
    {
        return new self('Could not connect to the headscale server.', GrpcStatus::Unavailable, previous: $exception);
    }

    /**
     * Get the message to show the operator, which never exposes a gRPC code.
     *
     * Headscale's own wording is kept where it explains what to fix. It also
     * reports many plain errors as Unknown or Internal, such as a refused new
     * user, where its wording is all there is.
     */
    public function userMessage(): string
    {
        return match ($this->status) {
            GrpcStatus::InvalidArgument, GrpcStatus::FailedPrecondition, GrpcStatus::AlreadyExists, GrpcStatus::Unknown, GrpcStatus::Internal => ucfirst($this->getMessage()),
            null => 'Headscale returned an unexpected response.',
            default => $this->status->description(),
        };
    }
}
