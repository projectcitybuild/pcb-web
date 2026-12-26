<?php

use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use App\Core\Domains\Payment\Data\ProductKind;
use App\Http\Data\Admin\Auditing\Activity\AuditSubjectUrl;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\PlayerOpElevation;
use App\Models\StripeProduct;
use Illuminate\Support\Facades\File;
use OwenIt\Auditing\Contracts\Auditable;
use Symfony\Component\Finder\SplFileInfo;

it('knows for every audited model which admin page shows it, so that its activity page opens', function () {
    $auditedModels = collect(File::allFiles(app_path('Models')))
        ->map(fn (SplFileInfo $file): string => 'App\\Models\\'.$file->getBasename('.php'))
        ->filter(fn (string $class): bool => is_subclass_of($class, Auditable::class));

    expect($auditedModels)->not->toBeEmpty();
    foreach ($auditedModels as $class) {
        // A donation perk links to its donation
        $model = (new $class)->forceFill(['id' => 1, 'donation_id' => 1]);

        expect($model)->toBeInstanceOf(LinkableAuditModel::class);
        AuditSubjectUrl::for($model);
    }
});

it('links an OP elevation to its player, or to nothing when the player no longer exists', function () {
    $elevation = PlayerOpElevation::factory()->create();

    expect(AuditSubjectUrl::for($elevation))->toBe(route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $elevation->player));

    $elevation->setRelation('player', null);

    expect(AuditSubjectUrl::for($elevation))->toBeNull();
});

it('links only currency products, because donation products have no page', function () {
    $product = (new StripeProduct)->forceFill(['id' => 1, 'kind' => ProductKind::CURRENCY]);

    expect(AuditSubjectUrl::for($product))->toBe(route(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT, $product));

    $product->kind = ProductKind::DONATION;

    expect(AuditSubjectUrl::for($product))->toBeNull();
});
