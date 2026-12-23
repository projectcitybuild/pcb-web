<?php

namespace App\Http\Controllers\Admin;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\Data;

/**
 * Renders a paginated admin list. The page itself loads the first rows, and the InfinitePagination component then
 * requests more rows from the same URL as JSON. Both get their rows from the same data class.
 */
trait RendersAdminLists
{
    use RendersAdminApp;

    /**
     * @template TModel of Model
     *
     * @param  string  $prop  Name of the page prop that contains the list
     * @param  Closure(): LengthAwarePaginator<int, TModel>  $paginate  Only called if the rows are needed
     * @param  Closure(TModel): Data  $toData
     * @param  array<string, mixed>  $props  Other page props
     */
    protected function adminList(
        Request $request,
        string $component,
        string $prop,
        Closure $paginate,
        Closure $toData,
        array $props = [],
    ): Response|LengthAwarePaginator {
        $list = fn (): LengthAwarePaginator => $paginate()
            ->withQueryString()
            ->through(fn (Model $model): array => $toData($model)->toArray());

        if ($request->wantsJson()) {
            return $list();
        }

        return $this->inertiaRender($component, [
            $prop => Inertia::defer($list),
            ...$props,
        ]);
    }
}
