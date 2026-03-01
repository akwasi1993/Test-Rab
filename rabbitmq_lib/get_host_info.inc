<?php
// rabbitmq_lib/get_host_info.inc

function getHostInfo($iniFile, $section)
{
    if (!file_exists($iniFile)) {
        die("INI file not found: $iniFile\n");
    }

    $config = parse_ini_file($iniFile, true);

    if (!isset($config[$section])) {
        die("Section '$section' not found in INI file.\n");
    }

    return $config[$section];
}