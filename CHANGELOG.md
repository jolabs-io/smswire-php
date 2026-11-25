# Changelog

## 0.2.0 (2026-11-25)

- **Contact groups**: `$sms->groups` with `create`, `list`, `get`, `update`, `delete`, `listMembers`,
  `listAllMembers`, `addMembers` and `removeMember`. A group can have join keywords: people text one to your phone to
  join, and you get a `group.joined`
  webhook event.
- **Campaigns**: `$sms->campaigns` with `create`, `list`, `get`, `update`, `delete`, `preview`,
  `results`, `send`, `control` (pause or resume) and `cancel`.
- **Languages**: `language` on a send, a bulk send and a one-time code. A template with a text per
  language picks the recipient's language (from their contact) unless you name one.
- **Choosing the sender**: `phone` sends from one phone only; `from` asks for a SIM by the name or
  number you gave it on the dashboard; `sim` alone now picks only the project's phones that have
  that slot.
- **Bulk sends to groups**: `group_ids` on a bulk send.
- **Laravel**: `SMSWireMessage` gains `->phone()` and `->from()`.

## 0.1.0 (2026-11-10)

- First release: messages, one-time codes, recurring schedules and webhook verification, and the Laravel notification channel.
