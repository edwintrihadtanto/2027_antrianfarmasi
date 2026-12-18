<?php
$html = file_get_contents('http://localhost/2027_antrianfarmasi/');
if (preg_match('/name="csrf_test_name" value="([^"]+)"/', $html, $m)) {
    echo $m[1];
}
