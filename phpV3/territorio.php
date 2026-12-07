<?php
declare(strict_types=1);

// Ruta al archivo del proyecto que devuelve la conexión PDO configurada.
$archivoPDO = getenv('CCU_PDO_FILE') ?: dirname(__DIR__).'/config/pdo.php';

$etapa = 'archivo_pdo';
$leerTerritorio = static function (string $archivoPDO) use (&$etapa): array {
    if (!is_readable($archivoPDO)) {
        throw new RuntimeException('No se encuentra el archivo de conexión PDO.');
    }
    $etapa = 'conexion_mysql';
    $pdo = require $archivoPDO;
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('El archivo de conexión debe devolver un objeto PDO.');
    }

    // Etiquetas exactas de regiones.js y variantes de los nombres oficiales.
    $nombres = [
        'Arica y Parinacota' => ['arica y parinacota'],
        'Tarapacá' => ['tarapaca'],
        'Antofagasta' => ['antofagasta'],
        'Atacama' => ['atacama'],
        'Coquimbo' => ['coquimbo'],
        'Valparaíso' => ['valparaiso'],
        'Metropolitana' => ['metropolitana', 'santiago'],
        "O'Higgins" => ['o higgins', 'ohiggins'],
        'Maule' => ['maule'],
        'Ñuble' => ['nuble'],
        'Biobío' => ['biobio', 'bio bio'],
        'La Araucanía' => ['araucania'],
        'Los Ríos' => ['los rios'],
        'Los Lagos' => ['los lagos'],
        'Aysén' => ['aysen', 'aisen'],
        'Magallanes' => ['magallanes'],
    ];
    $acentos = array_combine(
        preg_split('//u', 'ÁÉÍÓÚÜÑáéíóúüñ', -1, PREG_SPLIT_NO_EMPTY),
        str_split('AEIOUUNaeiouun')
    );
    $regiones = [];
    $etapa = 'consulta_region';
    $filas = $pdo->query('SELECT RegionId, RegionNombre FROM Region ORDER BY RegionId');
    foreach ($filas as $fila) {
        $id = (int)$fila['RegionId'];
        $texto = strtolower(strtr((string)$fila['RegionNombre'], $acentos));
        $texto = ' '.trim(preg_replace('/[^a-z]+/', ' ', $texto)).' ';
        foreach ($nombres as $etiqueta => $variantes) {
            foreach ($variantes as $variante) {
                if (str_contains($texto, ' '.$variante.' ')) {
                    $regiones[$id] = $etiqueta;
                    continue 3;
                }
            }
        }
        // El visor conserva estos locales en la lista como "Región <id>".
        error_log('[CCU mapa] RegionId sin equivalencia SVG: '.$id);
    }
    // Referencias comunales: altazor-1967/Comunas-de-Chile (2020), tabla derivada de Wikipedia.
    // Referencias de locales: coordenadas aproximadas del catálogo SVG original.
    $etapa = 'referencias_geograficas';
    $referencias = json_decode(<<<'JSON'
{"comunas":{"tarapaca|iquique":[-20.2439,-70.1389],"tarapaca|alto hospicio":[-20.2569,-70.0219],"tarapaca|pozo almonte":[-20.2908,-69.6958],"tarapaca|camina":[-20.4828,-69.3669],"tarapaca|colchane":[-19.2839,-68.675],"tarapaca|huara":[-19.8089,-69.9719],"tarapaca|pica":[-20.4828,-69.3778],"antofagasta|antofagasta":[-23.6508,-70.395],"antofagasta|mejillones":[-23.11,-70.4558],"antofagasta|sierra gorda":[-22.8978,-69.3228],"antofagasta|taltal":[-25.41,-70.4889],"antofagasta|calama":[-22.4739,-68.9239],"antofagasta|ollague":[-21.2328,-68.2669],"antofagasta|san pedro de atacama":[-22.92,-68.21],"antofagasta|tocopilla":[-22.0819,-70.1889],"antofagasta|maria elena":[-22.3169,-69.6769],"atacama|copiapo":[-27.375,-70.3289],"atacama|caldera":[-27.0658,-70.8258],"atacama|tierra amarilla":[-27.4728,-70.2828],"atacama|chanaral":[-26.3458,-70.6239],"atacama|diego de almagro":[-26.39,-70.0519],"atacama|vallenar":[-28.5769,-70.77],"atacama|alto del carmen":[-28.7489,-70.4908],"atacama|freirina":[-28.5058,-71.0758],"atacama|huasco":[-28.4558,-71.1858],"coquimbo|la serena":[-29.9069,-71.2469],"coquimbo|coquimbo":[-29.9708,-71.3069],"coquimbo|andacollo":[-30.23,-71.0858],"coquimbo|la higuera":[-29.5,-71.2828],"coquimbo|paihuano":[-30.0378,-70.5069],"coquimbo|vicuna":[-30.0189,-70.715],"coquimbo|illapel":[-31.6389,-71.1789],"coquimbo|canela":[-31.3958,-71.4189],"coquimbo|los vilos":[-31.915,-71.5058],"coquimbo|salamanca":[-31.78,-70.9669],"coquimbo|ovalle":[-30.5989,-71.1889],"coquimbo|combarbala":[-31.18,-71.0039],"coquimbo|monte patria":[-30.775,-70.9428],"coquimbo|punitaqui":[-30.8328,-71.26],"coquimbo|rio hurtado":[-30.2728,-70.6669],"valparaiso|valparaiso":[-33.0333,-71.6667],"valparaiso|casablanca":[-33.325,-71.41],"valparaiso|concon":[-32.96,-71.4689],"valparaiso|juan fernandez":[-33.6328,-78.8669],"valparaiso|puchuncavi":[-32.7478,-71.3978],"valparaiso|quintero":[-32.845,-71.4669],"valparaiso|vina del mar":[-33.025,-71.515],"valparaiso|isla de pascua":[-27.1286,-109.3597],"valparaiso|los andes":[-32.8369,-70.5969],"valparaiso|calle larga":[-32.8831,-70.4819],"valparaiso|rinconada":[-32.8331,-70.6883],"valparaiso|san esteban":[-32.805,-70.5808],"valparaiso|la ligua":[-32.3536,-71.2719],"valparaiso|cabildo":[-32.4089,-71.08],"valparaiso|papudo":[-32.47,-71.3808],"valparaiso|petorca":[-32.29,-70.95],"valparaiso|zapallar":[-32.5678,-71.4378],"valparaiso|quillota":[-32.915,-71.2639],"valparaiso|la calera":[-32.7839,-71.2039],"valparaiso|hijuelas":[-32.855,-71.0939],"valparaiso|la cruz":[-32.8239,-71.2439],"valparaiso|nogales":[-32.7358,-71.2078],"valparaiso|san antonio":[-33.5947,-71.6072],"valparaiso|algarrobo":[-33.3692,-71.6681],"valparaiso|cartagena":[-33.5536,-71.6075],"valparaiso|el quisco":[-33.3914,-71.6928],"valparaiso|el tabo":[-33.48,-71.6208],"valparaiso|santo domingo":[-33.7078,-71.63],"valparaiso|san felipe":[-32.75,-70.7128],"valparaiso|catemu":[-32.7808,-70.9689],"valparaiso|llay llay":[-32.8439,-70.9569],"valparaiso|panquehue":[-32.7839,-70.8369],"valparaiso|putaendo":[-32.6278,-70.7158],"valparaiso|santa maria":[-32.7503,-70.6669],"valparaiso|quilpue":[-33.0475,-71.4422],"valparaiso|limache":[-33.0028,-71.2608],"valparaiso|olmue":[-33.0089,-71.17],"valparaiso|villa alemana":[-33.0658,-71.3289],"o higgins|rancagua":[-34.1619,-70.7408],"o higgins|codegua":[-34.0328,-70.6669],"o higgins|coinco":[-34.2728,-70.9528],"o higgins|coltauco":[-34.2969,-71.0919],"o higgins|donihue":[-34.185,-70.8839],"o higgins|graneros":[-34.0628,-70.7208],"o higgins|las cabras":[-34.285,-71.31],"o higgins|machali":[-34.185,-70.6619],"o higgins|malloa":[-34.445,-70.945],"o higgins|mostazal":[-33.9769,-70.7089],"o higgins|olivar":[-34.2139,-70.8189],"o higgins|peumo":[-34.3889,-71.1708],"o higgins|pichidegua":[-34.3569,-71.2869],"o higgins|quinta de tilcoco":[-34.3569,-70.9689],"o higgins|rengo":[-34.4019,-70.8558],"o higgins|requinoa":[-34.2828,-70.8058],"o higgins|san vicente":[-34.0828,-71.75],"o higgins|pichilemu":[-34.4019,-72.0089],"o higgins|la estrella":[-34.2,-71.6669],"o higgins|litueche":[-34.1189,-71.7278],"o higgins|marchihue":[-34.4,-71.6333],"o higgins|navidad":[-33.95,-71.8328],"o higgins|paredones":[-34.6608,-71.8939],"o higgins|san fernando":[-34.5839,-70.9869],"o higgins|chepica":[-34.7328,-71.2828],"o higgins|chimbarongo":[-34.7078,-71.0419],"o higgins|lolol":[-34.7308,-71.6358],"o higgins|nancagua":[-34.6489,-71.2028],"o higgins|palmilla":[-34.6039,-71.3578],"o higgins|peralillo":[-34.4828,-71.4828],"o higgins|placilla":[-34.6328,-71.1169],"o higgins|pumanque":[-34.605,-71.6439],"o higgins|santa cruz":[-34.6308,-71.3589],"maule|talca":[-35.4228,-71.6569],"maule|constitucion":[-35.3389,-72.4139],"maule|curepto":[-35.0828,-72.0169],"maule|empedrado":[-35.5908,-72.2728],"maule|maule":[-35.5158,-71.5719],"maule|pelarco":[-35.3778,-71.445],"maule|pencahue":[-35.4,-71.8167],"maule|rio claro":[-35.2169,-71.25],"maule|san clemente":[-35.5339,-71.4858],"maule|san rafael":[-35.3169,-71.5328],"maule|cauquenes":[-35.9639,-72.3169],"maule|chanco":[-35.7289,-72.53],"maule|pelluhue":[-35.8139,-72.5739],"maule|curico":[-34.9758,-71.2239],"maule|hualane":[-34.9828,-71.8169],"maule|licanten":[-34.9828,-72],"maule|molina":[-35.09,-71.2789],"maule|rauco":[-34.9289,-71.3108],"maule|romeral":[-34.9669,-71.1328],"maule|sagrada familia":[-35,-71.3828],"maule|teno":[-34.8728,-71.1619],"maule|vichuquen":[-34.8228,-72.035],"maule|linares":[-35.85,-71.585],"maule|colbun":[-35.7,-71.4169],"maule|longavi":[-35.9658,-71.6819],"maule|parral":[-36.1469,-71.8219],"maule|retiro":[-36.0458,-71.7589],"maule|san javier":[-35.6,-71.75],"maule|villa alegre":[-35.665,-71.7419],"maule|yerbas buenas":[-35.75,-71.5828],"biobio|concepcion":[-36.815,-73.0289],"biobio|coronel":[-36.9819,-73.1569],"biobio|chiguayante":[-36.9089,-73.0278],"biobio|florida":[-36.8208,-72.6619],"biobio|hualqui":[-36.9669,-72.9328],"biobio|lota":[-37.0889,-73.155],"biobio|penco":[-36.7419,-72.9978],"biobio|san pedro de la paz":[-36.8639,-73.1078],"biobio|santa juana":[-37.1792,-72.9353],"biobio|talcahuano":[-36.7358,-73.105],"biobio|tome":[-36.6239,-72.95],"biobio|hualpen":[-36.7889,-73.11],"biobio|lebu":[-37.6058,-73.6428],"biobio|arauco":[-37.2569,-73.2839],"biobio|canete":[-35.2828,-72.2328],"biobio|contulmo":[-38.005,-73.225],"biobio|curanilahue":[-37.4719,-73.3478],"biobio|los alamos":[-37.6208,-73.4558],"biobio|tirua":[-38.3389,-73.4839],"biobio|los angeles":[-36.9439,-72.3508],"biobio|antuco":[-37.3269,-71.6778],"biobio|cabrero":[-37.0389,-72.3989],"biobio|laja":[-37.2669,-72.7],"biobio|mulchen":[-37.715,-72.2389],"biobio|nacimiento":[-37.5008,-72.6758],"biobio|negrete":[-37.5828,-72.5169],"biobio|quilaco":[-37.68,-72.0069],"biobio|quilleco":[-37.4669,-71.9669],"biobio|san rosendo":[-37.2578,-72.7158],"biobio|santa barbara":[-37.6628,-72.0178],"biobio|tucapel":[-37.6328,-73.3328],"biobio|yumbel":[-37.0958,-72.5558],"biobio|alto biobio":[-38.6189,-71.3242],"la araucania|temuco":[-38.7269,-72.5989],"la araucania|carahue":[-38.7069,-73.16],"la araucania|cunco":[-38.93,-72.0269],"la araucania|curarrehue":[-39.3589,-71.5878],"la araucania|freire":[-38.9539,-72.6219],"la araucania|galvarino":[-38.4,-72.7833],"la araucania|gorbea":[-39.095,-72.6719],"la araucania|lautaro":[-38.5289,-72.4269],"la araucania|loncoche":[-39.3539,-72.6278],"la araucania|melipeuco":[-38.8428,-71.6869],"la araucania|nueva imperial":[-38.745,-72.95],"la araucania|padre las casas":[-38.7658,-72.5928],"la araucania|perquenco":[-38.4169,-72.3828],"la araucania|pitrufquen":[-38.9828,-72.6428],"la araucania|pucon":[-39.2819,-71.9539],"la araucania|saavedra":[-38.7828,-73.4],"la araucania|teodoro schmidt":[-38.9667,-73.05],"la araucania|tolten":[-39.2169,-73.2169],"la araucania|vilcun":[-39.1167,-72.3794],"la araucania|villarrica":[-39.28,-72.2178],"la araucania|cholchol":[-38.6,-72.85],"la araucania|angol":[-37.8028,-72.7019],"la araucania|collipulli":[-37.9528,-72.4319],"la araucania|curacautin":[-38.4319,-71.89],"la araucania|ercilla":[-38.05,-72.3833],"la araucania|lonquimay":[-38.4328,-71.2328],"la araucania|los sauces":[-37.9669,-72.8328],"la araucania|lumaco":[-38.1628,-72.9039],"la araucania|puren":[-38.0219,-73.07],"la araucania|renaico":[-37.6669,-72.5828],"la araucania|traiguen":[-38.2478,-72.675],"la araucania|victoria":[-38.23,-72.3428],"los lagos|puerto montt":[-41.4539,-72.9928],"los lagos|calbuco":[-41.7578,-73.1508],"los lagos|cochamo":[-41.5,-72.3169],"los lagos|fresia":[-41.1528,-73.42],"los lagos|frutillar":[-41.1167,-73.1],"los lagos|los muermos":[-41.3908,-73.465],"los lagos|llanquihue":[-41.2658,-73.0119],"los lagos|maullin":[-41.6178,-73.5978],"los lagos|puerto varas":[-41.3228,-72.97],"los lagos|castro":[-42.4778,-73.7789],"los lagos|ancud":[-41.8769,-73.8139],"los lagos|chonchi":[-42.6258,-73.7808],"los lagos|curaco de velez":[-42.4339,-73.5819],"los lagos|dalcahue":[-42.3739,-73.6508],"los lagos|puqueldon":[-42.6039,-73.6839],"los lagos|queilen":[-42.8739,-73.47],"los lagos|quellon":[-43.1208,-73.6078],"los lagos|quemchi":[-42.1419,-73.4778],"los lagos|quinchao":[-42.4789,-73.4969],"los lagos|osorno":[-40.5739,-73.1258],"los lagos|puerto octay":[-40.9669,-72.9],"los lagos|purranque":[-40.9089,-73.175],"los lagos|puyehue":[-40.7169,-72.3208],"los lagos|rio negro":[-41.9669,-72.45],"los lagos|san juan de la costa":[-40.5008,-73.3919],"los lagos|san pablo":[-40.4,-73.0167],"los lagos|chaiten":[-42.8989,-72.6669],"los lagos|futaleufu":[-43.1678,-71.8478],"los lagos|hualaihue":[-41.9919,-72.6669],"los lagos|palena":[-43.6228,-71.8039],"aysen|coyhaique":[-45.5639,-72.065],"aysen|lago verde":[-44.2189,-71.8389],"aysen|aysen":[-45.4119,-72.6978],"aysen|cisnes":[-44.7508,-72.6969],"aysen|guaitecas":[-43.8839,-73.95],"aysen|cochrane":[-47.2539,-72.5733],"aysen|o higgins":[-48.4667,-72.5667],"aysen|tortel":[-47.7808,-73.5119],"aysen|chile chico":[-46.5375,-71.7292],"aysen|rio ibanez":[-46.255,-71.95],"magallanes|punta arenas":[-53.1478,-70.9069],"magallanes|laguna blanca":[-52.2669,-71.1828],"magallanes|rio verde":[-52.6278,-71.4769],"magallanes|san gregorio":[-52.5669,-70.0669],"magallanes|cabo de hornos":[-54.9469,-67.6069],"magallanes|antartica":[-75,-71.5],"magallanes|porvenir":[-53.2978,-70.385],"magallanes|primavera":[-52.8858,-69.3528],"magallanes|timaukel":[-53.6719,-69.71],"magallanes|natales":[-51.7328,-72.5169],"magallanes|torres del paine":[-50.9819,-72.4989],"metropolitana|santiago":[-33.4372,-70.6572],"metropolitana|cerrillos":[-33.5,-70.7167],"metropolitana|cerro navia":[-33.4219,-70.735],"metropolitana|conchali":[-33.38,-70.675],"metropolitana|el bosque":[-33.5669,-70.675],"metropolitana|estacion central":[-33.4589,-70.6989],"metropolitana|huechuraba":[-33.3678,-70.6339],"metropolitana|independencia":[-33.4128,-70.6658],"metropolitana|la cisterna":[-33.5289,-70.6628],"metropolitana|la florida":[-33.525,-70.5378],"metropolitana|la granja":[-33.5833,-70.5833],"metropolitana|la pintana":[-33.5828,-70.6339],"metropolitana|la reina":[-33.4428,-70.5319],"metropolitana|las condes":[-33.4167,-70.5833],"metropolitana|lo barnechea":[-33.35,-70.5167],"metropolitana|lo espejo":[-33.5219,-70.6869],"metropolitana|lo prado":[-33.445,-70.7258],"metropolitana|macul":[-33.4869,-70.6039],"metropolitana|maipu":[-33.5167,-70.7667],"metropolitana|nunoa":[-33.4539,-70.6039],"metropolitana|pedro aguirre cerda":[-33.4661,-70.6336],"metropolitana|penalolen":[-33.4861,-70.5333],"metropolitana|providencia":[-33.435,-70.6158],"metropolitana|pudahuel":[-33.4333,-70.7167],"metropolitana|quilicura":[-33.3608,-70.7289],"metropolitana|quinta normal":[-33.4269,-70.6989],"metropolitana|recoleta":[-33.4058,-70.64],"metropolitana|renca":[-33.3978,-70.7228],"metropolitana|san joaquin":[-33.4908,-70.6278],"metropolitana|san miguel":[-33.4858,-70.6494],"metropolitana|san ramon":[-33.5428,-70.6439],"metropolitana|vitacura":[-33.4,-70.6],"metropolitana|puente alto":[-33.6158,-70.57],"metropolitana|pirque":[-33.6333,-70.55],"metropolitana|san jose de maipo":[-33.6439,-70.3528],"metropolitana|colina":[-33.1939,-70.6678],"metropolitana|lampa":[-33.2858,-70.8778],"metropolitana|til til":[-33.085,-70.925],"metropolitana|san bernardo":[-33.5819,-70.6869],"metropolitana|buin":[-33.7278,-70.7389],"metropolitana|calera de tango":[-33.6278,-70.785],"metropolitana|paine":[-33.8119,-70.7228],"metropolitana|melipilla":[-33.6889,-71.2078],"metropolitana|alhue":[-34.0333,-71.1],"metropolitana|curacavi":[-33.3989,-71.1369],"metropolitana|maria pinto":[-33.515,-71.1189],"metropolitana|san pedro":[-33.9,-71.4667],"metropolitana|talagante":[-33.6669,-70.9308],"metropolitana|el monte":[-33.6839,-71.0169],"metropolitana|isla de maipo":[-33.7539,-70.8858],"metropolitana|padre hurtado":[-33.5667,-70.8333],"metropolitana|penaflor":[-33.6061,-70.8764],"los rios|valdivia":[-39.8142,-73.2458],"los rios|corral":[-39.8669,-73.4328],"los rios|lanco":[-39.4469,-72.7719],"los rios|los lagos":[-41.92,-72.1419],"los rios|mafil":[-39.65,-72.95],"los rios|mariquina":[-40.1328,-72.3328],"los rios|paillaco":[-40.0678,-72.8828],"los rios|panguipulli":[-39.6419,-72.34],"los rios|la union":[-40.2919,-73.0878],"los rios|futrono":[-40.1308,-72.3958],"los rios|lago ranco":[-40.3169,-72.5],"los rios|rio bueno":[-40.3378,-72.9569],"arica y parinacota|arica":[-18.455,-70.29],"arica y parinacota|camarones":[-19.0169,-69.8669],"arica y parinacota|putre":[-18.2,-69.5828],"arica y parinacota|general lagos":[-17.6528,-69.635],"nuble|chillan":[-36.6008,-72.1089],"nuble|bulnes":[-36.7389,-72.2919],"nuble|chillan viejo":[-36.6328,-72.14],"nuble|el carmen":[-36.9,-72.0333],"nuble|pemuco":[-36.9778,-72.0908],"nuble|pinto":[-36.7,-71.9],"nuble|quillon":[-36.7378,-72.4689],"nuble|san ignacio":[-36.8,-72.0333],"nuble|yungay":[-37.1044,-71.9306],"nuble|quirihue":[-36.2808,-72.545],"nuble|cobquecura":[-36.1328,-72.7828],"nuble|coelemu":[-36.485,-72.6939],"nuble|ninhue":[-36.4008,-72.3969],"nuble|portezuelo":[-36.5328,-72.4328],"nuble|ranquil":[-36.65,-72.55],"nuble|treguaco":[-36.4289,-72.665],"nuble|san carlos":[-36.4219,-71.9589],"nuble|coihueco":[-36.6282,-71.8318],"nuble|niquen":[-36.2869,-71.8989],"nuble|san fabian":[-36.5539,-71.5489],"nuble|san nicolas":[-36.8828,-72.4828]},"locales":{}}
JSON, true, 512, JSON_THROW_ON_ERROR);
    $normalizar = static function (string $s) use ($acentos): string {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(strtr($s, $acentos))));
    };
    $etapa = 'columnas_comuna';
    $campos = $pdo->query('SHOW COLUMNS FROM Comuna')->fetchAll(PDO::FETCH_COLUMN);
    $columna = static function (string $opcion, string $defecto) use ($campos): string {
        $campo = function_exists('ccuSetting') ? (ccuSetting($opcion) ?: $defecto) : $defecto;
        if (!in_array($campo,$campos,true) || !preg_match('/^[a-zA-Z0-9_]+$/D',$campo)) {
            throw new RuntimeException('Columna de Comuna desconocida: '.$opcion);
        }
        return $campo;
    };
    $cid = $columna('CCU_COMUNA_ID','ComunaCodId');
    $cnombre = $columna('CCU_COMUNA_NOMBRE','ComunaNombre');
    $join = "c.$cid = l.ComunaCodId";
    if (in_array('RegionId',$campos,true) || (function_exists('ccuSetting') && ccuSetting('CCU_COMUNA_REGION'))) {
        $creg = $columna('CCU_COMUNA_REGION','RegionId');
        $join .= " AND c.$creg = l.RegionId";
    }
    $etapa = 'consulta_local_comuna';
    $query = $pdo->prepare("SELECT l.EmpRut,l.LocalId,l.LocalNombre,l.RegionId,l.ComunaCodId,c.$cnombre AS ComunaNombre
        FROM Local l LEFT JOIN Comuna c ON $join WHERE l.EmpRut = ?");
    $query->execute([(int)(getenv('MAPA_EMP_RUT') ?: '1')]);
    $locales = $comunas = $ambiguas = [];
    foreach ($query as $fila) {
        $rid = (int)$fila['RegionId'];
        if (!isset($regiones[$rid])) continue;
        $prefijo = $normalizar($regiones[$rid]).'|';
        $lk = $fila['EmpRut'].':'.$fila['LocalId'];
        $ck = $rid.':'.$fila['ComunaCodId'];
        $local = $referencias['locales'][$prefijo.$normalizar((string)$fila['LocalNombre'])] ?? null;
        if ($local !== null) $locales[$lk] = $local;
        $comuna = $referencias['comunas'][$prefijo.$normalizar((string)$fila['ComunaNombre'])] ?? null;
        if ($comuna === null || isset($ambiguas[$ck])) continue;
        if (isset($comunas[$ck]) && $comunas[$ck] !== $comuna) {
            unset($comunas[$ck]);
            $ambiguas[$ck] = true;
        } else {
            $comunas[$ck] = $comuna;
        }
    }
    return [$regiones,$locales,$comunas];
};

