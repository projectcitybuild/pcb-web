<?php

use App\Providers\VueCompatibleGlobalNamespaceWriter;
use Spatie\TypeScriptTransformer\Collections\TransformedCollection;
use Spatie\TypeScriptTransformer\References\CustomReference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptAlias;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptString;

it('exports nested namespaces so Vue single-file components can reference generated types', function () {
    $transformed = [
        new Transformed(
            new TypeScriptAlias('EnvironmentLevel', new TypeScriptString),
            new CustomReference('test', 'EnvironmentLevel'),
            ['App', 'Core', 'Environment'],
        ),
        new Transformed(
            new TypeScriptAlias('JobQueue', new TypeScriptString),
            new CustomReference('test', 'JobQueue'),
            ['App', 'Core'],
        ),
    ];
    $writer = new VueCompatibleGlobalNamespaceWriter('generated.d.ts');

    [$file] = $writer->output($transformed, new TransformedCollection($transformed));

    expect($file->path)->toBe('generated.d.ts')
        ->and(preg_replace('/\s+/', ' ', trim($file->contents)))->toBe(
            'declare namespace App { export namespace Core { export type JobQueue = string; export namespace Environment { export type EnvironmentLevel = string; } } }',
        );
});
