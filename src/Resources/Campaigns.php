<?php

declare(strict_types=1);

namespace SMSWire\Resources;

use SMSWire\Http\Request;
use SMSWire\Http\Transport;
use SMSWire\Support;

/**
 * Campaigns: a send with a name, an audience, who to leave out and when. A campaign is made as a
 * draft and nothing goes out until send(), so an audience can be built up over several calls and
 * checked with preview() first. Each run is an ordinary batch.
 */
final class Campaigns
{
    public function __construct(private readonly Transport $transport, private readonly string $base)
    {
    }

    /**
     * ['name' => 'Weekend sale', 'body' => 'Hi {{name|there}}', 'consent' => true,
     *  'audience' => ['group_ids' => ['grp_…']], 'stop_footer' => 'Reply STOP to opt out'].
     * Marketing needs 'consent' => true; with 'cron' it repeats instead of sending once. A
     * 'template' is copied in with all its languages, so each run reaches people in the one they
     * read; a 'language' sends every run in that one instead.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->transport->send(new Request('POST', $this->base, body: Support::body($params), idempotent: false));
    }

    /** @return array{data: list<array<string, mixed>>} */
    public function list(): array
    {
        return $this->transport->send(new Request('GET', $this->base));
    }

    /** @return array<string, mixed> */
    public function get(string $id): array
    {
        return $this->transport->send(new Request('GET', $this->one($id)));
    }

    /**
     * Only the keys given change, and the change reaches the runs still to come.
     *
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    public function update(string $id, array $changes): array
    {
        return $this->transport->send(new Request('PATCH', $this->one($id), body: $changes));
    }

    /** The campaign goes; its runs stay in the message log. */
    public function delete(string $id): void
    {
        $this->transport->send(new Request('DELETE', $this->one($id)));
    }

    /**
     * Who it would reach right now: groups read, duplicates dropped, exclusions applied.
     *
     * @return array{recipients: int, excluded: array{group: int, recent: int, replied: int, duplicate: int}}
     */
    public function preview(string $id): array
    {
        return $this->transport->send(new Request('GET', $this->one($id) . '/preview'));
    }

    /**
     * How it did: delivery, SMS parts, replies and the opt-outs it cost.
     *
     * @return array<string, mixed>
     */
    public function results(string $id): array
    {
        return $this->transport->send(new Request('GET', $this->one($id) . '/results'));
    }

    /**
     * Starts it: 'queued' with a batch_id, or 'scheduled' when it waits for its time or its cron.
     *
     * @return array<string, mixed>
     */
    public function send(string $id): array
    {
        return $this->transport->send(new Request('POST', $this->one($id) . '/send', idempotent: false));
    }

    /**
     * 'paused' holds every run still going; 'running' lets them carry on.
     *
     * @return array<string, mixed>
     */
    public function control(string $id, string $status): array
    {
        return $this->transport->send(new Request('POST', $this->one($id) . '/control', body: ['status' => $status]));
    }

    /**
     * Stops it for good: what is still on the server is cancelled and refunded.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $id): array
    {
        return $this->transport->send(new Request('POST', $this->one($id) . '/cancel'));
    }

    private function one(string $id): string
    {
        return $this->base . '/' . rawurlencode($id);
    }
}
