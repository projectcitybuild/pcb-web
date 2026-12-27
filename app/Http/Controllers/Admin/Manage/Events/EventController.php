<?php

namespace App\Http\Controllers\Admin\Manage\Events;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Events\AdminEventData;
use App\Http\Data\Admin\Manage\Events\AdminEventEditPageData;
use App\Http\Requests\Admin\Manage\EventRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class EventController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::EVENTS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'title' => 'title',
            'starts_on' => 'starts_on',
            'ends_on' => 'ends_on',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $events = function () use ($sortableColumns, $sortState) {
            $query = Event::withCount('trophies');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'starts_on');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Events/EventList',
            prop: 'events',
            paginate: $events,
            toData: fn (Event $event): AdminEventData => AdminEventData::fromModel($event),
            props: $sortState,
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::EVENTS_EDIT);

        return $this->inertiaRender('Events/EventCreate');
    }

    public function store(EventRequest $request): RedirectResponse
    {
        Event::create($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_EVENTS_INDEX)
            ->with(['success' => 'Event created successfully.']);
    }

    public function edit(Event $event): Response
    {
        $this->requires(WebManagePermission::EVENTS_EDIT);

        $event->loadCount('trophies');

        return $this->inertiaRender('Events/EventEdit', new AdminEventEditPageData(
            event: AdminEventData::fromModel($event),
        ));
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_EVENTS_INDEX)
            ->with(['success' => 'Event updated successfully.']);
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->requires(WebManagePermission::EVENTS_EDIT);

        if ($event->trophies()->exists()) {
            return back()->withErrors([
                'title' => 'This event cannot be deleted, because trophies were awarded for it.',
            ]);
        }

        $event->delete();

        return to_route(RoutesWebAdmin::MANAGE_EVENTS_INDEX)
            ->with(['success' => 'Event deleted successfully.']);
    }
}
