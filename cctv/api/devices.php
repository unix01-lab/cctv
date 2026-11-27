<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in();
api_run(fn() => ['devices' => ezviz()->devices(isset($in['fresh']))]);
