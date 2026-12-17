<?php

declare(strict_types=1);

namespace Itineris\StreamConnectorRedirection;

use Red_Item;
use WP_Stream\Connector;

class Redirection extends Connector {
    /**
     * Whether the next redirection_redirect_updated is for a new redirect: Redirection 5.9+ passes an ID either way.
     */
    private bool $creating = false;

    /**
     * Set here, not redeclared: Stream 4.5 typed these properties, 4.4 did not.
     */
    public function __construct()
    {
        $this->name = 'redirection';
        $this->actions = [
            'redirection_create_redirect',
            'redirection_update_redirect',
            'redirection_redirect_deleted',
            'redirection_redirect_updated',
        ];
    }

    /**
     * Filter Redirection runs just before it inserts a redirect; the data is returned as it is.
     */
    public function callback_redirection_create_redirect(mixed $data): mixed
    {
        $this->creating = true;

        return $data;
    }

    /**
     * Filter Redirection runs just before it updates a redirect; the data is returned as it is.
     */
    public function callback_redirection_update_redirect(mixed $data): mixed
    {
        $this->creating = false;

        return $data;
    }

    public function get_label(): string
    {
        return __('Redirection', 'stream-connector-redirection');
    }

    public function get_context_labels(): array
    {
        return [
            'admin' => __('Admin', 'stream-connector-redirection'),
        ];
    }

    public function get_action_labels(): array
    {
        return [
            'visited' => __('Visited', 'stream-connector-redirection'),
        ];
    }

    public function callback_redirection_redirect_updated(int|Red_Item $insert, Red_Item $item): void
    {
        $action = $this->creating ? 'created' : 'updated';
        $this->creating = false;

        $from = $item->get_url();
        $to = $item->get_action_data();
        $message = __('Redirect %1$s -> %2$s %3$s', 'stream-connector-redirection');
        $args = array_merge(
            [
                'from' => $from,
                'to' => $to,
                'status' => $action,
            ],
            $this->get_redirect_data($item),
        );

        $this->log(
            $message,
            $args,
            $item->get_id(),
            'Redirects',
            $action,
        );
    }

    public function callback_redirection_redirect_deleted(Red_Item $item): void
    {
        $from = $item->get_url();
        $to = $item->get_action_data();
        $message = __('Redirect %1$s -> %2$s deleted', 'stream-connector-redirection');
        $args = array_merge(
            [
                'from' => $from,
                'to' => $to,
            ],
            $this->get_redirect_data($item),
        );

        $this->log(
            $message,
            $args,
            $item->get_id(),
            'Redirects',
            'deleted',
        );
    }

    protected function get_redirect_data(Red_Item $item): array {
        return [
            'title' => $item->get_url(),
            'id' => $item->get_id(),
            'url' => $item->get_url(),
        ];
    }
}
