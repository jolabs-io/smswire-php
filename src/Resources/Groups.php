<?php

declare(strict_types=1);

namespace SMSWire\Resources;

use Generator;
use SMSWire\Http\Request;
use SMSWire\Http\Transport;
use SMSWire\Support;

/** The workspace's contact groups: every project's key sees the same ones. */
final class Groups
{
    public function __construct(private readonly Transport $transport, private readonly string $base)
    {
    }

    /**
     * ['name' => 'Promo', 'keywords' => ['A2'], 'join_reply' => 'You\'re in!']. Someone who texts
     * one of the keywords (the whole text) to a workspace phone joins and gets the reply once.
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
     * Only the keys given change (null clears the reply); 'keywords' => [] turns joining by text off.
     *
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    public function update(string $id, array $changes): array
    {
        return $this->transport->send(new Request('PATCH', $this->one($id), body: Support::body($changes, keepNull: true)));
    }

    /** The group goes; its contacts stay. */
    public function delete(string $id): void
    {
        $this->transport->send(new Request('DELETE', $this->one($id)));
    }

    /**
     * One page of members, alphabetically: ['cursor' => …, 'limit' => 50].
     *
     * @param array<string, mixed> $params
     * @return array{data: list<array<string, mixed>>, next_cursor?: string|null}
     */
    public function listMembers(string $id, array $params = []): array
    {
        return $this->transport->send(new Request('GET', $this->one($id) . '/members', query: Support::query($params)));
    }

    /**
     * Every member, fetching pages as you go.
     *
     * @param array<string, mixed> $params
     * @return Generator<int, array<string, mixed>>
     */
    public function listAllMembers(string $id, array $params = []): Generator
    {
        $cursor = null;
        do {
            $page = $this->listMembers($id, ['cursor' => $cursor] + $params);
            foreach ($page['data'] as $member) {
                yield $member;
            }
            $cursor = $page['next_cursor'] ?? null;
        } while ($cursor);
    }

    /**
     * Adds people by number: [['phone' => '+251911234567', 'name' => 'Abebe'], …]. New numbers become
     * contacts; a given name replaces theirs, fields merge. A 'language' ('am', 'pt-BR') picks which
     * of a template's texts reaches them.
     *
     * @param list<array<string, mixed>> $members
     * @return array{added: int, already: int, invalid: list<array{index: int, phone: string}>}
     */
    public function addMembers(string $id, array $members): array
    {
        $body = ['members' => array_map(static fn (array $m): array => Support::body($m), $members)];
        return $this->transport->send(new Request('POST', $this->one($id) . '/members', body: $body));
    }

    /** Takes the number out of the group; the contact stays. */
    public function removeMember(string $id, string $phone): void
    {
        $this->transport->send(new Request('DELETE', $this->one($id) . '/members/' . rawurlencode($phone)));
    }

    private function one(string $id): string
    {
        return $this->base . '/' . rawurlencode($id);
    }
}
