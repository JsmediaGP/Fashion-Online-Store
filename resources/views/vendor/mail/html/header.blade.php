@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if (file_exists(public_path('images/brand/email-logo.png')))
<img src="{{ asset('images/brand/email-logo.png') }}" class="logo" alt="Asonex">
@else
<span class="wordmark">ASONEX</span>
@endif
<span class="tagline">Nigerian fashion, made for you</span>
</a>
</td>
</tr>
