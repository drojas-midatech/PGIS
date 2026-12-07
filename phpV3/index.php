<?php
$casos=['seleccion-regional'=>'Selección regional','solo-incumplimientos'=>'Solo incumplimientos','local-sin-aplicables'=>'Local sin aplicables','seleccion-vacia'=>'Selección vacía'];
$ejemplos=[];
foreach ($casos as $k=>$v) $ejemplos[$k]=file_get_contents(__DIR__.'/ejemplos/'.$k.'.json');
?>
<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Llamador CCU V3</title><link rel="stylesheet" href="mapa.css"><article><h1>Probar el mapa CCU</h1><form action="mapa.php" method="post" target="mapaCCU"><label>Selección de prueba <select id="caso"><?php foreach ($casos as $k=>$v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach ?></select></label><details><summary>Editar JSON de GeneXus</summary><textarea name="resultado" aria-label="Resultado V3"></textarea></details><button>Ver en mapa</button></form><output></output></article><iframe name="mapaCCU" title="Mapa CCU"></iframe><script>
const ejemplos=<?= json_encode($ejemplos,JSON_HEX_TAG) ?>;
const campo=document.querySelector('textarea'), selector=document.querySelector('select');
function cargar(){ campo.value=ejemplos[selector.value]; }
selector.onchange=cargar;cargar();document.forms[0].submit();
window.addEventListener('message',e=>{if(e.origin===location.origin && e.source===document.querySelector('iframe').contentWindow && e.data?.type==='ccu:verMatriz')document.querySelector('output').textContent='Volver a la matriz · LocalId '+e.data.detail.LocalId+' · '+e.data.detail.Mes+'/'+e.data.detail.Anio;});
</script></html>
