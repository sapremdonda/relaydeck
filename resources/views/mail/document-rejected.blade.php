<x-mail::message>
# Hi {{ $client->name }},

We reviewed **{{ $item->title }}** and need a new version.

<x-mail::panel>
{{ $item->rejection_note }}
</x-mail::panel>

<x-mail::button :url="$portalUrl">
Upload a new file
</x-mail::button>

Thanks,<br>
{{ $workspaceName }}
</x-mail::message>
