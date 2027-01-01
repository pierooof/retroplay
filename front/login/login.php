<?php
include __DIR__ . '/../../back/Conexion_BD/sesion.php';
include '../includes/layout.php';

rp_header('Iniciar sesión', 'cuenta', 'Entra en tu cuenta de RetroPlay para reservar consolas y juegos.');
?>

<main id="contenido" class="auth">
  <div class="auth-intro">
    <h1>Pulsa start</h1>
    <p>Entra para reservar y ver tus alquileres. Tu carrito te espera dentro.</p>
  </div>

  <div class="cartucho">
    <div class="pegatina">
      <p class="alert success" id="msg-ok" role="status">¡Cuenta creada! Ya puedes entrar.</p>
      <p class="alert" id="msg-error" role="alert"></p>

      <form class="form" method="post" action="../../back/Procesar/procesar.php" id="form">
        <label class="field">
          <span>Usuario</span>
          <input class="input" type="text" name="nickname" autocomplete="username" required>
        </label>
        <div class="field">
          <label for="contrasena">Contraseña</label>
          <div class="pw-wrap">
            <input class="input" type="password" id="contrasena" name="contrasena" autocomplete="current-password" required>
            <button type="button" data-toggle-pw="contrasena" aria-label="Mostrar u ocultar contraseña"><span class="i-show"><?= rp_icon('eye') ?></span><span class="i-hide" hidden><?= rp_icon('eye-off') ?></span></button>
          </div>
        </div>
        <input type="hidden" name="accion" value="login">
        <button class="btn btn-primary btn-block" type="submit">Entrar</button>
      </form>

      <p>¿No tienes cuenta? <a href="../registro/registro.php">Crear una cuenta</a></p>
    </div>
  </div>
</main>

<script>
  // Mensajes que llegan desde procesar.php (?error=... / ?registrado=1)
  var params = new URLSearchParams(location.search);
  if (params.get('error')) {
    var e = document.getElementById('msg-error');
    e.textContent = params.get('error');
    e.classList.add('show');
  }
  if (params.has('registrado')) document.getElementById('msg-ok').classList.add('show');

  document.getElementById('form').addEventListener('submit', function () {
    this.querySelector('[type=submit]').classList.add('loading');
  });
</script>
<?php rp_footer(['password.js']); ?>
