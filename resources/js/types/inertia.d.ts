import '@inertiajs/core'

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: AdminSharedPageProps
    }
}

declare global {
    type JsonValue = null | boolean | number | string | JsonValue[] | { [key: string]: JsonValue }

    type AdminSharedPageProps = Pick<App.Http.Data.Admin.AdminSharedPagePropsData, 'is_admin' | 'permissions'>
        & Partial<Omit<App.Http.Data.Admin.AdminSharedPagePropsData, 'is_admin' | 'permissions'>>

    /** A page of rows, as Laravel's LengthAwarePaginator sends it. */
    type AdminPaginator<Row> = {
        data: Row[]
        current_page: number
        last_page: number
        total: number
        from: number | null
        to: number | null
        path: string
        next_page_url: string | null
        links: Array<{ url: string | null; label: string; active: boolean }>
    }

    type AdminListSort = {
        sort: string | null
        direction: 'asc' | 'desc' | null
    }

    /**
     * Pages with data of their own use a generated page data class. Lists that RendersAdminLists renders load their
     * rows later, so they combine the generated row type with the shared list types here.
     *
     * Each area declares its pages in its own file. Vue reads these files to make runtime props, so a new file must
     * also be in globalTypeFiles in vite.config.mjs and playwright-ct.config.ts.
     */
    interface AdminInertiaPageProps extends AdminManagePageProps, AdminReviewPageProps, AdminAuditPageProps, AdminAnalyzePageProps {}

    type AdminPageProps<Component extends keyof AdminInertiaPageProps> =
        AdminSharedPageProps & AdminInertiaPageProps[Component]
}

export {}
