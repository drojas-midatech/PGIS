const [resultado, territorio] = JSON.parse(document.querySelector('#datos').textContent);
const {Locales: locales, ...contexto} = resultado;
const filtros = Object.fromEntries(['EmpRut','PlantaL','RegionId','LocalId','Mes','Anio','Frecuencia','Incumplimiento'].map(k=>[k,contexto[k]]));
const $ = id => document.getElementById(id);
const svg = $('map'), panel = $('panel');
let seleccion = null, ficha = null, cercanos = null;
const nacional = [-49,-38,374,1250];
function txt(tag,text){const e=document.createElement(tag);e.textContent=text;return e}
function boton(text,accion){const b=txt('button',text);b.onclick=accion;return b}
function vector(tag,attrs){const e=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,v);return e}
function activar(e,titulo,accion){e.setAttribute('role','button');e.setAttribute('tabindex','0');e.setAttribute('aria-label',titulo);e.onclick=accion;e.onkeydown=ev=>{if(['Enter',' '].includes(ev.key)){ev.preventDefault();accion()}}}
function nombre(id){return territorio.regiones[id] || 'Región '+id}
function media(filas){const vals=filas.map(x=>x.Porcentaje).filter(v=>v!==null);return vals.length?vals.reduce((a,b)=>a+b,0)/vals.length:null}
function porcentaje(v){return v===null?'Sin aplicables':v.toLocaleString('es-CL',{maximumFractionDigits:2})+' %'}
function color(v){if(v===null)return '#ddd';const f=v<70?(70-v)/70:(v-70)/30, fin=v<70?[230,103,94]:[64,180,123];return 'rgb('+[250,249,246].map((n,i)=>Math.round(n+(fin[i]-n)*f)).join(',')+')'}
function region(id){seleccion=id;ficha=null;cercanos=null;mostrar()}
function abrir(l){seleccion=l.RegionId;ficha=l;cercanos=null;mostrar()}
function indicadores(datos){const grupo=txt('div','');grupo.className='indicadores';for(const [valor,etiqueta] of datos){const k=txt('div','');k.append(txt('b',valor),txt('small',etiqueta));grupo.append(k)}panel.append(grupo)}
function dibujar(filas){
 const forma=regiones.find(r=>r.name===nombre(seleccion)), b=forma?.bounds;
 const caja=b?[b[0]-15,b[1]-15,b[2]-b[0]+30,b[3]-b[1]+30]:nacional;
 svg.setAttribute('viewBox',caja.join(' '));$('limites').replaceChildren();$('puntos').replaceChildren();
 for(const r of regiones){const ls=locales.filter(l=>nombre(l.RegionId)===r.name),activa=seleccion!==null&&forma===r;
 const path=vector('path',{d:r.path,fill:seleccion!==null&&!activa?'#ddd':color(media(ls)),stroke:activa?'#653296':'#aaa','fill-rule':'evenodd','vector-effect':'non-scaling-stroke'});
 if(ls.length)activar(path,r.name,()=>region(ls[0].RegionId));$('limites').append(path)}
 const grupos=new Map();
 for(const l of filas){const ref=regiones.find(r=>r.name===nombre(l.RegionId)),coord=territorio.locales[resultado.EmpRut+':'+l.LocalId]||territorio.comunas[l.RegionId+':'+l.ComunaCodId];
 if(!coord&&!ref)continue;
 const xy=coord?[(coord[1]+76)*28,(-17-coord[0])*30]:[(ref.bounds[0]+ref.bounds[2])/2,(ref.bounds[1]+ref.bounds[3])/2];
 const key=xy.join(',');if(!grupos.has(key))grupos.set(key,{xy,items:[]});grupos.get(key).items.push(l)}
 const escala=Math.min((svg.clientWidth||300)/caja[2],(svg.clientHeight||600)/caja[3]);
 for(const {xy,items} of grupos.values()){const activo=ficha&&items.some(x=>x.LocalId===ficha.LocalId);
 const g=vector('g',{transform:'translate('+xy.join(' ')+') scale('+1/escala+')'});
 g.append(vector('circle',{r:items.length>1?11:8,fill:color(media(items)),stroke:activo?'#612c93':'#323348','stroke-width':activo?4:2}));
 if(items.length>1){const n=vector('text',{'text-anchor':'middle',y:4,'font-size':11});n.textContent=items.length;g.append(n)}
 activar(g,items.map(l=>l.LocalNombre).join(', '),()=>{if(items.length===1)abrir(items[0]);else{seleccion=items[0].RegionId;ficha=null;cercanos=items;mostrar()}});$('puntos').append(g)}
}
function mostrar(){
 const filas=locales.filter(l=>seleccion===null||l.RegionId===seleccion);dibujar(filas);panel.replaceChildren();
 $('titulo').textContent=ficha?.LocalNombre||(cercanos?'Locales en el punto de referencia':seleccion===null?'Chile':nombre(seleccion));
 $('volver').hidden=seleccion===null;$('volver').onclick=()=>region(ficha||cercanos?seleccion:null);
 if(ficha){indicadores([[porcentaje(ficha.Porcentaje),'Cumplimiento'],[ficha.TotalIncumplimientos,'Incumplimientos'],[ficha.NoAplica,'No aplica']]);
 panel.append(txt('h3','Requisitos incumplidos'));
 for(const r of ficha.RequisitosIncumplidos){const row=txt('div','');row.className='requisito';row.append(txt('span',String(r.Descripcion ?? '').replace(/^\s*I\s*\.?\s*\d+(?:\.\d+)*(?:\s*[.·:–—-]+\s*|\s+)/i,'')),txt('small',r.Frecuencia));panel.append(row)}
 if(!ficha.TotalIncumplimientos)panel.append(txt('p','Sin requisitos incumplidos.'));
 return}
 if(seleccion===null){
 panel.append(txt('p','Cumplimiento de la selección: '+porcentaje(resultado.PorcentajeCumplimiento)));
 for(const id of [...new Set(locales.map(l=>l.RegionId))]){const ls=locales.filter(l=>l.RegionId===id);fila(nombre(id),ls.length+' locales',media(ls),()=>region(id))}
 }else{indicadores([[porcentaje(media(filas)),'Cumplimiento'],[filas.length,'Locales'],[filas.reduce((a,l)=>a+l.TotalIncumplimientos,0),'Incumplimientos']]);
 for(const l of [...(cercanos||filas)].sort((a,b)=>(b.Porcentaje??-1)-(a.Porcentaje??-1)))fila(l.LocalNombre,l.TotalIncumplimientos+' incumpl.',l.Porcentaje,()=>abrir(l))}
 if(!filas.length)panel.append(txt('p','Sin locales para la selección enviada.'));
}
function fila(nombre,detalle,valor,accion){const b=boton('',accion);b.className='fila';const badge=txt('b',porcentaje(valor));badge.style.background=color(valor);b.append(txt('strong',nombre),txt('small',detalle),badge);panel.append(b)}
seleccion=resultado.RegionId||null;
if(resultado.LocalId)ficha=locales.find(l=>l.LocalId===resultado.LocalId)||null;
if(ficha)seleccion=ficha.RegionId;
mostrar();new ResizeObserver(()=>dibujar(locales.filter(l=>seleccion===null||l.RegionId===seleccion))).observe(svg);
