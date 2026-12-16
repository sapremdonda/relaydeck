<x-mail::message>
# New message from the website

**From:** {{ $name }} ({{ $email }})<br>
**Topic:** {{ ucfirst($topic) }}

<x-mail::panel>
{{ $body }}
</x-mail::panel>

Reply to this e-mail to answer {{ $name }} directly.
</x-mail::message>
