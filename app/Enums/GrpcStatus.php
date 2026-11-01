<?php

namespace App\Enums;

enum GrpcStatus: int
{
    case Ok = 0;
    case Cancelled = 1;
    case Unknown = 2;
    case InvalidArgument = 3;
    case DeadlineExceeded = 4;
    case NotFound = 5;
    case AlreadyExists = 6;
    case PermissionDenied = 7;
    case ResourceExhausted = 8;
    case FailedPrecondition = 9;
    case Aborted = 10;
    case OutOfRange = 11;
    case Unimplemented = 12;
    case Internal = 13;
    case Unavailable = 14;
    case DataLoss = 15;
    case Unauthenticated = 16;

    /**
     * Get a sentence an operator can act on when headscale gave no better detail.
     */
    public function description(): string
    {
        return match ($this) {
            self::Ok => 'The request succeeded.',
            self::Cancelled => 'The request was cancelled.',
            self::InvalidArgument, self::OutOfRange => 'Headscale rejected the request as invalid.',
            self::DeadlineExceeded => 'Headscale took too long to respond.',
            self::NotFound => 'That item no longer exists on headscale.',
            self::AlreadyExists => 'That item already exists on headscale.',
            self::PermissionDenied, self::Unauthenticated => 'Headscale rejected the API key. Check HEADSCALE_API_KEY.',
            self::ResourceExhausted => 'Headscale is rate limiting requests. Try again shortly.',
            self::FailedPrecondition => 'Headscale cannot do that in its current state.',
            self::Aborted => 'The request conflicted with another change. Try again.',
            self::Unimplemented => 'This headscale server does not support that action.',
            self::Unavailable => 'Headscale is unavailable right now.',
            self::Unknown, self::Internal, self::DataLoss => 'Headscale reported an internal error.',
        };
    }
}
