<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} Asonex. A marketplace for independent Nigerian fashion designers.<br>
You are receiving this email because you have an Asonex account. Questions? Reply to this email or write to {{ config('marketplace.support_email') ?: config('mail.from.address') }}.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
