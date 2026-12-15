<x-mail::message>
# Hi {{ $client->name }},

A friendly reminder from **{{ $workspaceName }}**: we're still waiting on the following:

@foreach ($outstanding as $item)
- **{{ $item->title }}**@if ($item->status->value === 'rejected') (needs a new upload)@endif

@endforeach

<x-mail::button :url="$portalUrl">
Upload documents
</x-mail::button>

It only takes a minute, and you can upload straight from your phone.

Thanks,<br>
{{ $workspaceName }}
</x-mail::message>
