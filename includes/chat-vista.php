<?php
require_once __DIR__ . '/../config/auth.php';
protegerPagina();
$usuario = $_SESSION['usuario'];
if (!in_array($usuario['rol'], ['cliente','trabajador'], true)) {
    header('Location: ../index.php'); exit;
}
$solicitudId = filter_input(INPUT_GET, 'solicitud_id', FILTER_VALIDATE_INT);
if (!$solicitudId) { http_response_code(400); exit('Solicitud inválida.'); }

$stmt = $pdo->prepare(
    "SELECT s.id, s.estado AS estado_solicitud, s.trabajador_id, p.cliente_id, p.titulo,
            uc.nombre AS cliente_nombre, uc.apellido AS cliente_apellido,
            ut.nombre AS trabajador_nombre, ut.apellido AS trabajador_apellido
     FROM solicitudes s
     JOIN publicaciones p ON p.id=s.publicacion_id
     JOIN usuarios uc ON uc.id=p.cliente_id
     JOIN usuarios ut ON ut.id=s.trabajador_id
     WHERE s.id=?"
);
$stmt->execute([$solicitudId]);
$sol = $stmt->fetch();
if (!$sol ||
    ($usuario['rol']==='cliente' && (int)$sol['cliente_id'] !== (int)$usuario['id']) ||
    ($usuario['rol']==='trabajador' && (int)$sol['trabajador_id'] !== (int)$usuario['id'])) {
    http_response_code(403); exit('No tienes acceso a esta conversación.');
}
if ($sol['estado_solicitud'] !== 'aceptada') {
    http_response_code(403); exit('El chat se habilita cuando el cliente acepta la propuesta.');
}
if (empty($_SESSION['csrf_chat'])) $_SESSION['csrf_chat'] = bin2hex(random_bytes(32));
$base = $usuario['rol']==='cliente' ? '../' : '../';
$back = $usuario['rol']==='cliente' ? 'dashboard.php' : 'dashboard.php';
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Chat de OfiGO</title><link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
<style>
.chat-wrap{max-width:850px;margin:35px auto;padding:0 18px}.chat-card{background:#fff;border:1px solid #e2e8e5;border-radius:16px;overflow:hidden}.chat-head{padding:20px 24px;border-bottom:1px solid #e5ece8}.chat-head h1{font-size:24px;margin-bottom:6px}.chat-head p{color:#64748b}.chat-messages{height:430px;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px;background:#f8faf9}.chat-message{max-width:78%;padding:12px 15px;border-radius:14px;background:#fff;border:1px solid #e2e8e5;align-self:flex-start;overflow-wrap:anywhere}.chat-message.mine{align-self:flex-end;background:#dcfce7;border-color:#bbf7d0}.chat-message strong{display:block;font-size:12px;margin-bottom:5px}.chat-message time{display:block;font-size:11px;color:#64748b;margin-top:6px}.chat-compose{display:flex;gap:10px;padding:16px;border-top:1px solid #e5ece8}.chat-compose textarea{flex:1;resize:vertical;min-height:48px;max-height:130px;padding:12px;border:1px solid #cbd5e1;border-radius:9px;font:inherit}.chat-status{padding:0 16px 12px;color:#64748b;font-size:13px}@media(max-width:600px){.chat-messages{height:55vh}.chat-message{max-width:90%}.chat-compose{flex-direction:column}}
</style></head><body>
<header class="site-header"><a class="brand" href="<?= $base ?>index.php"><span class="brand-mark">O</span> OfiGO</a><nav class="main-nav"><a href="<?= $back ?>">Volver al panel</a><a href="<?= $base ?>logout.php">Cerrar sesión</a></nav></header>
<main class="chat-wrap"><section class="chat-card"><div class="chat-head"><h1>Chat del servicio</h1><p><strong><?= htmlspecialchars($sol['titulo']) ?></strong></p><p>Conversación con <?= htmlspecialchars($usuario['rol']==='cliente' ? $sol['trabajador_nombre'].' '.$sol['trabajador_apellido'] : $sol['cliente_nombre'].' '.$sol['cliente_apellido']) ?></p></div>
<div id="chat-messages" class="chat-messages" aria-live="polite"><p>Cargando mensajes…</p></div>
<form id="chat-form" class="chat-compose"><textarea id="chat-text" maxlength="2000" placeholder="Escribe tu mensaje..." required></textarea><button type="submit">Enviar</button></form><div id="chat-status" class="chat-status">El chat se actualiza automáticamente cada 3 segundos mientras esta página esté abierta.</div></section></main>
<script>
const solicitudId = <?= (int)$solicitudId ?>;
const usuarioId = <?= (int)$usuario['id'] ?>;
const csrfToken = <?= json_encode($_SESSION['csrf_chat']) ?>;
const apiUrl = '<?= $base ?>includes/chat-api.php';
const list = document.getElementById('chat-messages');
const form = document.getElementById('chat-form');
const input = document.getElementById('chat-text');
const statusBox = document.getElementById('chat-status');
let lastId = 0;
let loading = false;
function safeText(value){return String(value ?? '');}
async function loadMessages(){
 if(loading) return; loading=true;
 const wasNearBottom = list.scrollHeight-list.scrollTop-list.clientHeight < 80;
 try{
  const response=await fetch(`${apiUrl}?solicitud_id=${solicitudId}&after=${lastId}`,{cache:'no-store'});
  const data=await response.json();
  if(!response.ok || !data.ok) throw new Error(data.error || 'No se pudieron cargar los mensajes.');
  if(lastId===0) list.replaceChildren();
  for(const m of data.mensajes){
   const article=document.createElement('article');
   article.className='chat-message'+(Number(m.remitente_id)===usuarioId?' mine':'');
   const author=document.createElement('strong'); author.textContent=Number(m.remitente_id)===usuarioId?'Tú':`${m.nombre} ${m.apellido}`;
   const body=document.createElement('div'); body.textContent=safeText(m.contenido);
   const time=document.createElement('time'); time.textContent=safeText(m.fecha_envio);
   article.append(author,body,time); list.appendChild(article); lastId=Math.max(lastId,Number(m.id));
  }
  if(lastId===0 && list.children.length===0){const p=document.createElement('p');p.textContent='Aún no hay mensajes. ¡Puedes iniciar la conversación!';list.appendChild(p);}
  if(wasNearBottom || lastId===0) list.scrollTop=list.scrollHeight;
  statusBox.textContent='Conectado · actualización automática activa.';
 }catch(e){statusBox.textContent=e.message;}
 finally{loading=false;}
}
form.addEventListener('submit',async e=>{
 e.preventDefault(); const contenido=input.value.trim(); if(!contenido)return;
 const btn=form.querySelector('button'); btn.disabled=true;
 try{
  const response=await fetch(`${apiUrl}?solicitud_id=${solicitudId}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({contenido,csrf_token:csrfToken})});
  const data=await response.json(); if(!response.ok || !data.ok) throw new Error(data.error||'No se pudo enviar el mensaje.');
  input.value=''; await loadMessages();
 }catch(err){statusBox.textContent=err.message;}
 finally{btn.disabled=false;input.focus();}
});
loadMessages(); setInterval(loadMessages,3000);
</script></body></html>
