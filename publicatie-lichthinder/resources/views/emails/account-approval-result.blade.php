<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status === \App\Models\User::APPROVAL_APPROVED ? 'Je account is goedgekeurd' : 'Je account is afgekeurd' }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f6f8; color: #233044; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f3f6f8;">
        <tr>
            <td align="center" style="padding: 40px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px;">
                    <tr>
                        <td style="padding: 0 0 18px; color: #526174; font-size: 13px; font-weight: bold; letter-spacing: 1.5px; text-align: center; text-transform: uppercase;">
                            {{ config('app.name') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 36px 40px; background-color: #ffffff; border: 1px solid #e4e9ee; border-radius: 12px;">
                            <p style="margin: 0 0 12px; color: {{ $status === \App\Models\User::APPROVAL_APPROVED ? '#16845b' : '#a33131' }}; font-size: 13px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase;">
                                {{ $status === \App\Models\User::APPROVAL_APPROVED ? 'Aanvraag goedgekeurd' : 'Aanvraag afgekeurd' }}
                            </p>
                            <h1 style="margin: 0 0 20px; color: #17283e; font-size: 28px; line-height: 1.25;">
                                {{ $status === \App\Models\User::APPROVAL_APPROVED ? 'Je account is goedgekeurd' : 'Je account is afgekeurd' }}
                            </h1>
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.7;">
                                Beste {{ $user->first_name }},
                            </p>
                            @if ($status === \App\Models\User::APPROVAL_APPROVED)
                                <p style="margin: 0 0 24px; color: #526174; font-size: 15px; line-height: 1.7;">
                                    Goed nieuws: een beheerder heeft je account goedgekeurd. Je kunt nu inloggen met het e-mailadres waarmee je je hebt aangemeld.
                                </p>
                            @else
                                <p style="margin: 0 0 24px; color: #526174; font-size: 15px; line-height: 1.7;">
                                    Een beheerder heeft je accountaanvraag afgekeurd. Je kunt daarom niet inloggen. Neem contact op met een beheerder als je vragen hebt.
                                </p>
                            @endif
                            <p style="margin: 0; color: #526174; font-size: 15px; line-height: 1.7;">
                                Met vriendelijke groet,<br>
                                <strong style="color: #233044;">{{ config('app.name') }}</strong>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
