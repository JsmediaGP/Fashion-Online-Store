@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if (file_exists(public_path('images/brand/email-logo.png')))
<img src="{{ asset('images/brand/email-logo.png') }}" class="logo" alt="Asonex" width="240" style="width: 240px; max-width: 100%; height: auto;">
@else
<span class="wordmark">ASONEX</span>
<span class="tagline">Nigerian fashion, made for you</span>
@endif
</a>
</td>
</tr>
