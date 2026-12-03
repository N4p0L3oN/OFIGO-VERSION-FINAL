<?php
require_once __DIR__ . '/config/auth.php';
$usuario = $_SESSION['usuario'] ?? null;
$categorias = [];
try {
    $stmt = $pdo->query("SELECT id, nombre, descripcion FROM categorias WHERE estado = 1 ORDER BY nombre");
    $categorias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Encuentra profesionales para reparar y mantener tu hogar con OfiGO. Describe lo que necesitas y conecta con trabajadores de distintas especialidades.">
<title>OfiGO | Encuentra profesionales para tu hogar</title>
<link rel="stylesheet" href="assets/css/style.css">
<script defer src="assets/js/app.js"></script>
<style>
.profiles-section{padding:76px 5%;background:#f7f9fc}
.profiles-section .section-heading{max-width:760px;margin:0 auto 30px;text-align:center}
.profiles-section .section-heading p{color:#64748b}
.profile-note{max-width:900px;margin:0 auto 25px;padding:12px 16px;border:1px solid #dbeafe;border-radius:12px;background:#eff6ff;color:#1e40af;font-size:.9rem;text-align:center}
.profile-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px;max-width:1180px;margin:0 auto}
.profile-card{padding:22px;border:1px solid #e5eaf1;border-radius:18px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.05)}
.profile-avatar{display:grid;place-items:center;width:66px;height:66px;margin-bottom:16px;border-radius:50%;background:#e8f1ff;color:#174ea6;font-size:1.25rem;font-weight:800}
.profile-card:nth-child(2) .profile-avatar{background:#e6f7ef;color:#147a4b}
.profile-card:nth-child(3) .profile-avatar{background:#fff1e6;color:#b45309}
.profile-card:nth-child(4) .profile-avatar{background:#f1eafe;color:#6d28d9}
.profile-tag{display:inline-block;margin-bottom:9px;padding:5px 9px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:.72rem;font-weight:700}
.profile-card h3{margin:0 0 5px;font-size:1.08rem}
.profile-role{margin:0 0 12px;color:#2563eb;font-size:.9rem;font-weight:700}
.profile-description{min-height:66px;margin:0;color:#64748b;font-size:.9rem;line-height:1.55}
.profile-example-link{display:inline-block;margin-top:16px;color:#1d4ed8;font-size:.9rem;font-weight:700;text-decoration:none}
.profile-example-link:hover{text-decoration:underline}
.join-banner{display:flex;align-items:center;justify-content:space-between;gap:28px;max-width:1180px;margin:52px auto 0;padding:32px;border-radius:20px;background:#102a43;color:#fff}
.join-banner h3{margin:0 0 8px;font-size:clamp(1.35rem,2.5vw,1.9rem)}
.join-banner p{margin:0;color:#d8e4f0}
.join-banner .button{flex-shrink:0}
.hero-actions{flex-wrap:wrap}
@media(max-width:900px){.profile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.profiles-section{padding:54px 5%}.profile-grid{grid-template-columns:1fr}.profile-description{min-height:0}.join-banner{align-items:flex-start;flex-direction:column;padding:25px}}
/* anadido*/
.profile-avatar {
    width: 100%;
    height: 190px;
    overflow: hidden;
    border-radius: 14px;
    margin-bottom: 16px;
    background: #e8f1ff;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}


</style>
</head>
<body>
<header class="site-header">
  <a class="brand" href="index.php"><span class="brand-mark">O</span> OfiGO</a>
  <button class="menu-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" data-menu-toggle>☰</button>
  <nav class="main-nav" data-menu>
    <a href="#categorias">Servicios</a><a href="#profesionales">Profesionales</a><a href="#como-funciona">Cómo funciona</a>
    <?php if ($usuario): ?>
      <a href="<?= htmlspecialchars($usuario['rol'], ENT_QUOTES, 'UTF-8') ?>/dashboard.php">Mi panel</a>
      <a class="button button-small button-outline" href="logout.php">Cerrar sesión</a>
    <?php else: ?>
      <a href="login.php">Iniciar sesión</a><a class="button button-small" href="registro.php">Crear cuenta</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow"><span class="status-dot"></span> Soluciones para tu hogar, en un solo lugar</span>
    <h1>¿Hay algo que arreglar en casa? <span>Encuentra quién puede ayudarte.</span></h1>
    <p>Desde una fuga de agua hasta una instalación eléctrica: explica qué necesitas, agrega fotos y conoce propuestas de profesionales.</p>
    <div class="hero-actions">
      <a class="button" href="<?= $usuario && ($usuario['rol'] ?? '') === 'cliente' ? 'cliente/nueva-solicitud.php' : ($usuario ? 'cliente/dashboard.php' : 'registro.php') ?>">Quiero resolver un problema <span aria-hidden="true">→</span></a>
      <a class="button button-outline" href="registro.php">Ofrecer mis servicios</a>
    </div>
    <div class="trust-line"><span>✓</span> Compara opciones y acuerda los detalles antes de comenzar.</div>
  </div>
  <div class="hero-art" aria-label="Ilustración decorativa de herramientas">
    <div class="art-circle"></div><div class="art-card art-card-top"><span class="art-icon">⌂</span><div><strong>Hogar cuidado</strong><small>Soluciones a tu alcance</small></div></div>
    <div class="tool-orbit orbit-one">🔧</div><div class="tool-orbit orbit-two">🪛</div><div class="tool-orbit orbit-three">🧰</div>
    <div class="art-card art-card-bottom"><span class="check-bubble">✓</span><div><strong>Un trabajo bien hecho</strong><small>Conecta con profesionales</small></div></div>
  </div>
</section>
<section class="stats-strip">
  <div><strong>Varias especialidades</strong><span>Para distintas necesidades del hogar</span></div>
  <div><strong>Explica con fotos</strong><span>Comparte los detalles del trabajo</span></div>
  <div><strong>Tú decides</strong><span>Revisa propuestas antes de acordar</span></div>
</section>
<section class="section" id="categorias">
  <div class="section-heading"><div><span class="eyebrow">¿Qué necesitas resolver?</span><h2>Servicios para cada rincón de tu hogar</h2></div><p>Elige una categoría y cuéntanos qué está pasando.</p></div>
  <div class="category-grid">
  <?php if ($categorias): foreach ($categorias as $cat): ?>
    <a class="category-card" href="<?= $usuario && ($usuario['rol'] ?? '') === 'cliente' ? 'cliente/nueva-solicitud.php?categoria='.(int)$cat['id'] : 'registro.php' ?>">
      <span class="category-icon"><?= htmlspecialchars(['Plomería'=>'💧','Electricidad'=>'⚡','Carpintería'=>'🪚','Pintura'=>'🖌️','Albañilería'=>'🧱','Aire acondicionado'=>'❄️','Jardinería'=>'🌿','Limpieza'=>'✨','Cerrajería'=>'🔑','Mantenimiento general'=>'🛠️'][$cat['nombre']] ?? '🛠️', ENT_QUOTES, 'UTF-8') ?></span>
      <strong><?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?></strong><span class="category-arrow">↗</span>
    </a>
  <?php endforeach; else: ?>
    <div class="empty-state">Las categorías aparecerán aquí cuando la base de datos esté conectada.</div>
  <?php endif; ?>
  </div>
</section>
<section class="profiles-section" id="profesionales">
  <div class="section-heading">
    <div><span class="eyebrow">Conoce lo que puedes encontrar</span><h2>Profesionales para esos pendientes que no pueden esperar</h2></div>
    <p>Estos perfiles muestran el tipo de especialista que puedes descubrir en OfiGO.</p>
  </div>
  <div class="profile-note">Perfiles ilustrativos: son ejemplos de presentación, no usuarios registrados ni reseñas reales.</div>
  <div class="profile-grid">
    <article class="profile-card"><div class="profile-avatar" aria-hidden="true">JM</div><span class="profile-tag">10+ años de experiencia</span><h3>Javier M.</h3><p class="profile-role">Plomería</p><p class="profile-description">Reparación de fugas, cambio de grifos y mantenimiento de instalaciones de agua.</p><a class="profile-example-link" href="registro.php">Quiero encontrar un plomero →</a></article>
    <article class="profile-card"><div class="profile-avatar" aria-hidden="true">CR</div><span class="profile-tag">1 año de experiencia</span><h3>Carolina R.</h3><p class="profile-role">Electricidad</p><p class="profile-description">Instalación de lámparas, revisión de contactos y solución de fallas eléctricas.</p><a class="profile-example-link" href="registro.php">Necesito un electricista →</a></article>
    <article class="profile-card"><div class="profile-avatar" aria-hidden="true">AL</div><span class="profile-tag">20+ años de experiencia</span><h3>Andrés L.</h3><p class="profile-role">Pintura</p><p class="profile-description">Pintura de interiores, renovación de paredes y acabados para espacios del hogar.</p><a class="profile-example-link" href="registro.php">Busco un pintor →</a></article>
    <article class="profile-card"><div class="profile-avatar" aria-hidden="true">MG</div><span class="profile-tag">5+ años de experiencia</span><h3>María G.</h3><p class="profile-role">Limpieza</p><p class="profile-description">Apoyo con limpieza general y mantenimiento de espacios residenciales.</p><a class="profile-example-link" href="registro.php">Quiero solicitar limpieza →</a></article>
  </div>
  <div class="join-banner"><div><h3>Tu próximo servicio puede empezar aquí.</h3><p>Crea tu cuenta en OfiGO y cuéntanos qué necesitas resolver.</p></div><a class="button button-light" href="<?= $usuario ? 'cliente/dashboard.php' : 'registro.php' ?>">Crear mi cuenta gratis →</a></div>
</section>
<section class="how-section" id="como-funciona">
  <div class="section-heading"><div><span class="eyebrow">Fácil y claro</span><h2>Así funciona OfiGO</h2></div></div>
  <div class="steps-grid">
    <article class="step-card"><span class="step-number">01</span><h3>Describe el problema</h3><p>Cuéntanos qué necesitas y agrega fotos para que el profesional entienda mejor el trabajo.</p></article>
    <article class="step-card"><span class="step-number">02</span><h3>Revisa propuestas</h3><p>Consulta los perfiles y las propuestas de los trabajadores antes de elegir.</p></article>
    <article class="step-card"><span class="step-number">03</span><h3>Coordina el servicio</h3><p>Acuerda el alcance, el precio y los detalles antes de comenzar.</p></article>
  </div>
</section>
<section class="cta-section"><div><span class="eyebrow">¿Eres profesional?</span><h2>Haz que más personas conozcan lo que sabes hacer.</h2><p>Crea tu perfil, muestra tus especialidades y conecta con personas que necesitan tu trabajo.</p></div><a class="button button-light" href="registro.php">Unirme como trabajador →</a></section>
</main>
<footer class="site-footer"><a class="brand" href="index.php"><span class="brand-mark">O</span> OfiGO</a><p>Conectando hogares con soluciones.</p><small>© <?= date('Y') ?> OfiGO. Cuida tu hogar, con confianza.</small></footer>
</body>
</html>
