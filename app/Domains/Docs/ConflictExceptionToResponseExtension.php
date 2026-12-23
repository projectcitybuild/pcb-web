<?php

namespace App\Domains\Docs;

use App\Core\Data\Exceptions\ConflictException;
use Dedoc\Scramble\Support\ExceptionToResponseExtensions\HttpExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Documents a domain conflict as the HTTP 409 that bootstrap/app.php turns it into.
 */
final class ConflictExceptionToResponseExtension extends HttpExceptionToResponseExtension
{
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && $type->isInstanceOf(ConflictException::class);
    }

    public function toResponse(Type $type): ?Response
    {
        return parent::toResponse(new ObjectType(ConflictHttpException::class));
    }
}
