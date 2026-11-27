<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="{{ asset('images/NSVVLOGO.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('images/NSVVLOGO.png') }}">

<style>
    :root {
        --nsvv-background-white: url("{{ asset('images/Lichtdatabank_achtergrond_wit.jpg') }}");
        --nsvv-background-blue: url("{{ asset('images/Lichtdatabank_achtergrond_lichtblauw.jpg') }}");
        --nsvv-background-night: url("{{ asset('images/Lichthinder webpagina.png') }}");
    }
</style>

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
