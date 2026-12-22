<?php
/** @var string $titulo */
/** @var string $mensaje */
?>
<div class="content-header">
    <div class="container-fluid">
        <h1 class="m-0"><?= e($titulo) ?></h1>
    </div>
</div>
<div class="content">
    <div class="container-fluid">
        <div class="callout callout-warning">
            <p class="mb-0"><?= e($mensaje) ?></p>
        </div>
        <a href="index.php" class="btn btn-primary"><i class="fas fa-arrow-left mr-1"></i> Volver a las denuncias</a>
    </div>
</div>
