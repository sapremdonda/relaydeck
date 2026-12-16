<x-mail::message>
# Join {{ $invitation->workspace->name }}

{{ $inviter->name }} has invited you to help manage client onboarding for **{{ $invitation->workspace->name }}** on RelayDeck.

<x-mail::button :url="$acceptUrl">
Accept invitation
</x-mail::button>

This invitation expires on {{ $invitation->expires_at->toFormattedDayDateString() }}. If you weren't expecting it, you can ignore this e-mail.
</x-mail::message>
