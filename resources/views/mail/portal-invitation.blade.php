<x-mail::message>
# Hi {{ $client->name }},

@if ($resend)
Here is your secure upload link again from **{{ $workspaceName }}**.
@else
**{{ $workspaceName }}** has invited you to share a few documents so we can get your onboarding started.
@endif

No account or password is needed. Just open the link below on any device.

<x-mail::button :url="$portalUrl">
Open my upload portal
</x-mail::button>

@if ($items->isNotEmpty())
**What we need from you**

@foreach ($items as $item)
- {{ $item->title }}@unless ($item->is_required) (optional)@endunless

@endforeach
@endif

@if ($expiresAt)
This link is private to you and works until {{ $expiresAt->toFormattedDayDateString() }}. Please don't forward it.
@endif

Thanks,<br>
{{ $workspaceName }}
</x-mail::message>
