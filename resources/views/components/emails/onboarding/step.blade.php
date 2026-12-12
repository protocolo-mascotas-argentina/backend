@aware(['accent' => '#df3328'])
@props(['number', 'title'])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
    <tr>
        <td width="44" valign="top" style="padding:0 14px 0 0;">
            <div style="width:30px;height:30px;line-height:30px;border-radius:15px;background-color:{{ $accent }};color:#ffffff;font-size:14px;font-weight:700;text-align:center;">
                {{ $number }}
            </div>
        </td>
        <td valign="top" style="font-size:15px;line-height:1.6;color:#4b5563;">
            <p style="margin:4px 0 6px;font-size:16px;font-weight:700;color:#111827;">{{ $title }}</p>
            {{ $slot }}
        </td>
    </tr>
</table>
