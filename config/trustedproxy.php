<?php

/*
 * Detrás de un proxy que pone el HTTPS (Caddy en Docker) Laravel tiene que
 * confiar en él: si no, los enlaces y redirecciones (también los de los
 * comprobantes) salen con http. Vacío: no se confía en nadie.
 */
return [

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
