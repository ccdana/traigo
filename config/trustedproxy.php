<?php

/*
 * Detrás de un proxy externo que pone el HTTPS Laravel tiene que
 * confiar en él: si no, los enlaces y redirecciones (también los de los
 * comprobantes) salen con http. Vacío: no se confía en nadie.
 */
return [

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
