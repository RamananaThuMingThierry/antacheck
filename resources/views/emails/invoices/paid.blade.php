<!doctype html>
<html lang="fr">
<body style="font-family: Arial, sans-serif; color: #26342c; line-height: 1.5">
    <h1>Votre facture est payée</h1>
    <p>Bonjour {{ $invoice->billing_name }},</p>
    <p>Nous confirmons le paiement intégral de la facture <strong>{{ $invoice->invoice_number }}</strong>.</p>
    <p>Montant : <strong>{{ number_format((float) $invoice->total_amount, 2, ',', ' ') }} {{ $invoice->currency }}</strong><br>
        Date de paiement : <strong>{{ optional($invoice->paid_at)->format('d/m/Y H:i') }}</strong></p>
    <p>Merci,<br>{{ config('app.name') }}</p>
</body>
</html>
