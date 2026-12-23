<?php

namespace App\Domains\Docs;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * Event form requests validate the fields of their `payload` at the top level, so Scramble documents those fields
 * beside the payload. This moves them into the payload, which is where clients must send them.
 */
final class EventPayloadRequestExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        foreach ($operation->requestBodyObject->content ?? [] as $content) {
            $schema = $content instanceof Reference ? $content->resolve() : $content;
            $request = $schema instanceof Schema ? $schema->type : $schema;

            if ($request instanceof Reference) {
                $request = $request->resolve();
                $request = $request instanceof Schema ? $request->type : $request;
            }

            $payload = $request instanceof ObjectType ? ($request->properties['payload'] ?? null) : null;

            if (! $payload instanceof ObjectType) {
                continue;
            }

            foreach (array_intersect(array_keys($payload->properties), array_keys($request->properties)) as $field) {
                $payload->addProperty($field, $request->properties[$field]);

                if (in_array($field, $request->required, true)) {
                    $payload->addRequired([$field]);
                }

                unset($request->properties[$field]);
                $request->setRequired(array_values(array_diff($request->required, [$field])));
            }
        }
    }
}
