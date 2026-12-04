<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Demasiados intentos · Traigo</title>
    <x-theme-script />
    {{-- Sin base de datos ni estilos compilados: debe verse aunque algo falle. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; box-sizing: border-box; font-family: system-ui, sans-serif; color: #150b3d; background: #f2f1f8; }
        main { max-width: 26rem; background: #fff; padding: 2rem; }
        h1 { margin: 0 0 .5rem; font-size: 1.5rem; }
        a { color: #5b12f5; }
        html[data-theme="dark"] body { color: #f2effd; background: #100c22; }
        html[data-theme="dark"] main { background: #1a1433; }
        html[data-theme="dark"] a { color: #b9a3ff; }
    </style>
</head>
<body>
    <main>
        <h1>Demasiados intentos</h1>
        <p>Espera un momento antes de volver a intentarlo.</p>
        <p><a href="{{ url('/') }}">Volver a la tienda</a></p>
    </main>
</body>
</html>
