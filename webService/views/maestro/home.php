<?php
// La pinta MaestroController::index() (/maestro). Recibe $nombre, $base y $accesos: las pantallas que concede el
// perfil de la cuenta (libs/Accesos.php, catálogo de permisos). Concederle una pantalla nueva basta para que salga aquí.
$title    = 'Panel del maestro | Colegio del Bosque';
$extraCss = ['maestro.css'];
$img      = $base . '/webService/wwwroot/img';
?>
<!DOCTYPE html>
<html lang="es">
<head><?php require __DIR__ . '/../partials/head.php'; ?></head>
<body>
<?php require __DIR__ . '/../partials/notificador.php'; ?>

    <!-- Topbar -->
    <header class="panel-top">
        <div class="contenedor inner">
            <a href="<?= $base ?>/maestro" class="marca">
                <img src="<?= $img ?>/logo.png" alt="Colegio del Bosque">
                <span>Colegio del Bosque<small>Panel del maestro</small></span>
            </a>
            <div style="display:flex;align-items:center;gap:1.2em;">
                <span class="user">Hola, <strong><?= htmlspecialchars($nombre) ?></strong></span>
                <button class="btn-salir" onclick="cerrarSesion()">
                    <svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    Cerrar sesión
                </button>
            </div>
        </div>
    </header>

    <!-- Bienvenida -->
    <section class="panel-hero">
        <span class="eyebrow">Panel de actividades</span>
        <h1>Bienvenido, <?= htmlspecialchars($nombre) ?> 👋</h1>
        <p>Gestiona las tareas y calificaciones de tu grupo.</p>
    </section>

    <!-- Tiles -->
    <section class="panel-tiles">
        <?php foreach ($accesos as $acc): /* salen del catálogo: lo que el perfil concede (libs/Accesos.php) */ ?>
        <a class="tile" href="<?= $base . e($acc['ruta']) ?>">
            <span class="tile-ico"><svg class="ic-s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $acc['icono'] ?></svg></span>
            <h3><?= e($acc['titulo']) ?></h3>
            <p><?= e($acc['descripcion']) ?></p>
        </a>
        <?php endforeach; ?>
    </section>

    <script>
        async function cerrarSesion() {
            try {
                const r = await fetch(BASE_URL + '/auth/salir', { method: 'POST' });
                const data = await r.json();
                if (data.redirect) { location.href = data.redirect; return; }
            } catch {}
            location.href = BASE_URL + '/auth/entrar';
        }
    </script>
</body>
</html>
