@extends('emails.layout')

@section('content')
    <h2 style="margin:0 0 12px;color:#111111;">{{ $title }}</h2>
    <p style="margin:0 0 16px;line-height:1.5;">{{ $intro }}</p>

    @if ($rows)
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
            @foreach ($rows as $label => $value)
                @if (filled($value))
                    <tr>
                        <td style="padding:8px 12px 8px 0;color:#666;border-bottom:1px solid #eee;vertical-align:top;">{{ $label }}</td>
                        <td style="padding:8px 0;color:#111;border-bottom:1px solid #eee;">{{ $value }}</td>
                    </tr>
                @endif
            @endforeach
        </table>
    @endif

    @if ($buttonUrl)
        <p style="margin:24px 0 0;">
            <a href="{{ $buttonUrl }}" style="display:inline-block;background:#d4af37;color:#111111;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:4px;">{{ $buttonText }}</a>
        </p>
    @endif

    @if ($outro)
        <p style="margin:20px 0 0;line-height:1.5;">{{ $outro }}</p>
    @endif
@endsection
