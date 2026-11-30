export type NotificationItem = {
    id: string;
    title: string;
    body: string;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
};

/** Deferred shared prop: unread count plus the latest items for the panel. */
export type NotificationFeed = {
    unread: number;
    items: NotificationItem[];
};

export type NotificationPage = {
    data: NotificationItem[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};
