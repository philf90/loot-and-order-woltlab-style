<?php

// Konstanten, die der Core zur Laufzeit setzt, und die Optionen der eigenen Pakete mit ihren Vorgaben (für PHPStan)
foreach ([
    'WCF_DIR' => '/var/www/wsc/', 'WCF_VERSION' => '6.2.9', 'WCF_N' => 1, 'PACKAGE_ID' => 1, 'TMP_DIR' => '/tmp/', 'TIME_NOW' => 1, 'LAST_UPDATE_TIME' => 1,
    'TIMEZONE' => 'Europe/Berlin', 'CAPTCHA_TYPE' => '', 'REGISTER_DISABLED' => 0, 'SIGNATURE_SECRET' => 'secret',
] as $name => $value) {
    defined($name) || define($name, $value);
}
foreach (glob(__DIR__ . '/../../../packages/*/option.xml') as $file) {
    foreach (simplexml_load_file($file)->xpath('//*[local-name()="option"]') as $option) {
        $name = strtoupper((string)$option['name']);
        $value = (string)$option->defaultvalue;
        defined($name) || define($name, in_array((string)$option->optiontype, ['boolean', 'integer'], true) ? (int)$value : $value);
    }
}
