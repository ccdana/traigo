#!/bin/sh
# Respaldo de la base y de los archivos subidos (comprobantes, evidencias,
# entregas y fotos). Cada uno se anota para que salga en «Más» de la app.
#   traigo-respaldo         cada día a RESPALDO_HORA (hora de Bolivia)
#   traigo-respaldo ahora   uno en este momento
set -eu
umask 077

destino=${RESPALDO_DIR:-/respaldos}
hora=${RESPALDO_HORA:-03:00}
dias=${RESPALDO_DIAS:-14}
export PGPASSWORD="${DB_PASSWORD:-}"

# Todo encadenado: si un paso falla, no se anota como respaldo hecho.
respaldar() {
    sello=$(date +%Y-%m-%d_%H%M%S)
    base="$destino/traigo-$sello.base.dump"
    archivos="$destino/traigo-$sello.archivos.tar.gz"

    pg_dump -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" -d "$DB_DATABASE" \
        --format=custom --file="$base.parte" &&
        # tar sale con 1 si un archivo cambió mientras lo leía: no es un fallo.
        { tar -C /var/www/html/storage -czf "$archivos.parte" app || [ $? -eq 1 ]; } &&
        mv "$base.parte" "$base" &&
        mv "$archivos.parte" "$archivos" &&
        runuser -u www-data -- php /var/www/html/artisan traigo:respaldo &&
        find "$destino" -maxdepth 1 -type f \
            \( -name 'traigo-*.base.dump' -o -name 'traigo-*.archivos.tar.gz' \) \
            -mtime +"$dias" -delete &&
        echo "Respaldo listo: $base y $archivos"
}

if [ "${1:-}" = "ahora" ]; then
    respaldar
    exit
fi

segundos_hasta_la_hora() {
    ahora=$(date +%s)
    proxima=$(date -d "$(date +%F) $hora" +%s)
    if [ "$proxima" -le "$ahora" ]; then
        proxima=$(date -d "tomorrow $hora" +%s)
    fi
    echo $((proxima - ahora))
}

# Si no hay uno de las últimas 24 horas, se hace al arrancar.
if [ -z "$(find "$destino" -maxdepth 1 -name 'traigo-*.base.dump' -mmin -1440)" ]; then
    respaldar || echo 'El respaldo falló; se reintenta a la hora programada.' >&2
fi

while true; do
    sleep "$(segundos_hasta_la_hora)"
    respaldar || echo 'El respaldo falló: revisa el mensaje de arriba.' >&2
done