try {
    [$regiones, $locales, $comunas] = $leerTerritorio($archivoPDO);
} catch (Throwable $e) {
    $motivos = [
        'No se encuentra el archivo de conexión PDO.' => 'pdo_ausente_o_ilegible',
        'Configuración MySQL no disponible.' => 'conexion_php_ausente_o_ilegible',
        'Complete la contraseña de MySQL en la configuración privada.' => 'configuracion_incompleta',
        'El archivo de conexión debe devolver un objeto PDO.' => 'retorno_pdo_invalido',
        'Configure CCU_DB_PASSWORD en el proceso PHP.' => 'pdo_legacy_reemplazar',
        'Revise el formato de ambiente.ini.' => 'pdo_legacy_reemplazar',
        'could not find driver' => 'pdo_mysql_no_cargado',
    ];
    $motivo = $motivos[$e->getMessage()] ?? get_class($e);
    if ($etapa === 'columnas_comuna' && str_starts_with($e->getMessage(),'Columna de Comuna desconocida: CCU_COMUNA_')) {
        $motivo = $e->getMessage();
    }
    $driver = $e instanceof PDOException ? (int)($e->errorInfo[1] ?? 0) : 0;
    $codigo = preg_replace('/[^0-9A-Z]/', '', (string)$e->getCode());
    $diagnostico = sprintf('etapa=%s motivo=%s codigo=%s mysql=%d', $etapa, $motivo, $codigo, $driver);
    error_log('[CCU mapa] '.$diagnostico.' origen='.basename($e->getFile()).':'.$e->getLine());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Catálogo territorial no disponible. '.$diagnostico);
}

return [
    'regiones' => $regiones,
    'locales' => $locales,
    'comunas' => $comunas,
    'origen_matriz' => '',
];
