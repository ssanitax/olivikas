<?php

$params = $_GET;
unset($params['p']);
redirigir(url('cosechas', $params));
