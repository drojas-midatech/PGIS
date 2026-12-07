# Mapa CCU PHP V3 · Intercambio por archivo

Instalar phpV3 en /srv/mapa/phpV3. Incorporar VerEnMapa.gx en WPMatrizLetraI. Variables: ResultadoMapa (LongVarChar con el JSON V3 calculado), Archivo (File), MapaGuid (GUID), Clave (VarChar de 36). Escribir en UTF-8. Cada apertura crea un archivo diferente; la URL se entrega al navegador después de terminar la escritura. mapa.php acepta GET con clave GUID y conserva el POST del llamador de demostración. La clave permite leer esa selección durante diez minutos; mantener el mapa bajo el control de acceso del sitio y evitar registrar la query string.

El usuario del servicio GeneXus necesita permiso de escritura en temp y el de PHP, lectura del archivo y acceso al directorio. Si se ejecutan en nodos o contenedores diferentes, montar el mismo directorio físico en ambos o garantizar afinidad de extremo a extremo. Con una carpeta local independiente en cada nodo, una selección puede dar HTTP 410 inmediatamente.

Antes de producir datos reales, bloquear temp en el servidor que sirve archivos estáticos. En Apache 2.4 añadir al VirtualHost activo y recargar tras apache2ctl configtest:

    <Directory "/srv/mapa/phpV3/temp">
        Require all denied
    </Directory>

El .htaccess incluido solo aplica donde Apache permite esas directivas. Si Nginx sirve los estáticos, configurar en el server correspondiente:

    location ^~ /mapa/phpV3/temp/ { return 404; }

Probar primero con un JSON de ejemplos copiado como temp/550e8400-e29b-41d4-a716-446655440000.json. Comprobar que su URL directa devuelve 403 o 404 y que mapa.php?clave=550e8400-e29b-41d4-a716-446655440000 abre el mapa. Retirar ese archivo de prueba. Luego probar desde GeneXus y comprobar que dos pestañas con selecciones distintas mantienen resultados independientes.

Los archivos vencidos dejan de ser legibles desde mapa.php. Programar en el host de almacenamiento la limpieza periódica de los JSON creados por este flujo; ejemplo de cron para el directorio dedicado:

    */10 * * * * find /srv/mapa/phpV3/temp -maxdepth 1 -type f -name '????????-????-????-????-????????????.json' -mmin +15 -delete

El catálogo territorial consulta MySQL mediante PDO. En Linux use PHP 8.3 con pdo_mysql y conserve la configuración de conexión vigente al actualizar.
